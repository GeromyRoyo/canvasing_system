<?php

namespace App\Support;

use App\Models\CanvassingRequest;
use App\Models\Supplier;
use App\Models\SupplierRfq;

class DocumentNumber
{
    public static function requestReference(): string
    {
        $year = now()->year;
        $prefix = 'CR-'.$year.'-';
        $last = CanvassingRequest::where('reference_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('reference_no');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        do {
            $number = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (CanvassingRequest::where('reference_no', $number)->exists());

        return $number;
    }

    public static function supplierCode(): string
    {
        $last = Supplier::orderByDesc('id')->value('code');
        $next = $last ? ((int) substr($last, -3)) + 1 : 1;

        do {
            $code = 'SUP-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            $next++;
        } while (Supplier::where('code', $code)->exists());

        return $code;
    }

    public static function rfq(CanvassingRequest $request, Supplier $supplier): string
    {
        return 'RFQ-'.now()->year.'-'.str_pad((string) $request->id, 4, '0', STR_PAD_LEFT).'-'.str_pad((string) $supplier->id, 2, '0', STR_PAD_LEFT);
    }

    public static function quotation(SupplierRfq $rfq): string
    {
        return 'QTN-'.now()->year.'-'.str_pad((string) $rfq->id, 4, '0', STR_PAD_LEFT);
    }

    public static function report(CanvassingRequest $request): string
    {
        return 'CANV-REP-'.now()->year.'-'.str_pad((string) $request->id, 4, '0', STR_PAD_LEFT);
    }
}
