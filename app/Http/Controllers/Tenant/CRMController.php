<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Deal;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CRMController extends Controller
{
    /**
     * Leads Management
     */
    public function leadsIndex(Request $request)
    {
        $leads = Lead::where('tenant_id', Auth::user()->tenant_id)
            ->latest()
            ->paginate(15);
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

        $validated['tenant_id'] = Auth::user()->tenant_id;
        Lead::create($validated);

        return redirect()->back()->with('success', ___('Lead created successfully.'));
    }

    /**
     * Kanban Pipeline
     */
    public function pipeline()
    {
        $deals = Deal::with('lead', 'customer')
            ->where('tenant_id', Auth::user()->tenant_id)
            ->get();

        $stages = [
            'new' => ___('New Opportunity'),
            'contacted' => ___('Contacted'),
            'negotiation' => ___('Negotiation'),
            'won' => ___('Won'),
            'lost' => ___('Lost'),
        ];

        return view('tenant.crm.pipeline', compact('deals', 'stages'));
    }

    public function dealsStore(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'value' => 'required|numeric|min:0',
            'stage' => 'required|in:new,contacted,negotiation,won,lost',
            'probability' => 'required|integer|min:0|max:100',
            'lead_id' => 'nullable|exists:leads,id',
            'customer_id' => 'nullable|exists:customers,id',
            'closing_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $validated['tenant_id'] = Auth::user()->tenant_id;
        Deal::create($validated);

        return redirect()->back()->with('success', ___('Deal added to pipeline.'));
    }

    public function updateDealStage(Request $request, Deal $deal)
    {
        $request->validate(['stage' => 'required|in:new,contacted,negotiation,won,lost']);
        
        $deal->update(['stage' => $request->stage]);
        
        if ($request->stage == 'won' && $deal->lead_id && !$deal->customer_id) {
            // Logic to prompt for customer conversion could be handled here or via a separate modal
        }

        return response()->json(['success' => true]);
    }

    /**
     * Convert Lead to Customer
     */
    public function convertLead(Lead $lead)
    {
        return DB::transaction(function() use ($lead) {
            $customer = Customer::create([
                'tenant_id' => $lead->tenant_id,
                'name' => $lead->name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'address' => $lead->notes, // Approximate
                'current_balance' => 0
            ]);

            $lead->update(['status' => 'interested']); // Or mark as converted
            
            // Link any deals this lead had to the new customer record
            Deal::where('lead_id', $lead->id)->update(['customer_id' => $customer->id]);

            return redirect()->route('tenant.customers.index')->with('success', ___('Lead converted to Customer successfully.'));
        });
    }
}
