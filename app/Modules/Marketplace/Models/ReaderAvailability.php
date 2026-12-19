<?php

namespace App\Modules\Marketplace\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ReaderAvailability extends Model
{
    use HasUuids;

    protected $table = 'reader_availability';

    protected $fillable = ['reader_id', 'day_of_week', 'start_time', 'end_time', 'timezone'];
}
