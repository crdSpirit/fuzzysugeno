<?php

namespace App\Models;

use App\Services\ZoneResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use HasFactory;

    protected $table = 'stores';

    protected $fillable = [
        'store_code',
        'type',
        'store_name',
        'owner_name',
        'phone',
        'email',
        'address',
        'city',

        // lokasi (ID RajaOngkir / Komerce)
        'province_id',
        'province_name',
        'city_id',
        'city_name',
        'district_id',
        'district_name',
        'subdistrict_id',
        'subdistrict_name',

        // koordinat
        'latitude',
        'longitude',

        // zona
        'zone_id',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected static function booted(): void
    {
        static::saving(function (Store $store) {
            if ($store->type !== 'customer') {
                return;
            }

            if (! $store->isDirty(['latitude', 'longitude'])) {
                return;
            }

            if ($store->latitude === null || $store->longitude === null) {
                $store->zone_id = null;

                return;
            }

            $supplier = static::where('type', 'supplier')->first();

            if (! $supplier || $supplier->latitude === null || $supplier->longitude === null) {
                return;
            }

            // Jangan timpa zona yang sengaja diubah supplier, kecuali koordinat
            // memang berubah: ubah koordinat berarti zona dihitung ulang.
            $code = app(ZoneResolver::class)->resolve(
                (float) $store->latitude,
                (float) $store->longitude,
                (float) $supplier->latitude,
                (float) $supplier->longitude
            );

            $zone = Zone::where('code', $code)->first();
            $store->zone_id = $zone?->id;
        });
    }

    // =====================
    // RELATIONS
    // =====================
    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function isSupplier()
    {
        return $this->type === 'supplier';
    }

    public function isCustomer()
    {
        return $this->type === 'customer';
    }
}
