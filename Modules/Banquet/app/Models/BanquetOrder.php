<?php

namespace Modules\Banquet\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class BanquetOrder extends Model implements AuditableContract
{
    use Auditable, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'order_id',
        'preparation_date',
        'customer_id',
        'contact_person_name',
        'department',
        'contact_person_phone',
        'contact_person_email',
        'referred_by',
        'contact_person_name_ii',
        'contact_person_phone_ii',
        'contact_person_email_ii',
        'total_revenue',
        'expenses',
        'profit_margin',
        'status',
        'hall_rental_fees',
        'tin_number',
        'guarantee_letter_attached',
        'guest_account_no',
        'wifi_password',
        'av_requirements',
        'parking_arrangement',
        'billing_instructions',
        'service_charge_enabled',
        'service_charge_rate',
        'service_charge_taxable',
        'vat_rate',
        'prices_include_tax',
        'subtotal',
        'discount_amount',
        'discount_reason',
        'service_charge_amount',
        'vat_amount',
        'grand_total',
        'taxable_subtotal',
        'hall_rental_vat_applicable',
        'pricing_version',
        'tax_calculated_at',
        'recalculated_at',
        'recalculated_by',
    ];

    protected $casts = [
        'preparation_date' => 'date',
        'guarantee_letter_attached' => 'boolean',
        'service_charge_enabled' => 'boolean',
        'service_charge_rate' => 'decimal:2',
        'service_charge_taxable' => 'boolean',
        'vat_rate' => 'decimal:2',
        'prices_include_tax' => 'boolean',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'service_charge_amount' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'taxable_subtotal' => 'decimal:2',
        'hall_rental_vat_applicable' => 'boolean',
        'tax_calculated_at' => 'datetime',
        'recalculated_at' => 'datetime',
    ];

    public function payments()
    {
        return $this->hasMany(BanquetPayment::class);
    }

    public function beoRevisions()
    {
        return $this->hasMany(BanquetBeoRevision::class)->orderByDesc('revision_no');
    }

    public function latestBeoRevision()
    {
        return $this->hasOne(BanquetBeoRevision::class)->latestOfMany('revision_no');
    }

    public function getPaidAmountAttribute()
    {
        return $this->payments->sum('amount');
    }

    public function getBalanceDueAttribute()
    {
        // Total Revenue - Total Paid
        return $this->total_revenue - $this->paid_amount;
    }

    public function getPaymentStatusAttribute()
    {
        if ($this->paid_amount <= 0) {
            return 'Unpaid';
        }
        if ($this->balance_due <= 0) {
            return 'Fully Paid';
        }

        return 'Partial';
    }

    /**
     * Get the customer that owns the banquet order.
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the event days for the banquet order.
     */
    public function eventDays()
    {
        return $this->hasMany(BanquetOrderDay::class);
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName()
    {
        return 'order_id'; // Use order_id instead of id for route binding
    }

    /**
     * Scope to fetch upcoming banquet events.
     */
    public function scopeUpcoming($query)
    {
        return $query->select(
            'banquet_orders.id',
            'banquet_orders.order_id',
            'banquet_orders.customer_id',
            'banquet_orders.status',
            DB::raw('MIN(banquet_order_days.event_date) as earliest_event_date'),
            DB::raw('MAX(banquet_order_days.event_date) as last_event_date')

        )
            ->join('banquet_order_days', 'banquet_orders.id', '=', 'banquet_order_days.banquet_order_id')
            ->whereNotIn('banquet_orders.status', ['Completed', 'Cancelled'])
            ->groupBy('banquet_orders.id', 'banquet_orders.order_id', 'banquet_orders.customer_id', 'banquet_orders.status')
            ->having('earliest_event_date', '>=', now()->toDateString())
            ->orderBy('earliest_event_date', 'asc')
            ->with('customer');
    }
}
