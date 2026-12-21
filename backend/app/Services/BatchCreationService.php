<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\InventoryItem;

/**
 * Saves one batch: lot number, stock deduction (never below 0) and the batch itself.
 * Call it inside a DB transaction so a refused batch leaves nothing behind.
 */
class BatchCreationService
{
    /** A user without the money permission cannot send prices: fill them from the inventory. */
    public static function priceFromCatalog(?array $materials): ?array
    {
        if (\App\Support\Money::visible() || !is_array($materials)) {
            return $materials;
        }

        return array_map(function ($m) {
            $id = $m['material_id'] ?? $m['materialId'] ?? null;
            $m['unit_price'] = $id ? (float) (InventoryItem::find($id)?->cost_per_kg ?? 0) : 0;

            return $m;
        }, $materials);
    }

    /** @param array $data validated batch fields (recipe_id, recipe_name, input_materials, started_at, ...) */
    public function create(array $data): Batch
    {
        $data['status'] = $data['status'] ?? 'completed';
        $data['started_at'] = $data['started_at'] ?? now()->toDateTimeString();

        // Auto-generate unique lot: {3-LETTERS}-{DDMMYYYY}-{NNN}
        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $data['recipe_name']), 0, 3));
        $date   = \Carbon\Carbon::parse($data['started_at'])->format('dmY'); // lot carries the production date
        $base   = "{$prefix}-{$date}";
        $count  = Batch::where('lot', 'like', "{$base}-%")->count();
        $data['lot'] = "{$base}-" . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

        // Stock never goes below 0: refused (422) if one ingredient is short
        app(BatchStockService::class)->deduct($data['input_materials'] ?? []);

        return Batch::create($data);
    }
}
