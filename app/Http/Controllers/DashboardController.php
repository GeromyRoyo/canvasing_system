<?php

namespace App\Http\Controllers;

use App\Enums\CanvassingStatus;
use App\Models\CanvassingRequest;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isSupplier()) {
            return redirect()->route('portal.dashboard');
        }

        $stats = [];
        $recent = collect();

        if ($user->isEmployee()) {
            $base = CanvassingRequest::where('requested_by', $user->id);
            $stats = [
                ['label' => 'My Requests', 'value' => (clone $base)->count(), 'foot' => 'All canvassing requests you created'],
                ['label' => 'Processed', 'value' => (clone $base)->whereIn('status', CanvassingStatus::inProgressValues())->count(), 'foot' => 'Requests in progress'],
                ['label' => 'Completed', 'value' => (clone $base)->where('status', CanvassingStatus::Completed->value)->count(), 'foot' => 'Finished canvassing reports'],
                ['label' => 'Suppliers', 'value' => Supplier::active()->count(), 'foot' => 'Active accredited suppliers'],
            ];
            $recent = (clone $base)->with('items')->latest()->limit(6)->get();
        }

        if ($user->isHead()) {
            $stats = [
                ['label' => 'Processed', 'value' => CanvassingRequest::open()->count(), 'foot' => 'Requests in progress'],
                ['label' => 'Completed', 'value' => CanvassingRequest::where('status', CanvassingStatus::Completed->value)->count(), 'foot' => 'Finished canvassing reports'],
                ['label' => 'Suppliers', 'value' => Supplier::active()->count(), 'foot' => 'Active accredited suppliers'],
                ['label' => 'Quotations', 'value' => \App\Models\SupplierQuotation::where('status', 'submitted')->count(), 'foot' => 'Submitted supplier quotations'],
            ];
            $recent = CanvassingRequest::with('requester', 'items')->latest()->limit(8)->get();
        }

        if ($user->isAdmin()) {
            $stats = [
                ['label' => 'Users', 'value' => User::count(), 'foot' => User::where('is_active', true)->count().' active accounts'],
                ['label' => 'Suppliers', 'value' => Supplier::count(), 'foot' => Supplier::active()->count().' active suppliers'],
                ['label' => 'Canvassing Requests', 'value' => CanvassingRequest::count(), 'foot' => CanvassingRequest::open()->count().' currently open'],
                ['label' => 'Quotations', 'value' => \App\Models\SupplierQuotation::where('status', 'submitted')->count(), 'foot' => 'Submitted supplier quotations'],
            ];
            $recent = CanvassingRequest::with('requester', 'items')->latest()->limit(8)->get();
        }

        $canvassReady = CanvassingRequest::forUser($user)
            ->where('status', CanvassingStatus::QuotationsReceived)
            ->with('items')
            ->latest()
            ->get();

        return view('dashboard', compact('user', 'stats', 'recent', 'canvassReady'));
    }
}
