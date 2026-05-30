<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Deal;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CRMController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view leads', only: ['leadsIndex', 'leadsEdit']),
            new Middleware('permission:manage leads', only: ['leadsStore', 'leadsUpdate', 'convertLead']),
            new Middleware('permission:view pipeline', only: ['pipeline']),
            new Middleware('permission:manage deals', only: ['dealsStore', 'updateDealStage']),
        ];
    }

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
        $validated['status'] = 'new';
        $lead = Lead::create($validated);

        // Notify Tenant about the new lead
        notifyTenant(
            $validated['tenant_id'],
            ___('New Lead Acquired'),
            ___('A new lead "') . $lead->name . ___('" has been added to the system.'),
            route('tenant.crm.leads.index'),
            'info'
        );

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
            'status' => 'required|string',
            'next_follow_up_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $lead->update($validated);

        return response()->json(['message' => ___('Lead updated successfully.')]);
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
        if ($lead->status === 'converted') {
            return redirect()->back()->with('error', ___('This lead has already been converted.'));
        }

        return DB::transaction(function() use ($lead) {
            $customer = Customer::create([
                'tenant_id' => $lead->tenant_id,
                'lead_id' => $lead->id,
                'name' => $lead->name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'address' => $lead->notes,
                'current_balance' => 0
            ]);

            $lead->update(['status' => 'converted']);
            
            // Link any deals this lead had to the new customer record
            Deal::where('lead_id', $lead->id)->update(['customer_id' => $customer->id, 'lead_id' => null]);

            return redirect()->route('tenant.customers.index')->with('success', ___('Lead converted to Customer successfully.'));
        });
    }

    public function leadsDestroy(Lead $lead)
    {
        $lead->delete();
        return response()->json(['message' => ___('Lead deleted successfully.')]);
    }
}
