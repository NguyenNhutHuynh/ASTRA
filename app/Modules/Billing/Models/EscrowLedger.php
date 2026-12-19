<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class EscrowLedger extends Model
{
    use HasUuids;

    protected $table = 'escrow_ledger';

    protected $fillable = [
        'booking_id', 'payment_order_id', 'gross_amount', 'commission_rate',
        'platform_fee', 'reader_net_amount', 'status', 'released_at',
    ];

    protected function casts(): array
    {
        return [
            'commission_rate' => 'float',
            'released_at' => 'datetime',
        ];
    }
}
