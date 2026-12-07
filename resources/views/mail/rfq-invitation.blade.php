<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Request for Quotation {{ $rfq->number }}</title>
</head>
<body style="font-family: Segoe UI, Arial, sans-serif; color: #0f172a; line-height: 1.5;">
    <h2>Request for Quotation {{ $rfq->number }}</h2>

    <p>Dear {{ $supplier->contact_person ?: $supplier->business_name }},</p>

    <p>You are invited to submit a quotation for <strong>{{ $rfq->purchaseRequest->purpose }}</strong>.</p>

    <ul>
        <li><strong>RFQ number:</strong> {{ $rfq->number }}</li>
        <li><strong>Related PR:</strong> {{ $rfq->purchaseRequest->number }}</li>
        <li><strong>RFQ date:</strong> {{ $rfq->rfq_date->format('M d, Y') }}</li>
        <li><strong>Submission deadline:</strong> {{ $rfq->deadline->format('M d, Y h:i A') }}</li>
        <li><strong>Payment terms:</strong> {{ $rfq->payment_terms ?: 'To be agreed' }}</li>
    </ul>

    <p>Please log in to the vendor portal to view the requested items and submit your quotation before the deadline.</p>

    <p><a href="{{ route('dashboard') }}">Open vendor portal</a></p>

    <p>Thanks,<br>{{ config('canvass.org_name', config('app.name')) }}</p>
</body>
</html>
