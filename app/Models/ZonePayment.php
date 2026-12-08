<?php

namespace App\Models;

use App\Services\AccountingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ZonePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'zone_id',
        'amount',
        'payment_date',
        'payment_method',
        'receipt_number',
        'cheque_number',
        'cheque_bank',
        'bank_name',
        'cash_bank_account_id',
        'cheque_date',
        'cheque_type',
        'received_by',
        'entry_by',
        'remarks',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'cheque_date' => 'date',
    ];

    public const METHODS = [
        'cash' => 'Cash',
        'cheque' => 'Cheque',
        'bank_transfer' => 'Bank Transfer',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'rocket' => 'Rocket',
    ];

    protected static function booted(): void
    {
        static::creating(function (ZonePayment $payment): void {
            $payment->payment_method = str_replace(' ', '_', strtolower($payment->payment_method ?: 'cash'));
            $payment->payment_date ??= now();

            validator($payment->getAttributes(), [
                'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99', 'decimal:0,2'],
                'payment_method' => ['required', Rule::in(array_keys(self::METHODS))],
                'payment_date' => ['required', 'date'],
                'cheque_number' => ['required_if:payment_method,cheque', 'nullable', 'string', 'max:255'],
                'cash_bank_account_id' => ['nullable', 'integer', 'min:1'],
            ])->validate();

            if ($payment->payment_method !== 'cheque') {
                $payment->fill(['cheque_number' => null, 'cheque_bank' => null, 'cheque_date' => null, 'cheque_type' => null]);
            }
        });

        static::created(function (ZonePayment $payment): void {
            $zone = $payment->zone()->lockForUpdate()->firstOrFail();
            $zone->increment('balance', (float) $payment->amount);
            $voucher = app(AccountingService::class)->syncZonePaymentCollection($payment);
            if ($voucher) {
                $payment->cash_bank_account_id = $voucher->to_account_id;
            }

            if ($payment->payment_method === 'cheque') {
                ChequeRecord::create([
                    'zone_payment_id' => $payment->id,
                    'customer_name' => $zone->name,
                    'bank_name' => $payment->bank_name ?? $payment->cheque_bank ?? 'N/A',
                    'cheque_no' => $payment->cheque_number,
                    'cheque_date' => $payment->cheque_date ?? now()->toDateString(),
                    'received_date' => $payment->payment_date->toDateString(),
                    'amount' => $payment->amount,
                    'status' => 'received',
                    'remarks' => $payment->remarks,
                    'cash_bank_account_id' => $voucher?->to_account_id,
                    'pop_id' => $voucher?->pop_id,
                ]);
            }
        });

        static::updating(function (ZonePayment $payment): void {
            if ($payment->isDirty(['zone_id', 'amount', 'payment_method', 'payment_date', 'cash_bank_account_id', 'cheque_number', 'cheque_date', 'cheque_bank', 'bank_name', 'cheque_type'])) {
                throw ValidationException::withMessages(['amount' => 'Posted settlement details cannot be edited.']);
            }
        });
    }

    public function save(array $options = []): bool
    {
        return $this->getConnection()->transaction(fn (): bool => parent::save($options));
    }

    public function delete(): ?bool
    {
        return DB::transaction(function (): ?bool {
            $payment = static::query()->lockForUpdate()->find($this->id);
            if (! $payment) {
                return null;
            }

            $payment->zone()->lockForUpdate()->firstOrFail()->decrement('balance', (float) $payment->amount);
            app(AccountingService::class)->reverseZonePaymentCollection($payment);

            return parent::delete();
        });
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(CashBankAccount::class, 'cash_bank_account_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /** @param array{from_date?: string|null, to_date?: string|null, zone_id?: int|string|null, payment_method?: string|null, received_by?: string|null, entry_by?: string|null, search?: string|null} $filters */
    public function scopeForReport(Builder $query, array $filters): Builder
    {
        foreach (['zone_id', 'received_by', 'entry_by'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
            }
        }

        if (filled($filters['payment_method'] ?? null)) {
            $query->whereRaw("LOWER(REPLACE(TRIM(payment_method), ' ', '_')) = ?", [$filters['payment_method']]);
        }

        if (filled($filters['from_date'] ?? null)) {
            $query->whereDate('payment_date', '>=', $filters['from_date']);
        }

        if (filled($filters['to_date'] ?? null)) {
            $query->whereDate('payment_date', '<=', $filters['to_date']);
        }

        if (filled($filters['search'] ?? null)) {
            $terms = str_getcsv(preg_replace('/\s+/', ' ', $filters['search']), separator: ' ', escape: '\\');

            foreach (array_filter($terms, fn (?string $term): bool => filled($term)) as $term) {
                $pattern = '%'.$term.'%';
                $query->where(fn (Builder $payment): Builder => $payment->whereLike('receipt_number', $pattern)
                    ->orWhereLike('received_by', $pattern)
                    ->orWhereLike('remarks', $pattern)
                    ->orWhereHas('zone', fn (Builder $zone): Builder => $zone->whereLike('name', $pattern)));
            }
        }

        return $query;
    }
}
