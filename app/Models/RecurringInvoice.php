<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecurringInvoice extends Model
{
    use HasFactory, TenancyTrait, Auditable;

    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'next_invoice_date' => 'date',
        'end_date' => 'date',
        'total_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(RecurringInvoiceItem::class);
    }

    public function generatedInvoices()
    {
        return $this->hasMany(SalesInvoice::class, 'recurring_invoice_id');
    }

    /**
     * Check if invoice should be generated today.
     */
    public function shouldGenerateToday()
    {
        $today = now()->startOfDay();

        return $this->is_active &&
            $this->next_invoice_date &&
            $this->next_invoice_date->lte($today) &&
            (!$this->end_date || $this->next_invoice_date->lte($this->end_date));
    }

    /**
     * Calculate next invoice date based on frequency.
     */
    public function calculateNextDate()
    {
        $currentDate = $this->next_invoice_date ?? $this->start_date;

        switch ($this->frequency) {
            case 'daily':
                return now()->parse($currentDate)->addDay();
            case 'weekly':
                return now()->parse($currentDate)->addWeek();
            case 'bi_weekly':
                return now()->parse($currentDate)->addWeeks(2);
            case 'monthly':
                return now()->parse($currentDate)->addMonth();
            case 'quarterly':
                return now()->parse($currentDate)->addMonths(3);
            case 'semi_annually':
                return now()->parse($currentDate)->addMonths(6);
            case 'annually':
                return now()->parse($currentDate)->addYear();
            default:
                return now()->parse($currentDate)->addMonth();
        }
    }
}
