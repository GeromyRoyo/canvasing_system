<?php

namespace App\Services;

use App\Enums\ApprovalAction;
use App\Enums\CanvassStatus;
use App\Models\Canvass;
use App\Models\CanvassFile;
use App\Models\CanvassRequest;
use App\Models\Item;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CanvassService
{
    public function __construct(
        private readonly StoreLocator $locator,
        private readonly CanvassPdfService $pdf,
    ) {}

    /**
     * Persist a canvass for the chosen stores and generate its PDF snapshot.
     *
     * @param  array<int, int|string>  $storeIds
     *
     * @throws ValidationException
     */
    public function create(
        User $member,
        Item $item,
        array $storeIds,
        float $latitude,
        float $longitude,
        ?string $locationLabel = null,
        ?string $notes = null,
        float $quantity = 1,
        ?CanvassRequest $canvassRequest = null,
    ): Canvass {
        $storeIds = array_values(array_unique(array_map('intval', $storeIds)));

        $minimum = (int) config('canvass.min_stores', 3);
        $maximum = (int) config('canvass.max_stores', 5);

        if (count($storeIds) < $minimum) {
            throw ValidationException::withMessages([
                'store_ids' => "Please select at least {$minimum} stores for this canvass.",
            ]);
        }

        if (count($storeIds) > $maximum) {
            throw ValidationException::withMessages([
                'store_ids' => "You may select up to {$maximum} stores only.",
            ]);
        }

        /** @var Collection<int, Store> $stores */
        $stores = Store::query()
            ->active()
            ->with(['prices' => fn ($query) => $query
                ->where('item_id', $item->id)
                ->where('is_available', true),
            ])
            ->whereIn('id', $storeIds)
            ->get()
            ->keyBy('id');

        if ($stores->count() !== count($storeIds)) {
            throw ValidationException::withMessages([
                'store_ids' => 'One or more selected stores are inactive or no longer available.',
            ]);
        }

        $selections = [];

        foreach ($storeIds as $storeId) {
            $store = $stores->get($storeId);
            $price = $store->prices->first();

            if (! $price) {
                throw ValidationException::withMessages([
                    'store_ids' => "{$store->name} no longer has a price for {$item->name}.",
                ]);
            }

            $selections[] = [
                'store_id' => $store->id,
                'price' => $price->price,
                'distance_km' => round($this->locator->distanceKm(
                    $latitude,
                    $longitude,
                    (float) $store->latitude,
                    (float) $store->longitude,
                ), 2),
            ];
        }

        $canvass = DB::transaction(function () use (
            $member, $item, $latitude, $longitude, $locationLabel, $notes, $quantity, $canvassRequest, $selections
        ) {
            $canvass = Canvass::create([
                'reference_no' => $this->nextReference(),
                'user_id' => $member->id,
                'item_id' => $item->id,
                'canvass_request_id' => $canvassRequest?->id,
                'quantity' => $quantity,
                'status' => CanvassStatus::Submitted,
                'location_label' => $locationLabel,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'notes' => $notes,
                'submitted_at' => now(),
            ]);

            $canvass->selections()->createMany($selections);

            $this->pdf->generate($canvass, $member);

            return $canvass;
        });

        return $canvass->load(['user', 'item', 'request.requester', 'selections.store', 'files']);
    }

    /**
     * Record the head's approval or rejection decision and keep an audit trail.
     */
    public function decide(
        Canvass $canvass,
        User $head,
        ApprovalAction $action,
        ?string $remarks = null,
    ): Canvass {
        if (! $canvass->isPending()) {
            throw new \DomainException('This canvass has already been decided.');
        }

        DB::transaction(function () use ($canvass, $head, $action, $remarks) {
            $canvass->forceFill([
                'status' => $action->status(),
                'approved_by' => $head->id,
                'approved_at' => now(),
                'head_remarks' => $remarks,
            ])->save();

            $canvass->approvals()->create([
                'head_id' => $head->id,
                'action' => $action,
                'remarks' => $remarks,
            ]);
        });

        return $canvass->refresh()->load(['user', 'item', 'selections.store', 'files', 'approvals.head']);
    }

    /**
     * Return the latest saved file, regenerating it when the file is missing.
     */
    public function ensureFile(Canvass $canvass): CanvassFile
    {
        $file = $canvass->latestFile();

        if ($file && $file->existsOnDisk()) {
            return $file;
        }

        return $this->pdf->generate($canvass, $canvass->user);
    }

    /**
     * Sequential daily reference number, e.g. CV-20261027-0001.
     */
    private function nextReference(): string
    {
        $prefix = 'CV-'.now()->format('Ymd').'-';

        $latest = Canvass::query()
            ->where('reference_no', 'like', $prefix.'%')
            ->orderByDesc('reference_no')
            ->value('reference_no');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
