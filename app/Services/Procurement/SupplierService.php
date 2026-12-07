<?php

namespace App\Services\Procurement;

use App\Enums\AccreditationStatus;
use App\Enums\DocumentReviewStatus;
use App\Enums\SupplierStatus;
use App\Models\Notification;
use App\Models\Supplier;
use App\Models\SupplierDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SupplierService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Supplier
    {
        return DB::transaction(function () use ($data) {
            $supplier = Supplier::create([
                'business_name' => $data['business_name'],
                'trade_name' => $data['trade_name'] ?? null,
                'registration_no' => $data['registration_no'] ?? null,
                'contact_person' => $data['contact_person'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'province' => $data['province'] ?? null,
                'accreditation_status' => AccreditationStatus::Pending,
                'status' => SupplierStatus::Active,
                'notes' => $data['notes'] ?? null,
            ]);

            $supplier->categories()->sync($data['category_ids'] ?? []);
            $this->storeDocuments($supplier, $data['documents'] ?? []);

            $this->audit->record(
                'supplier.created',
                $supplier,
                [],
                $supplier->load('categories')->toArray(),
                'supplier',
                $supplier->id,
            );

            return $supplier->load(['categories', 'documents']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Supplier $supplier, array $data): Supplier
    {
        return DB::transaction(function () use ($supplier, $data) {
            $before = $supplier->load('categories')->toArray();

            $supplier->update(array_filter([
                'business_name' => $data['business_name'],
                'trade_name' => $data['trade_name'] ?? null,
                'registration_no' => $data['registration_no'] ?? null,
                'contact_person' => $data['contact_person'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'province' => $data['province'] ?? null,
                'notes' => $data['notes'] ?? null,
            ], fn ($value) => $value !== null));

            $supplier->categories()->sync($data['category_ids'] ?? []);
            $this->storeDocuments($supplier, $data['documents'] ?? []);

            $this->audit->record(
                'supplier.updated',
                $supplier,
                $before,
                $supplier->load('categories')->toArray(),
                'supplier',
                $supplier->id,
            );

            return $supplier->load(['categories', 'documents']);
        });
    }

    public function accredit(Supplier $supplier, AccreditationStatus $status): Supplier
    {
        $before = $supplier->toArray();

        $supplier->update([
            'accreditation_status' => $status,
            'accredited_at' => $status === AccreditationStatus::Accredited ? now()->toDateString() : null,
        ]);

        $this->audit->record(
            'supplier.accreditation_changed',
            $supplier,
            $before,
            $supplier->toArray(),
            'supplier',
            $supplier->id,
        );

        return $supplier;
    }

    public function setStatus(Supplier $supplier, SupplierStatus $status): Supplier
    {
        $before = $supplier->toArray();
        $supplier->update(['status' => $status]);

        $this->audit->record(
            'supplier.status_changed',
            $supplier,
            $before,
            $supplier->toArray(),
            'supplier',
            $supplier->id,
        );

        return $supplier;
    }

    public function reviewDocument(
        SupplierDocument $document,
        DocumentReviewStatus $status,
        ?string $notes,
        User $reviewer,
    ): SupplierDocument {
        $before = $document->load('supplier')->toArray();

        DB::transaction(function () use ($document, $status, $notes, $reviewer, $before) {
            $document->update([
                'review_status' => $status,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            $this->audit->record(
                'supplier.document_reviewed',
                $document->supplier,
                $before,
                $document->toArray(),
                'supplier',
                $document->supplier_id,
            );
        });

        foreach ($document->supplier->users()->active()->get() as $user) {
            Notification::create([
                'user_id' => $user->id,
                'type' => 'supplier.document_reviewed',
                'title' => 'Document '.$status->value,
                'message' => "{$document->type} for {$document->supplier->business_name} was {$status->value}.",
                'data' => ['supplier_document_id' => $document->id],
                'related_type' => Supplier::class,
                'related_id' => $document->supplier_id,
            ]);
        }

        return $document->load('reviewer', 'supplier');
    }

    public function deleteDocument(SupplierDocument $document): void
    {
        $supplierId = $document->supplier_id;
        $before = $document->toArray();

        DB::transaction(function () use ($document, $before, $supplierId) {
            Storage::disk(config('canvass.file_disk', 'local'))->delete($document->file_path);
            $document->delete();

            $this->audit->record(
                'supplier.document_deleted',
                null,
                $before,
                [],
                'supplier',
                $supplierId,
            );
        });
    }

    public function delete(Supplier $supplier): void
    {
        $before = $supplier->load(['categories', 'documents'])->toArray();
        $id = $supplier->id;

        DB::transaction(function () use ($supplier, $before, $id) {
            foreach ($supplier->documents as $document) {
                Storage::disk(config('canvass.file_disk', 'local'))->delete($document->file_path);
            }

            $supplier->delete();

            $this->audit->record('supplier.deleted', null, $before, [], 'supplier', $id);
        });
    }

    /**
     * @param  array<int, array{type: string, file: UploadedFile}>  $documents
     */
    private function storeDocuments(Supplier $supplier, array $documents): void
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
                'suppliers/'.$supplier->id,
                $name,
                config('canvass.file_disk', 'local'),
            );

            SupplierDocument::create([
                'supplier_id' => $supplier->id,
                'type' => $document['type'] ?? 'Other',
                'file_path' => $path,
                'original_name' => $original,
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
            ]);
        }
    }
}
