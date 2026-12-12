<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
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
        return DB::transaction(function () use ($lead) {
            $lockedLead = Lead::lockForUpdate()->findOrFail($lead->id);

            if ($lockedLead->status === 'converted') {
                throw new \RuntimeException(___('This lead has already been converted.'));
            }

            $customer = Customer::create([
                'tenant_id' => $lockedLead->tenant_id,
                'lead_id' => $lockedLead->id,
                'name' => $lockedLead->name,
                'email' => $lockedLead->email,
                'phone' => $lockedLead->phone,
                'address' => null,
                'current_balance' => 0,
            ]);

            $lockedLead->update(['status' => 'converted']);

            // Link existing deals to the new customer while preserving lead_id attribution trail
            Deal::where('lead_id', $lockedLead->id)->update([
                'customer_id' => $customer->id,
            ]);

            return $customer;
        });
    }

    /**
     * Convert a CRM Deal into a Sales Quotation (closing CRM -> O2C gap).
     * Automatically converts the Deal's Lead into a Customer if no Customer is attached yet.
     */
    public function convertDealToQuotation(Deal $deal, array $items = [], ?string $validUntil = null): Quotation
    {
        return DB::transaction(function () use ($deal, $items, $validUntil) {
            $lockedDeal = Deal::with(['lead', 'customer'])->lockForUpdate()->findOrFail($deal->id);

            $customerId = $lockedDeal->customer_id;

            if (!$customerId && $lockedDeal->lead) {
                $existingCustomer = Customer::where('tenant_id', $lockedDeal->tenant_id)
                    ->where('lead_id', $lockedDeal->lead->id)
                    ->first();

                if ($existingCustomer) {
                    $customerId = $existingCustomer->id;
                } else {
                    $customer = $this->convertLeadToCustomer($lockedDeal->lead);
                    $customerId = $customer->id;
                }

                $lockedDeal->update(['customer_id' => $customerId]);
            }

            if (!$customerId) {
                throw new \RuntimeException(___('Deal must be linked to a Customer or Lead before creating a Quotation.'));
            }

            /** @var DocumentNumberService $docService */
            $docService = app(DocumentNumberService::class);
            $subtotal = !empty($items)
                ? collect($items)->sum(fn ($i) => (float) $i['quantity'] * (float) $i['unit_price'])
                : (float) $lockedDeal->value;

            $quotation = Quotation::create([
                'tenant_id' => $lockedDeal->tenant_id,
                'reference_number' => $docService->nextQuotation($lockedDeal->tenant_id),
                'customer_id' => $customerId,
                'deal_id' => $lockedDeal->id,
                'date' => now()->format('Y-m-d'),
                'valid_until' => $validUntil ?? now()->addDays(14)->format('Y-m-d'),
                'status' => 'draft',
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => $subtotal,
                'notes' => ___('Generated from CRM Deal: ') . $lockedDeal->title,
                'user_id' => Auth::id(),
            ]);

            foreach ($items as $item) {
                QuotationItem::create([
                    'quotation_id' => $quotation->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => (float) $item['quantity'] * (float) $item['unit_price'],
                ]);
            }

            return $quotation->load(['items', 'customer']);
        });
    }
}
