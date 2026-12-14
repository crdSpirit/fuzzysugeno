<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sparepart extends Model
{
    use HasFactory;

    protected $table = 'spareparts';

    protected $fillable = [
        'name',
        'brand',
        'size',
        'type',
        'weight',
        'width_mm',
        'aspect_ratio',
        'rim_inch',
        'outer_diameter_mm',
        'volume_m3',
        'stock',
        'price',
    ];

    protected $casts = [
        'weight' => 'float',
        'width_mm' => 'float',
        'aspect_ratio' => 'float',
        'rim_inch' => 'float',
        'outer_diameter_mm' => 'float',
        'volume_m3' => 'float',
        'price' => 'float',
    ];

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Berat volumetrik satu unit (kg-ekuivalen).
     */
    public function volumetricWeight(): float
    {
        return (float) $this->volume_m3 * (float) config('fuzzy.density_kg_per_m3');
    }
}
