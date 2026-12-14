<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $fillable = [
        'order_code',
        'store_id',
        'order_date',
        'status',
        'total_weight',
        'total_volume',
        'total_load',
        'submitted_at',
    ];

    protected $casts = [
        'order_date' => 'date',
        'submitted_at' => 'datetime',
        'total_weight' => 'float',
        'total_volume' => 'float',
        'total_load' => 'float',
    ];

    // =====================
    // RELATIONS
    // =====================
    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shipment()
    {
        return $this->hasOne(Shipment::class);
    }

    // =====================
    // HELPERS
    // =====================

    /**
     * Hitung ulang berat, volume, dan beban order dari item.
     */
    public function recalculateTotals(): void
    {
        $weight = (float) $this->items()->sum('total_weight');
        $volume = (float) $this->items()->sum('total_volume');
        $density = (float) config('fuzzy.density_kg_per_m3');

        $this->update([
            'total_weight' => round($weight, 2),
            'total_volume' => round($volume, 6),
            'total_load' => round(max($weight, $volume * $density), 2),
        ]);
    }

    /**
     * Waktu tunggu dalam jam sejak order disubmit.
     */
    public function waitingHours(): float
    {
        if ($this->submitted_at === null) {
            return 0.0;
        }

        return max(0.0, $this->submitted_at->diffInMinutes(now()) / 60);
    }

    public function priorityLabel(): ?string
    {
        return $this->shipment?->priority_label;
    }

    public function priorityScore(): ?float
    {
        return $this->shipment?->fuzzy_score !== null
            ? (float) $this->shipment->fuzzy_score
            : null;
    }

    public function isUrgent(): bool
    {
        return $this->priorityLabel() === 'Mendesak';
    }

    /**
     * Status yang boleh diproses supplier (belum dikirim).
     */
    public function isAwaitingPriority(): bool
    {
        return in_array($this->status, ['submitted', 'processed'], true);
    }
}
