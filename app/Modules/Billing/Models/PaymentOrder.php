<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PaymentOrder extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'order_type', 'reference_id', 'idempotency_key',
        'provider', 'provider_tx_id', 'amount', 'currency', 'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }
}
