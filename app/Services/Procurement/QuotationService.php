<?php

namespace App\Services\Procurement;

use App\Enums\QuotationStatus;
use App\Enums\RfqStatus;
use App\Enums\RfqSupplierStatus;
use App\Models\Notification;
use App\Models\Quotation;
use App\Models\QuotationDocument;
use App\Models\QuotationItem;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuotationService
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, Rfq $rfq, Supplier $supplier, ?User $submitter = null): Quotation
    {
        $this->ensureOpen($rfq);

        if (Quotation::query()->where('rfq_id', $rfq->id)->where('supplier_id', $supplier->id)->exists()) {
            throw ValidationException::withMessages([
                'supplier_id' => 'This supplier already has a quotation for this RFQ.',
            ]);
        }

        return DB::transaction(function () use ($data, $rfq, $supplier, $submitter) {
            $quotation = Quotation::create([
                'number' => $this->numbers->generate('QT', 'quotations', 'number'),
                'rfq_id' => $rfq->id,
                'supplier_id' => $supplier->id,
                'submitted_by' => $submitter?->id,
                'status' => QuotationStatus::Draft,
                'subtotal' => 0,
                'tax_amount' => 0,
                'delivery_fee' => $data['delivery_fee'] ?? 0,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'total_amount' => 0,
                'lead_time_days' => $data['lead_time_days'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'validity_date' => $data['validity_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($quotation, $rfq, $data['items']);
            $this->recalculate($quotation, $data);
            $this->storeDocuments($quotation, $data['documents'] ?? [], $submitter);

            $this->audit->record(
                'quotation.created',
                $quotation,
                [],
                $quotation->load('items')->toArray(),
                'quotation',
                $quotation->id,
            );

            return $quotation->load(['items', 'documents']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Quotation $quotation, array $data): Quotation
    {
        $this->ensureOpen($quotation->rfq);

        if ($quotation->status !== QuotationStatus::Draft) {
            throw ValidationException::withMessages([
                'quotation' => 'A submitted quotation can no longer be edited.',
            ]);
        }

        return DB::transaction(function () use ($quotation, $data) {
            $before = $quotation->load('items')->toArray();

            $quotation->update([
                'delivery_fee' => $data['delivery_fee'] ?? 0,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'lead_time_days' => $data['lead_time_days'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'validity_date' => $data['validity_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($quotation, $quotation->rfq, $data['items']);
            $this->recalculate($quotation, $data);
            $this->storeDocuments($quotation, $data['documents'] ?? [], auth()->user());

            $this->audit->record(
                'quotation.updated',
                $quotation,
                $before,
                $quotation->load('items')->toArray(),
                'quotation',
                $quotation->id,
            );

            return $quotation->load(['items', 'documents']);
        });
    }

    public function submit(Quotation $quotation): Quotation
    {
        $this->ensureOpen($quotation->rfq);

        if ($quotation->items()->count() === 0) {
            throw ValidationException::withMessages([
                'items' => 'Add at least one priced item before submitting.',
            ]);
        }

        $before = $quotation->toArray();

        DB::transaction(function () use ($quotation, $before) {
            $now = now();
            $quotation->update([
                'status' => QuotationStatus::Submitted,
                'submitted_at' => $now,
            ]);

            $quotation->rfq->suppliers()
                ->where('supplier_id', $quotation->supplier_id)
                ->update([
                    'status' => RfqSupplierStatus::Responded->value,
                    'sent_at' => $quotation->rfq->suppliers()
                        ->where('supplier_id', $quotation->supplier_id)
                        ->value('sent_at') ?: $now,
                ]);

            $this->audit->record(
                'quotation.submitted',
                $quotation,
                $before,
                $quotation->toArray(),
                'quotation',
                $quotation->id,
            );
        });

        Notification::create([
            'user_id' => $quotation->rfq->buyer_id,
            'type' => 'quotation.submitted',
            'title' => 'Quotation submitted',
            'message' => "{$quotation->supplier->business_name} submitted {$quotation->number} for {$quotation->rfq->number}.",
            'data' => ['quotation_id' => $quotation->id],
            'related_type' => Quotation::class,
            'related_id' => $quotation->id,
        ]);

        return $quotation;
    }

    public function deleteDocument(QuotationDocument $document): void
    {
        $quotationId = $document->quotation_id;
        $before = $document->toArray();

        DB::transaction(function () use ($document, $before, $quotationId) {
            Storage::disk(config('canvass.file_disk', 'local'))->delete($document->file_path);
            $document->delete();

            $this->audit->record(
                'quotation.document_deleted',
                null,
                $before,
                [],
                'quotation',
                $quotationId,
            );
        });
    }

    private function ensureOpen(Rfq $rfq): void
    {
        if ($rfq->status !== RfqStatus::Sent) {
            throw ValidationException::withMessages([
                'rfq' => 'Quotations can only be recorded for a sent RFQ.',
            ]);
        }

        if ($rfq->deadline->isPast()
            && SystemSetting::get('allow_late_submission', '0') !== '1') {
            throw ValidationException::withMessages([
                'deadline' => 'The quotation deadline has passed. An authorized exception is required.',
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(Quotation $quotation, Rfq $rfq, array $items): void
    {
        $allowed = $rfq->items()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $keep = [];

        foreach ($items as $row) {
            $rfqItemId = (int) ($row['rfq_item_id'] ?? 0);

            if (! in_array($rfqItemId, $allowed, true)) {
                continue;
            }

            $quantity = (float) ($row['quantity'] ?? 0);
            $unitPrice = (float) ($row['unit_price'] ?? 0);

            $attributes = [
                'quotation_id' => $quotation->id,
                'rfq_item_id' => $rfqItemId,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'subtotal' => round($quantity * $unitPrice, 2),
                'tax_amount' => (float) ($row['tax_amount'] ?? 0),
                'specs_offered' => $row['specs_offered'] ?? null,
                'is_compliant' => (bool) ($row['is_compliant'] ?? false),
                'notes' => $row['notes'] ?? null,
            ];

            $existing = $quotation->items()->where('rfq_item_id', $rfqItemId)->first();

            if ($existing) {
                $existing->update($attributes);
                $item = $existing;
            } else {
                $item = QuotationItem::create($attributes);
            }

            $keep[] = $item->id;
        }

        if ($keep !== []) {
            $quotation->items()->whereNotIn('id', $keep)->delete();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function recalculate(Quotation $quotation, array $data): void
    {
        $subtotal = (float) $quotation->items()->sum('subtotal');
        $tax = (float) $quotation->items()->sum('tax_amount');
        $delivery = (float) ($data['delivery_fee'] ?? 0);
        $discount = (float) ($data['discount_amount'] ?? 0);

        $quotation->update([
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'delivery_fee' => $delivery,
            'discount_amount' => $discount,
            'total_amount' => round($subtotal + $tax + $delivery - $discount, 2),
        ]);
    }

    /**
     * @param  array<int, array{type: string, file: UploadedFile}>  $documents
     */
    private function storeDocuments(Quotation $quotation, array $documents, ?User $uploader): void
    {
        foreach ($documents as $document) {
            $file = $document['file'] ?? null;

            if (! $file instanceof UploadedFile) {
                continue;
            }

            $original = $file->getClientOriginalName();
            $name = Str::slug(pathinfo($original, PATHINFO_FILENAME))
                .'-'.Str::lower(Str::random(6)).'.'.$file->getClientOriginalExtension();
            $path = $file->storeAs(
                'quotations/'.$quotation->id,
                $name,
                config('canvass.file_disk', 'local'),
            );

            QuotationDocument::create([
                'quotation_id' => $quotation->id,
                'type' => $document['type'] ?? 'Other',
                'file_path' => $path,
                'original_name' => $original,
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'uploaded_by' => $uploader?->id,
            ]);
        }
    }
}
