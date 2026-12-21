<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use \App\Models\Concerns\HidesMoney;

    /** Hidden from users without the money permission */
    protected array $moneyFields = ['price', 'transport_per_kg', 'transport_share', 'transporter', 'transport_date', 'cost_per_kg'];

    protected $appends = ['cost_per_kg'];

    protected $casts = [
        'quantity' => 'float',
        'price' => 'float',
        'transport_per_kg' => 'float',
        'transport_share' => 'float',
        'transport_date' => 'date:Y-m-d',
        'min_stock' => 'float',
        'fat_pct' => 'float',
        'protein_pct' => 'float',
        'best_before' => 'date:Y-m-d',
    ];

    protected $fillable = [
        'name',
        'type',
        'category',
        'fat_pct',
        'protein_pct',
        'quantity',
        'unit',
        'price',
        'transport_per_kg',
        'transport_share',
        'transporter',
        'transport_date',
        'supplier_id',
        'lot',
        'best_before',
        'code',
        'min_stock',
        'lead_time_days',
        'status',
    ];

    public static function booted()
    {
        static::saving(function ($item) {
            // Auto-calculate status based on quantity and min_stock
            if ($item->quantity <= 0) {
                $item->status = 'out';
            } elseif ($item->min_stock > 0 && $item->quantity <= $item->min_stock) {
                $item->status = 'low';
            } else {
                $item->status = 'ok';
            }
        });
    }

    /** Real cost per unit: purchase price + transport share per kg */
    public function getCostPerKgAttribute(): float
    {
        return round((float) $this->price + (float) $this->transport_per_kg, 4);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function history()
    {
        return $this->hasMany(InventoryHistory::class, 'item_id');
    }
}
