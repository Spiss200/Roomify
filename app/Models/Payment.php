<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model
{
    protected $fillable = ['booking_id','method','amount','status','reference','paid_at'];
    protected $casts = ['paid_at' => 'datetime', 'amount' => 'integer'];
    public function booking() { return $this->belongsTo(Booking::class); }
}
