<?php

namespace App\Models;

use App\Concerns\HasUlids;
use App\Enums\InvoiceStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'platform_id',
        'invoice_number',
        'customer_name',
        'customer_phone',
        'customer_email',
        'amount',
        'status',
        'expired_in',
        'expires_at',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expires_at' => 'datetime',
        'status' => InvoiceStatus::class,
    ];

    public function platforms(): BelongsTo
    {
        return $this->belongsTo(Platform::class, 'platform_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isPending(): bool
    {
        return $this->status === InvoiceStatus::PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === InvoiceStatus::PAID;
    }

    public function markAsPaid(): self
    {
        $this->update(['status' => InvoiceStatus::PAID]);
        return $this;
    }

    public function markAsExpired(): self
    {
        $this->update(['status' => InvoiceStatus::EXPIRED]);
        return $this;
    }

    public function markAsCancelled(): self
    {
        $this->update(['status' => InvoiceStatus::CANCELLED]);
        return $this;
    }

    protected static function booted()
    {
        static::creating(function ($invoice) {
            if (empty($invoice->expires_at) && !empty($invoice->expired_in)) {
                $invoice->expires_at = Carbon::now()->addMinutes($invoice->expired_in);
            }
        });
    }

    public function setInvoiceNumberAttribute($value): void
    {
        if ($value && !str_contains($value, '-') && $this->platform) {
            $this->attributes['invoice_number'] = $this->platform->prefix . '-' . $value;
        } else {
            $this->attributes['invoice_number'] = $value;
        }
    }
}
