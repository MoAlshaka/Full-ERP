<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Deal;
use App\Models\Lead;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class CrmService
{
    public function createLead(array $data): Lead
    {
        $tenantId = TenantContext::id();
        $data['tenant_id'] = $tenantId;
        $data['status'] = $data['status'] ?? 'new';

        $lead = Lead::create($data);

        notifyTenant(
            $tenantId,
            ___('New Lead Acquired'),
            ___('A new lead "') . $lead->name . ___('" has been added to the system.'),
            route('tenant.crm.leads.index'),
            'info'
        );

        return $lead;
    }

    public function createDeal(array $data): Deal
    {
        $data['tenant_id'] = TenantContext::id();

        return Deal::create($data);
    }

    public function updateDealStage(Deal $deal, string $stage): Deal
    {
        $deal->update(['stage' => $stage]);

        return $deal->fresh();
    }

    public function convertLeadToCustomer(Lead $lead): Customer
    {
        if ($lead->status === 'converted') {
            throw new \RuntimeException(___('This lead has already been converted.'));
        }

        return DB::transaction(function () use ($lead) {
            $customer = Customer::create([
                'tenant_id' => $lead->tenant_id,
                'lead_id' => $lead->id,
                'name' => $lead->name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'address' => $lead->notes,
                'current_balance' => 0,
            ]);

            $lead->update(['status' => 'converted']);

            Deal::where('lead_id', $lead->id)->update([
                'customer_id' => $customer->id,
                'lead_id' => null,
            ]);

            return $customer;
        });
    }
}
