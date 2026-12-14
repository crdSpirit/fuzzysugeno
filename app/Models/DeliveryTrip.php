<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryTrip extends Model
{
    protected $table = 'delivery_trips';

    protected $fillable = [
        'trip_date',
        'zone_id',
        'vehicle_no',
        'total_load',
        'status',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'total_load' => 'float',
        'vehicle_no' => 'integer',
    ];

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class);
    }
}
