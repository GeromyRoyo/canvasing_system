<?php

namespace App\Http\Controllers\Procurement;

use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\GenerateAbstractRequest;
use App\Http\Requests\Procurement\UpdateAbstractRequest;
use App\Models\AbstractOfCanvass;
use App\Models\Rfq;
use App\Services\Procurement\AbstractService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AbstractController extends Controller
{
    public function __construct(private readonly AbstractService $abstracts) {}

    public function index(): View
    {
        $abstracts = AbstractOfCanvass::query()
            ->with(['rfq', 'rfq.purchaseRequest', 'awards.supplier'])
            ->latest()
            ->paginate(12);

        return view('procurement.abstracts.index', compact('abstracts'));
    }

    public function generate(GenerateAbstractRequest $request): RedirectResponse
    {
        $rfq = Rfq::findOrFail($request->integer('rfq_id'));
        $this->authorize('create', AbstractOfCanvass::class);

        $abstract = $this->abstracts->generate(
            $rfq,
            $request->user(),
            $request->input('sole_source_justification'),
        );

        return redirect()
            ->route('abstracts.show', $abstract)
            ->with('status', "Abstract {$abstract->number} generated from {$rfq->quotations()->where('status', QuotationStatus::Submitted)->count()} quotation(s).");
    }

    public function show(AbstractOfCanvass $abstract): View
    {
        $this->authorize('view', $abstract);

        $abstract->load(['rfq.purchaseRequest', 'preparedBy', 'items.rfqItem', 'awards.supplier']);
        $comparison = $this->abstracts->comparison($abstract);
        $editable = $abstract->status->value === 'draft' && auth()->user()->can('update', $abstract);

        return view('procurement.abstracts.show', compact('abstract', 'comparison', 'editable'));
    }

    public function edit(AbstractOfCanvass $abstract): View
    {
        return $this->show($abstract);
    }

    public function update(UpdateAbstractRequest $request, AbstractOfCanvass $abstract): RedirectResponse
    {
        $this->authorize('update', $abstract);

        $this->abstracts->update($abstract, $request->validated());

        return redirect()
            ->route('abstracts.show', $abstract)
            ->with('status', "Abstract {$abstract->number} updated.");
    }

    public function submit(AbstractOfCanvass $abstract): RedirectResponse
    {
        $this->authorize('submit', $abstract);

        $this->abstracts->submit($abstract);

        return redirect()
            ->route('abstracts.show', $abstract)
            ->with('status', "Abstract {$abstract->number} submitted for approval.");
    }

    public function print(AbstractOfCanvass $abstract): View
    {
        $this->authorize('view', $abstract);

        $abstract->load(['rfq.purchaseRequest', 'preparedBy', 'items.rfqItem', 'awards.supplier']);
        $comparison = $this->abstracts->comparison($abstract);

        return view('procurement.abstracts.print', compact('abstract', 'comparison'));
    }

    public function destroy(AbstractOfCanvass $abstract): RedirectResponse
    {
        $this->authorize('delete', $abstract);

        $abstract->delete();

        return redirect()
            ->route('abstracts.index')
            ->with('status', 'Draft abstract deleted.');
    }
}
