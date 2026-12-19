<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PayoutRequest extends Model
{
    use HasUuids;

    protected $fillable = ['reader_id', 'amount', 'bank_info_enc', 'status'];

    protected function casts(): array
    {
        return ['bank_info_enc' => 'encrypted'];
    }
}
