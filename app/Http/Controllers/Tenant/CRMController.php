<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\Lead;
use App\Rules\BelongsToTenant;
use App\Services\CrmService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CRMController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view leads', only: ['leadsIndex']),
            new Middleware('permission:manage leads', only: ['leadsStore', 'leadsEdit', 'leadsUpdate', 'convertLead', 'leadsDestroy']),
            new Middleware('permission:view pipeline', only: ['pipeline']),
            new Middleware('permission:manage deals', only: ['dealsStore', 'updateDealStage', 'convertDealToQuotation']),
        ];
    }

    public function __construct(
        protected CrmService $crmService
    ) {}

    public function leadsIndex(Request $request)
    {
        $leads = Lead::latest()->paginate(15);

        return view('tenant.crm.leads.index', compact('leads'));
    }

    public function leadsStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string',
            'source' => 'nullable|string',
            'next_follow_up_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $this->crmService->createLead($validated);

        if ($request->ajax()) {
            return response()->json(['message' => ___('Lead created successfully.')]);
        }

        return redirect()->back()->with('success', ___('Lead created successfully.'));
    }

    public function leadsEdit(Lead $lead)
    {
        return response()->json($lead);
    }

    public function leadsUpdate(Request $request, Lead $lead)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string',
            'source' => 'nullable|string',
            'status' => 'required|in:new,contacted,qualified,converted,lost',
            'next_follow_up_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        if ($lead->status === 'converted' && $validated['status'] !== 'converted') {
            return response()->json(['message' => ___('Cannot revert a converted lead.')], 422);
        }

        $lead->update($validated);

        return response()->json(['message' => ___('Lead updated successfully.')]);
    }

    public function pipeline()
    {
        $deals = Deal::with('lead', 'customer')->get();
        $leads = Lead::orderBy('name')->get(['id', 'name']);

        $stages = [
            'new' => ___('New Opportunity'),
            'contacted' => ___('Contacted'),
            'negotiation' => ___('Negotiation'),
            'won' => ___('Won'),
            'lost' => ___('Lost'),
        ];

        return view('tenant.crm.pipeline', compact('deals', 'leads', 'stages'));
    }

    public function dealsStore(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'value' => 'required|numeric|min:0',
            'stage' => 'required|in:new,contacted,negotiation,won,lost',
            'probability' => 'required|integer|min:0|max:100',
            'lead_id' => ['nullable', new BelongsToTenant('leads')],
            'customer_id' => ['nullable', new BelongsToTenant('customers')],
            'closing_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $this->crmService->createDeal($validated);

        return redirect()->back()->with('success', ___('Deal added to pipeline.'));
    }

    public function updateDealStage(Request $request, Deal $deal)
    {
        $request->validate(['stage' => 'required|in:new,contacted,negotiation,won,lost']);

        $this->crmService->updateDealStage($deal, $request->stage);

        return response()->json(['success' => true]);
    }

    public function convertDealToQuotation(Request $request, Deal $deal)
    {
        try {
            $quotation = $this->crmService->convertDealToQuotation($deal);

            return redirect()->route('tenant.quotations.show', $quotation->id)
                ->with('success', ___('Quotation created from Deal successfully.'));
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function convertLead(Lead $lead)
    {
        try {
            $this->crmService->convertLeadToCustomer($lead);

            return redirect()->route('tenant.customers.index')->with('success', ___('Lead converted to Customer successfully.'));
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function leadsDestroy(Lead $lead)
    {
        $lead->delete();

        return response()->json(['message' => ___('Lead deleted successfully.')]);
    }
}
