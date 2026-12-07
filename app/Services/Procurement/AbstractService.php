<?php

namespace App\Services\Procurement;

use App\Enums\AbstractStatus;
use App\Enums\AwardType;
use App\Enums\QuotationStatus;
use App\Models\AbstractItem;
use App\Models\AbstractOfCanvass;
use App\Models\Notification;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Rfq;
use App\Models\SupplierAward;
use App\Models\SupplierAwardItem;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AbstractService
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * Generate the comparison sheet from valid supplier quotations.
     */
    public function generate(Rfq $rfq, User $buyer, ?string $soleSourceJustification = null): AbstractOfCanvass
    {
        if ($rfq->abstract()->exists()) {
            throw ValidationException::withMessages([
                'rfq' => 'An Abstract of Canvass already exists for this RFQ.',
            ]);
        }

        $validQuotations = $this->validQuotations($rfq);
        $minimum = max(1, (int) SystemSetting::get('min_valid_quotations', '3'));

        if ($validQuotations->count() < $minimum) {
            $documented = SystemSetting::get('allow_sole_source', '0') === '1'
                && filled($soleSourceJustification);

            if (! $documented) {
                throw ValidationException::withMessages([
                    'quotations' => "At least {$minimum} valid quotations are required. "
                        .'A documented sole-source exception is needed to continue.',
                ]);
            }
        }

        return DB::transaction(function () use ($rfq, $buyer, $validQuotations, $soleSourceJustification) {
            $abstract = AbstractOfCanvass::create([
                'number' => $this->numbers->generate('AC', 'abstracts_of_canvass', 'number'),
                'rfq_id' => $rfq->id,
                'prepared_by' => $buyer->id,
                'status' => AbstractStatus::Draft,
                'award_type' => AwardType::Single,
                'justification' => $soleSourceJustification,
            ]);

            foreach ($rfq->items as $rfqItem) {
                $items = $validQuotations
                    ->flatMap(fn (Quotation $quotation) => $quotation->items
                        ->where('rfq_item_id', $rfqItem->id)
                        ->map(fn (QuotationItem $item) => ['quotation' => $quotation, 'item' => $item]));

                $compliant = $items->filter(fn (array $row) => $row['item']->is_compliant);
                $pool = $compliant->isNotEmpty() ? $compliant : $items;
                $lowest = $pool->sortBy(fn (array $row) => (float) $row['item']->unit_price)->first();

                AbstractItem::create([
                    'abstract_id' => $abstract->id,
                    'rfq_item_id' => $rfqItem->id,
                    'selected_quotation_item_id' => $lowest['item']->id ?? null,
                    'lowest_price' => $items->min(fn (array $row) => (float) $row['item']->unit_price),
                    'lowest_compliant_price' => $compliant->isNotEmpty()
                        ? $compliant->min(fn (array $row) => (float) $row['item']->unit_price)
                        : null,
                ]);
            }

            $this->rebuildAwards($abstract);
            $abstract->refresh()->load('items');

            $this->audit->record(
                'abstract.created',
                $abstract,
                [],
                $abstract->toArray(),
                'abstract_of_canvass',
                $abstract->id,
            );

            return $abstract->load(['items', 'awards.supplier']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AbstractOfCanvass $abstract, array $data): AbstractOfCanvass
    {
        $this->ensureDraft($abstract);

        $selections = $data['selections'] ?? [];
        $awardType = AwardType::from($data['award_type'] ?? AwardType::Single->value);

        foreach ($abstract->items as $abstractItem) {
            $selectedId = (int) ($selections[$abstractItem->id] ?? 0);

            if ($selectedId === 0) {
                throw ValidationException::withMessages([
                    'selections' => 'Choose a quotation for every line item.',
                ]);
            }

            $selected = QuotationItem::findOrFail($selectedId);

            if ($selected->rfq_item_id !== $abstractItem->rfq_item_id) {
                throw ValidationException::withMessages([
                    'selections' => 'One of the chosen quotations does not match its line item.',
                ]);
            }

            $benchmark = $abstractItem->lowest_compliant_price ?? $abstractItem->lowest_price;
            $higher = $benchmark !== null && (float) $selected->unit_price > (float) $benchmark;

            if ($higher && blank($data['justification'] ?? null)) {
                throw ValidationException::withMessages([
                    'justification' => 'A justification is required when recommending a non-lowest compliant quotation.',
                ]);
            }

            $abstractItem->update(['selected_quotation_item_id' => $selectedId]);
        }

        if ($awardType === AwardType::Split
            && $abstract->items()->whereHas('selectedQuotationItem')->count() < 2
            && $abstract->items()->count() > 1) {
            throw ValidationException::withMessages([
                'award_type' => 'A split award needs at least two different line items.',
            ]);
        }

        $before = $abstract->toArray();
        $abstract->update([
            'award_type' => $awardType,
            'recommendation' => $data['recommendation'] ?? null,
            'justification' => $data['justification'] ?? null,
        ]);

        return DB::transaction(function () use ($abstract, $before) {
            $this->rebuildAwards($abstract);
            $abstract->refresh()->load('items', 'awards.supplier');

            $this->audit->record(
                'abstract.updated',
                $abstract,
                $before,
                $abstract->toArray(),
                'abstract_of_canvass',
                $abstract->id,
            );

            return $abstract;
        });
    }

    public function submit(AbstractOfCanvass $abstract): AbstractOfCanvass
    {
        $this->ensureDraft($abstract);

        if ($abstract->awards()->count() === 0) {
            throw ValidationException::withMessages([
                'awards' => 'Select a recommended supplier before submitting.',
            ]);
        }

        $before = $abstract->toArray();
        $abstract->update([
            'status' => AbstractStatus::Submitted,
            'submitted_at' => now(),
        ]);

        $this->audit->record(
            'abstract.submitted',
            $abstract,
            $before,
            $abstract->toArray(),
            'abstract_of_canvass',
            $abstract->id,
        );

        foreach (User::role(Roles::PURCHASING_MANAGER)->active()->get() as $approver) {
            Notification::create([
                'user_id' => $approver->id,
                'type' => 'abstract.submitted',
                'title' => 'Abstract of Canvass submitted',
                'message' => "{$abstract->number} is waiting for your review.",
                'data' => ['abstract_id' => $abstract->id],
                'related_type' => AbstractOfCanvass::class,
                'related_id' => $abstract->id,
            ]);
        }

        return $abstract;
    }

    /**
     * Side-by-side comparison data for the printable and on-screen sheets.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function comparison(AbstractOfCanvass $abstract): Collection
    {
        $rfq = $abstract->rfq->load(['items', 'suppliers.supplier', 'quotations' => fn ($query) => $query
            ->where('status', QuotationStatus::Submitted)]);
        $today = now()->toDateString();

        return $rfq->items->map(function ($rfqItem) use ($rfq, $abstract, $today) {
            $quotes = $rfq->quotations->flatMap(function (Quotation $quotation) use ($rfqItem, $today) {
                $item = $quotation->items->firstWhere('rfq_item_id', $rfqItem->id);

                if (! $item) {
                    return [[
                        'quotation' => $quotation,
                        'item' => null,
                        'missing' => true,
                        'expired' => $quotation->validity_date !== null
                            && $quotation->validity_date->toDateString() < $today,
                        'compliant' => false,
                        'unit_price' => null,
                        'subtotal' => null,
                        'total' => (float) $quotation->total_amount,
                        'lead_time_days' => $quotation->lead_time_days,
                        'payment_terms' => $quotation->payment_terms,
                    ]];
                }

                return [[
                    'quotation' => $quotation,
                    'item' => $item,
                    'missing' => false,
                    'expired' => $quotation->validity_date !== null
                        && $quotation->validity_date->toDateString() < $today,
                    'compliant' => (bool) $item->is_compliant,
                    'unit_price' => (float) $item->unit_price,
                    'subtotal' => (float) $item->subtotal,
                    'total' => (float) $quotation->total_amount,
                    'lead_time_days' => $quotation->lead_time_days,
                    'payment_terms' => $quotation->payment_terms,
                ]];
            });

            $abstractItem = $abstract->items->firstWhere('rfq_item_id', $rfqItem->id);

            return [
                'rfq_item' => $rfqItem,
                'abstract_item' => $abstractItem,
                'quotes' => $quotes->values(),
                'lowest_price' => $abstractItem?->lowest_price,
                'lowest_compliant_price' => $abstractItem?->lowest_compliant_price,
            ];
        });
    }

    private function validQuotations(Rfq $rfq): Collection
    {
        $today = now()->toDateString();

        return $rfq->quotations()
            ->where('status', QuotationStatus::Submitted)
            ->where(fn ($query) => $query
                ->whereNull('validity_date')
                ->orWhere('validity_date', '>=', $today))
            ->with('items')
            ->get();
    }

    private function ensureDraft(AbstractOfCanvass $abstract): void
    {
        if ($abstract->status !== AbstractStatus::Draft) {
            throw ValidationException::withMessages([
                'abstract' => 'This Abstract of Canvass has been submitted and can no longer be changed.',
            ]);
        }
    }

    private function rebuildAwards(AbstractOfCanvass $abstract): void
    {
        $abstract->awards()->delete();

        $groups = $abstract->items()
            ->whereNotNull('selected_quotation_item_id')
            ->with('selectedQuotationItem.quotation.supplier')
            ->get()
            ->groupBy(fn (AbstractItem $item) => $item->selectedQuotationItem->quotation->supplier_id);

        $total = 0;

        foreach ($groups as $supplierId => $items) {
            $amount = 0;
            $award = SupplierAward::create([
                'abstract_id' => $abstract->id,
                'supplier_id' => $supplierId,
                'award_amount' => 0,
            ]);

            foreach ($items as $abstractItem) {
                $selected = $abstractItem->selectedQuotationItem;
                $lineTotal = (float) $selected->subtotal;
                $amount += $lineTotal;

                SupplierAwardItem::create([
                    'supplier_award_id' => $award->id,
                    'abstract_item_id' => $abstractItem->id,
                    'quantity' => $selected->quantity,
                    'unit_price' => $selected->unit_price,
                    'total' => $lineTotal,
                ]);
            }

            $award->update(['award_amount' => round($amount, 2)]);
            $total += $amount;
        }

        $abstract->update(['total_amount' => round($total, 2)]);
    }
}
