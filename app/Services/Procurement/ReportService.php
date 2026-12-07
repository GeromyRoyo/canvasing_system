<?php

namespace App\Services\Procurement;

use App\Models\AbstractOfCanvass;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Support\Money;

class ReportService
{
    public const TYPES = [
        'purchase-requests', 'canvassing', 'quotation-comparison',
        'abstracts', 'purchase-orders', 'transaction-history',
        'budget-utilization', 'supplier-performance', 'audit-trail',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, meta: array<string, string>, columns: array<int, array{key: string, label: string}>, rows: array<int, array<string, mixed>>, totals: array<string, string>|null}
     */
    public function build(string $type, array $filters = []): array
    {
        return match ($type) {
            'purchase-requests' => $this->purchaseRequests($filters),
            'canvassing' => $this->canvassing($filters),
            'quotation-comparison' => $this->quotationComparison($filters),
            'abstracts' => $this->abstracts($filters),
            'purchase-orders' => $this->purchaseOrders($filters),
            'transaction-history' => $this->transactionHistory($filters),
            'budget-utilization' => $this->budgetUtilization(),
            'supplier-performance' => $this->supplierPerformance(),
            'audit-trail' => $this->auditTrail($filters),
            default => abort(404),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function purchaseRequests(array $filters): array
    {
        $rows = PurchaseRequest::query()
            ->with(['department', 'requestor', 'items', 'approvals.approver'])
            ->when(trim((string) ($filters['from'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('created_at', '>=', $filters['from']))
            ->when(trim((string) ($filters['to'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('created_at', '<=', $filters['to']))
            ->when(trim((string) ($filters['status'] ?? '')) !== '', fn ($q) => $q
                ->where('status', $filters['status']))
            ->latest()
            ->get()
            ->map(function (PurchaseRequest $request) {
                $approval = $request->approvals
                    ->where('decision', 'approved')
                    ->last();

                return [
                    'number' => $request->number,
                    'date' => $request->created_at->format('M d, Y'),
                    'purpose' => $request->purpose,
                    'department' => $request->department->name,
                    'requestor' => $request->requestor->name,
                    'items' => $request->items->count(),
                    'total' => Money::format($request->estimated_total),
                    'status' => $request->status->label(),
                    'approved_by' => $approval?->approver->name ?: '—',
                ];
            })
            ->all();

        return $this->report(
            'Purchase Request Report',
            ['Rows' => count($rows).' purchase requests'],
            [
                ['key' => 'number', 'label' => 'PR Number'],
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'purpose', 'label' => 'Purpose'],
                ['key' => 'department', 'label' => 'Department'],
                ['key' => 'requestor', 'label' => 'Requestor'],
                ['key' => 'items', 'label' => 'Items'],
                ['key' => 'total', 'label' => 'Estimated Total'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'approved_by', 'label' => 'Approved By'],
            ],
            $rows,
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function canvassing(array $filters): array
    {
        $rows = Rfq::query()
            ->with(['purchaseRequest', 'buyer', 'suppliers', 'quotations.supplier'])
            ->when(trim((string) ($filters['from'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('rfq_date', '>=', $filters['from']))
            ->when(trim((string) ($filters['to'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('rfq_date', '<=', $filters['to']))
            ->latest('rfq_date')
            ->get()
            ->map(fn (Rfq $rfq) => [
                'number' => $rfq->number,
                'pr' => $rfq->purchaseRequest->number,
                'date' => $rfq->rfq_date->format('M d, Y'),
                'deadline' => $rfq->deadline->format('M d, Y'),
                'buyer' => $rfq->buyer->name,
                'suppliers' => $rfq->suppliers->count(),
                'quotations' => $rfq->quotations->count(),
                'lowest' => $rfq->quotations->isNotEmpty()
                    ? Money::format($rfq->quotations->min('total_amount'))
                    : '—',
                'status' => $rfq->status->label(),
            ])
            ->all();

        return $this->report(
            'Supplier Canvassing Report',
            ['Rows' => count($rows).' RFQs'],
            [
                ['key' => 'number', 'label' => 'RFQ Number'],
                ['key' => 'pr', 'label' => 'PR Number'],
                ['key' => 'date', 'label' => 'RFQ Date'],
                ['key' => 'deadline', 'label' => 'Deadline'],
                ['key' => 'buyer', 'label' => 'Buyer'],
                ['key' => 'suppliers', 'label' => 'Invited'],
                ['key' => 'quotations', 'label' => 'Quotes'],
                ['key' => 'lowest', 'label' => 'Lowest Quote'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            $rows,
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function quotationComparison(array $filters): array
    {
        $rows = [];
        $rfqId = (int) ($filters['rfq_id'] ?? 0);
        $rfqs = $rfqId > 0
            ? Rfq::query()->whereKey($rfqId)->get()
            : Rfq::query()->with('quotations')->has('quotations')->get();

        foreach ($rfqs as $rfq) {
            $rfq->loadMissing(['items', 'quotations.supplier', 'quotations.items']);

            foreach ($rfq->items as $item) {
                foreach ($rfq->quotations as $quotation) {
                    $line = $quotation->items->firstWhere('rfq_item_id', $item->id);

                    if (! $line) {
                        continue;
                    }

                    $rows[] = [
                        'rfq' => $rfq->number,
                        'item' => $item->item_name,
                        'specification' => $line->specs_offered ?: $item->specifications ?: '—',
                        'quantity' => rtrim(rtrim(number_format($line->quantity, 2), '0'), '.').' '.$item->unit,
                        'supplier' => $quotation->supplier->business_name,
                        'unit_price' => Money::format($line->unit_price),
                        'subtotal' => Money::format($line->subtotal),
                        'tax' => Money::format($line->tax_amount),
                        'lead_time' => $quotation->lead_time_days ?? '—',
                        'compliance' => $line->is_compliant ? 'Compliant' : 'Non-compliant',
                    ];
                }
            }
        }

        return $this->report(
            'Supplier Quotation Comparison',
            ['Rows' => count($rows).' quoted lines'],
            [
                ['key' => 'rfq', 'label' => 'RFQ'],
                ['key' => 'item', 'label' => 'Item'],
                ['key' => 'specification', 'label' => 'Specification'],
                ['key' => 'quantity', 'label' => 'Quantity'],
                ['key' => 'supplier', 'label' => 'Supplier'],
                ['key' => 'unit_price', 'label' => 'Unit Price'],
                ['key' => 'subtotal', 'label' => 'Subtotal'],
                ['key' => 'tax', 'label' => 'Tax'],
                ['key' => 'lead_time', 'label' => 'Lead Time (days)'],
                ['key' => 'compliance', 'label' => 'Compliance'],
            ],
            $rows,
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function abstracts(array $filters): array
    {
        $rows = AbstractOfCanvass::query()
            ->with(['rfq.purchaseRequest', 'preparedBy', 'awards.supplier'])
            ->when(trim((string) ($filters['from'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('created_at', '>=', $filters['from']))
            ->when(trim((string) ($filters['to'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('created_at', '<=', $filters['to']))
            ->latest()
            ->get()
            ->map(fn (AbstractOfCanvass $abstract) => [
                'number' => $abstract->number,
                'rfq' => $abstract->rfq->number,
                'pr' => $abstract->rfq->purchaseRequest->number,
                'prepared_by' => $abstract->preparedBy->name,
                'award_type' => $abstract->award_type->label(),
                'suppliers' => $abstract->awards->pluck('supplier.business_name')->implode('; ') ?: '—',
                'total' => Money::format($abstract->total_amount),
                'status' => $abstract->status->label(),
            ])
            ->all();

        return $this->report(
            'Abstract of Canvass Report',
            ['Rows' => count($rows).' abstracts'],
            [
                ['key' => 'number', 'label' => 'Abstract Number'],
                ['key' => 'rfq', 'label' => 'RFQ'],
                ['key' => 'pr', 'label' => 'PR'],
                ['key' => 'prepared_by', 'label' => 'Prepared By'],
                ['key' => 'award_type', 'label' => 'Award Type'],
                ['key' => 'suppliers', 'label' => 'Awarded Suppliers'],
                ['key' => 'total', 'label' => 'Total Awarded'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            $rows,
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function purchaseOrders(array $filters): array
    {
        $rows = PurchaseOrder::query()
            ->with(['supplier', 'purchaseRequest', 'rfq'])
            ->when(trim((string) ($filters['from'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('order_date', '>=', $filters['from']))
            ->when(trim((string) ($filters['to'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('order_date', '<=', $filters['to']))
            ->latest('order_date')
            ->get()
            ->map(fn (PurchaseOrder $order) => [
                'number' => $order->number,
                'date' => $order->order_date->format('M d, Y'),
                'supplier' => $order->supplier->business_name,
                'pr' => $order->purchaseRequest->number,
                'rfq' => $order->rfq->number,
                'delivery' => optional($order->expected_delivery_date)->format('M d, Y') ?: '—',
                'total' => Money::format($order->total_amount),
                'status' => $order->status->label(),
            ])
            ->all();

        return $this->report(
            'Approved Purchase Orders',
            ['Rows' => count($rows).' purchase orders'],
            [
                ['key' => 'number', 'label' => 'PO Number'],
                ['key' => 'date', 'label' => 'Order Date'],
                ['key' => 'supplier', 'label' => 'Supplier'],
                ['key' => 'pr', 'label' => 'PR'],
                ['key' => 'rfq', 'label' => 'RFQ'],
                ['key' => 'delivery', 'label' => 'Expected Delivery'],
                ['key' => 'total', 'label' => 'Total'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            $rows,
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function transactionHistory(array $filters): array
    {
        $rows = [];
        $from = trim((string) ($filters['from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? ''));
        $within = fn ($date) => ($from === '' || $date->toDateString() >= $from)
            && ($to === '' || $date->toDateString() <= $to);

        foreach (PurchaseRequest::query()->get() as $model) {
            if ($within($model->created_at)) {
                $rows[] = $this->historyRow('Purchase request', $model->number, $model->created_at, $model->purpose, $model->status->label(), $model->estimated_total);
            }
        }

        foreach (Rfq::query()->get() as $model) {
            if ($within($model->created_at)) {
                $rows[] = $this->historyRow('RFQ', $model->number, $model->created_at, 'Canvassing for '.$model->purchaseRequest->number, $model->status->label());
            }
        }

        foreach (Quotation::query()->with('supplier')->get() as $model) {
            if ($within($model->created_at)) {
                $rows[] = $this->historyRow('Quotation', $model->number, $model->created_at, $model->supplier->business_name, $model->status->label(), $model->total_amount);
            }
        }

        foreach (AbstractOfCanvass::query()->get() as $model) {
            if ($within($model->created_at)) {
                $rows[] = $this->historyRow('Abstract', $model->number, $model->created_at, $model->recommendation ?: 'Price comparison', $model->status->label(), $model->total_amount);
            }
        }

        foreach (PurchaseOrder::query()->get() as $model) {
            if ($within($model->created_at)) {
                $rows[] = $this->historyRow('Purchase order', $model->number, $model->created_at, $model->supplier->business_name, $model->status->label(), $model->total_amount);
            }
        }

        usort($rows, fn ($a, $b) => strcmp($b['sort'], $a['sort']));

        foreach ($rows as &$row) {
            unset($row['sort']);
        }

        return $this->report(
            'Procurement Transaction History',
            ['Rows' => count($rows).' transactions'],
            [
                ['key' => 'type', 'label' => 'Type'],
                ['key' => 'number', 'label' => 'Number'],
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'description', 'label' => 'Description'],
                ['key' => 'amount', 'label' => 'Amount'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            $rows,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function budgetUtilization(): array
    {
        $rows = Budget::query()->with('department')->get()->map(fn (Budget $budget) => [
            'department' => $budget->department->name,
            'code' => $budget->code,
            'fiscal_year' => $budget->fiscal_year,
            'allocated' => Money::format($budget->allocated_amount),
            'spent' => Money::format($budget->spent_amount),
            'remaining' => Money::format($budget->remainingAmount()),
            'utilization' => $budget->allocated_amount > 0
                ? number_format(((float) $budget->spent_amount / (float) $budget->allocated_amount) * 100, 1).'%'
                : '0%',
        ])->all();

        return $this->report(
            'Budget Utilization',
            ['Rows' => count($rows).' budgets'],
            [
                ['key' => 'department', 'label' => 'Department'],
                ['key' => 'code', 'label' => 'Budget Code'],
                ['key' => 'fiscal_year', 'label' => 'Fiscal Year'],
                ['key' => 'allocated', 'label' => 'Allocated'],
                ['key' => 'spent', 'label' => 'Spent'],
                ['key' => 'remaining', 'label' => 'Remaining'],
                ['key' => 'utilization', 'label' => 'Utilization'],
            ],
            $rows,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function supplierPerformance(): array
    {
        $rows = Supplier::query()
            ->with(['quotations', 'awards'])
            ->get()
            ->map(function (Supplier $supplier) {
                $submitted = $supplier->quotations->where('status', 'submitted')->count();
                $awards = $supplier->awards->count();
                $amount = $supplier->awards->sum('award_amount');

                return [
                    'supplier' => $supplier->business_name,
                    'status' => $supplier->status->value,
                    'accreditation' => $supplier->accreditation_status->value,
                    'quotations' => $supplier->quotations->count(),
                    'submitted' => $submitted,
                    'awards' => $awards,
                    'win_rate' => $submitted > 0 ? number_format(($awards / $submitted) * 100, 1).'%' : '0%',
                    'awarded_amount' => Money::format($amount),
                ];
            })
            ->all();

        return $this->report(
            'Supplier Performance',
            ['Rows' => count($rows).' suppliers'],
            [
                ['key' => 'supplier', 'label' => 'Supplier'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'accreditation', 'label' => 'Accreditation'],
                ['key' => 'quotations', 'label' => 'Quotations'],
                ['key' => 'submitted', 'label' => 'Submitted'],
                ['key' => 'awards', 'label' => 'Awards'],
                ['key' => 'win_rate', 'label' => 'Win Rate'],
                ['key' => 'awarded_amount', 'label' => 'Awarded Amount'],
            ],
            $rows,
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function auditTrail(array $filters): array
    {
        $rows = AuditLog::query()
            ->when(trim((string) ($filters['from'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('created_at', '>=', $filters['from']))
            ->when(trim((string) ($filters['to'] ?? '')) !== '', fn ($q) => $q
                ->whereDate('created_at', '<=', $filters['to']))
            ->when(trim((string) ($filters['action'] ?? '')) !== '', fn ($q) => $q
                ->where('action', 'like', '%'.$filters['action'].'%'))
            ->latest('created_at')
            ->get()
            ->map(fn (AuditLog $log) => [
                'date' => $log->created_at->format('M d, Y h:i A'),
                'user' => $log->user_name,
                'role' => $log->user_role ?: '—',
                'action' => $log->action,
                'record' => $log->auditable_type
                    ? class_basename($log->auditable_type).' #'.$log->auditable_id
                    : '—',
                'transaction' => $log->transaction_type
                    ? $log->transaction_type.' #'.$log->transaction_id
                    : '—',
            ])
            ->all();

        return $this->report(
            'Audit Trail Report',
            ['Rows' => count($rows).' audit entries'],
            [
                ['key' => 'date', 'label' => 'Date & Time'],
                ['key' => 'user', 'label' => 'User'],
                ['key' => 'role', 'label' => 'Role'],
                ['key' => 'action', 'label' => 'Action'],
                ['key' => 'record', 'label' => 'Affected Record'],
                ['key' => 'transaction', 'label' => 'Transaction'],
            ],
            $rows,
        );
    }

    /**
     * @param  array<int, array{key: string, label: string}>  $columns
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function report(string $title, array $meta, array $columns, array $rows): array
    {
        return [
            'title' => $title,
            'meta' => $meta + ['Generated at' => now()->format('M d, Y h:i A')],
            'columns' => $columns,
            'rows' => $rows,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function historyRow(string $type, string $number, $date, string $description, string $status, float|int|string|null $amount = null): array
    {
        return [
            'type' => $type,
            'number' => $number,
            'date' => $date->format('M d, Y h:i A'),
            'description' => $description,
            'amount' => $amount === null ? '—' : Money::format($amount),
            'status' => $status,
            'sort' => $date->toDateTimeString(),
        ];
    }
}
