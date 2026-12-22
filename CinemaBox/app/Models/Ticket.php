<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'screening_id',
        'booking_reference',
        'first_name',
        'last_name',
        'country_code',
        'mobile_number',
        'seat_number',
        'ticket_price',
        'status',
        'cancelled_at'
    ];

    public function screening()
    {
        return $this->belongsTo(Screening::class);
    }
}
