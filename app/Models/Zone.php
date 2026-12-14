<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    protected $table = 'zones';

    protected $fillable = ['code', 'name'];

    public function stores()
    {
        return $this->hasMany(Store::class);
    }

    public function trips()
    {
        return $this->hasMany(DeliveryTrip::class);
    }
}
