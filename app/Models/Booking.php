<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_code',
        'idempotency_key',
        'user_id',
        'hotel_id',
        'hotel_name',
        'hotel_foto',
        'room_type',
        'price_per_night',
        'room_price',
        'checkin_date',
        'checkin_time',
        'checkout_date',
        'checkout_time',
        'nights',
        'guests',
        'guest_name',
        'guest_email',
        'guest_phone',
        'no_ktp',
        'special_requests',
        'subtotal',
        'tax',
        'total_price',
        'payment_method',
        'payment_status',
    ];

    protected $casts = [
        'checkin_date' => 'date',
        'checkout_date' => 'date',
        'price_per_night' => 'integer',
        'nights' => 'integer',
        'guests' => 'integer',
        'subtotal' => 'integer',
        'tax' => 'integer',
        'total_price' => 'integer',
        'no_ktp' => 'encrypted',
    ];

    public function getRoomPriceAttribute(): ?int
    {
        return isset($this->attributes['price_per_night']) ? (int) $this->attributes['price_per_night'] : null;
    }

    public function setRoomPriceAttribute($value): void
    {
        $this->attributes['price_per_night'] = (int) $value;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'row_id')->where('table_name', 'bookings');
    }
}
