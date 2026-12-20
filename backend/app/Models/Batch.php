<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    public $timestamps = false; // Batches use started_at and completed_at, not created_at/updated_at. Or we can use them but schema didn't have created_at explicitly except what Laravel expects. Wait, schema actually didn't have timestamps() for batches in database-schema.md, but maybe I added it. I'll just use what's there.

    protected $fillable = [
        'recipe_id',
        'batch_group_id',
        'recipe_name',
        'lot',
        'status',
        'input_materials',
        'emballage_used',
        'output_quantity',
        'output_unit',
        'quality_score',
        'operator_id',
        'operator_name',
        'started_at',
        'completed_at'
    ];

    public function toArray()
    {
        $data = parent::toArray();
        if (!\App\Support\Money::visible() && is_array($data['input_materials'] ?? null)) {
            $data['input_materials'] = array_map(
                fn ($m) => is_array($m) ? \Illuminate\Support\Arr::except($m, ['unit_price', 'unitPrice']) : $m,
                $data['input_materials']
            );
        }

        return $data;
    }

    protected $casts = [
        'input_materials' => 'array',
        'emballage_used' => 'array',
        'started_at' => 'date',
        'completed_at' => 'date',
    ];

    public function recipe()
    {
        return $this->belongsTo(Recipe::class);
    }

    public function batchGroup()
    {
        return $this->belongsTo(BatchGroup::class);
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function notes()
    {
        return $this->hasMany(BatchNote::class);
    }

    /** Quality record: production (pH, temperature, water), later output and tasting */
    public function quality()
    {
        return $this->hasOne(BatchQuality::class);
    }

    public function qualityControl()
    {
        return $this->hasOne(QualityControl::class);
    }
}
