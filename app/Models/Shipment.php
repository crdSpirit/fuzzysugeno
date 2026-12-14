<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    use HasFactory;

    protected $table = 'shipments';

    protected $fillable = [
        'order_id',
        'distance_km',
        'fuzzy_score',
        'priority_label',
        'fuzzy_detail',
        'calculated_at',
        'shipping_cost',
        'shipped_at',
        'delivered_at',
        'delivery_trip_id',
        'stop_sequence',
    ];

    protected $casts = [
        'fuzzy_detail' => 'array',
        'calculated_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'distance_km' => 'float',
        'fuzzy_score' => 'float',
        'shipping_cost' => 'float',
        'stop_sequence' => 'integer',
    ];

    // =====================
    // RELATIONS
    // =====================
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function trip()
    {
        return $this->belongsTo(DeliveryTrip::class, 'delivery_trip_id');
    }
}
