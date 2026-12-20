<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\InventoryHistory;
use App\Models\InventoryItem;
use Illuminate\Validation\ValidationException;

/**
 * Every stock movement of a batch goes through here, so stock never goes below 0 and always comes back
 * the same way it left (ingredients and packaging).
 */
class BatchStockService
{
    public const LEGACY_AUTHOR = 'Legacy Import';
    private const EPS = 0.0005;

    /** kg per material id, adding up lines that use the same material */
    public static function totals(?array $materials): array
    {
        $totals = [];
        foreach ($materials ?? [] as $m) {
            $id = $m['material_id'] ?? $m['materialId'] ?? $m['id'] ?? null;
            if ($id) {
                $totals[$id] = ($totals[$id] ?? 0) + (float) ($m['quantity'] ?? 0);
            }
        }

        return $totals;
    }

    /** Batches imported from the old system never took stock when imported, so they never give any back. */
    public function tracksStock(Batch $batch): bool
    {
        return $batch->operator_name !== self::LEGACY_AUTHOR && !optional($batch->batchGroup)->legacy_id;
    }

    /** Take the ingredients of a new batch from stock. Refuses (422) rather than going below 0. */
    public function deduct(array $materials): void
    {
        $this->move($this->deltas($materials, []));
    }

    /** Give back everything the batch took: ingredients and packaging. */
    public function restore(Batch $batch): void
    {
        if (!$this->tracksStock($batch)) {
            return;
        }
        $this->move($this->deltas([], $batch->input_materials ?? []));

        foreach ($batch->emballage_used ?? [] as $line) {
            $this->change((int) $line['item_id'], (float) $line['qty'], true);
        }
        $batch->forceFill(['emballage_used' => null])->saveQuietly();
    }

    /** The ingredient list of a batch changed: stock follows the difference (never below 0). */
    public function adjust(Batch $batch, array $newMaterials): void
    {
        if (!$this->tracksStock($batch)) {
            return;
        }
        $this->move($this->deltas($newMaterials, $batch->input_materials ?? []));
    }

    /** The batch made more or less: the packaging it took changes in the same proportion. */
    public function rescaleEmballage(Batch $batch, float $oldOutput, float $newOutput): void
    {
        if (!$this->tracksStock($batch) || empty($batch->emballage_used) || $oldOutput <= 0 || $newOutput < 0) {
            return;
        }
        $factor = $newOutput / $oldOutput;
        $lines = [];
        foreach ($batch->emballage_used as $line) {
            $qty = round((float) $line['qty'] * $factor, 3);
            $this->change((int) $line['item_id'], (float) $line['qty'] - $qty, true); // positive gives back
            $lines[] = ['item_id' => $line['item_id'], 'qty' => $qty];
        }
        $batch->forceFill(['emballage_used' => $lines])->saveQuietly();
    }

    /** new - old per material; positive = take from stock, negative = give back */
    private function deltas(array $new, array $old): array
    {
        $delta = [];
        foreach (self::totals($new) as $id => $qty) {
            $delta[$id] = ($delta[$id] ?? 0) + $qty;
        }
        foreach (self::totals($old) as $id => $qty) {
            $delta[$id] = ($delta[$id] ?? 0) - $qty;
        }

        return array_filter($delta, fn ($d) => abs($d) > self::EPS);
    }

    private function move(array $deltas): void
    {
        // check everything first so a refused batch changes nothing
        foreach ($deltas as $id => $d) {
            $item = InventoryItem::find($id);
            if ($item && $d > 0 && $d > (float) $item->quantity + self::EPS) {
                throw ValidationException::withMessages([
                    'input_materials' => "Not enough {$item->name} in stock: {$item->quantity} {$item->unit} available, {$d} {$item->unit} needed.",
                ]);
            }
        }
        foreach ($deltas as $id => $d) {
            $this->change((int) $id, -$d, false);
        }
    }

    /**
     * Add $by to an item's stock (negative takes). Saved through the model so the status and the low-stock
     * alerts stay right. $withHistory writes the stock history line (used for packaging).
     */
    public function change(int $itemId, float $by, bool $withHistory): void
    {
        $item = InventoryItem::find($itemId);
        if (!$item || abs($by) < self::EPS) {
            return;
        }
        $old = (float) $item->quantity;
        $new = max(0, round($old + $by, 3));
        $item->update(['quantity' => $new]);

        if ($withHistory) {
            InventoryHistory::create([
                'item_id' => $item->id, 'field' => 'quantity',
                'old_value' => (string) $old, 'new_value' => (string) $new, 'changed_by' => auth()->id(),
            ]);
        }
    }
}
