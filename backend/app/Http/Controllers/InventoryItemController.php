<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryItemController extends Controller
{
    public function index(Request $request)
    {
        $query = InventoryItem::with('supplier');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->latest()->get());
    }

    public function allHistory()
    {
        $records = InventoryHistory::with(['item:id,name,type', 'user:id,name'])
            ->whereHas('item', fn($q) => $q->whereIn('type', ['raw', 'packaging', 'Box', 'Case', 'Vacbag', 'Label', 'Ticket', 'Wrap', 'Wax']))
            ->orderByDesc('changed_at')
            ->get()
            ->map(fn($h) => [
                'id'         => $h->id,
                'item_id'    => $h->item_id,
                'item_name'  => $h->item?->name,
                'field'      => $h->field,
                'old_value'  => $h->old_value,
                'new_value'  => $h->new_value,
                'changed_by' => $h->user?->name ?? 'System',
                'changed_at' => $h->changed_at,
            ]);

        return response()->json($records);
    }

    /**
     * Packaging the finishing logs used AFTER a date, per inventory item, as [{date, qty}]. Finishing logs
     * take packaging straight from stock with no history line, so the "Stock at date" filter adds back
     * the part the history rewind does not cover (batches already have their own history lines).
     */
    public function packagingUsageSince(Request $request)
    {
        $data = $request->validate(['date' => 'required|date']);

        $logs = \App\Models\FinishingLog::with('product.materials')
            ->whereDate('date', '>', $data['date'])
            ->get()
            // trace-only logs made by lots:backfill-codes never touched stock
            ->reject(fn ($l) => str_starts_with((string) $l->notes, \App\Console\Commands\BackfillLotCodes::MARKER));

        $used = [];
        foreach ($logs as $log) {
            foreach ($log->product?->materials ?? [] as $mat) {
                $qty = round((float) $mat->qty_per_piece * (int) $log->pieces_produced, 3);
                if ($qty <= 0) continue;
                $used[(int) $mat->inventory_item_id][] = [
                    'date' => \Illuminate\Support\Carbon::parse($log->date)->toDateString(),
                    'qty'  => $qty,
                ];
            }
        }

        return response()->json((object) $used);
    }

    public function store(Request $request)
    {
        if (!\App\Support\Money::visible()) {
            $request->merge(['price' => 0]);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:raw,packaging,Box,Case,Vacbag,Label,Ticket,Wrap,Wax',
            'quantity' => 'required|numeric|min:0',
            'unit' => 'required|string|max:50',
            'price' => 'required|numeric|min:0',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'min_stock' => 'required|numeric|min:0',
            'lead_time_days' => 'nullable|integer|min:0',
            'lot' => 'nullable|string|max:50',
            'best_before' => 'nullable|date',
            'category' => 'nullable|in:dairy_fat,salt_emulsifier,texture_filler,additive',
            'fat_pct' => 'nullable|numeric|min:0|max:100',
            'protein_pct' => 'nullable|numeric|min:0|max:100',
            'code' => 'nullable|string|max:100',
            'created_at' => 'nullable|date',
        ]);

        // Best-before and category only apply to raw materials; fat / protein only to dairy & fats
        if (($validated['type'] ?? null) !== 'raw') {
            $validated['best_before'] = null;
            $validated['category'] = null;
        }
        if (($validated['category'] ?? null) !== 'dairy_fat') {
            $validated['fat_pct'] = null;
            $validated['protein_pct'] = null;
        }

        // created_at is not in $fillable, so set it manually after instantiation
        $createdAt = $validated['created_at'] ?? null;
        unset($validated['created_at']);

        $item = new InventoryItem($validated);
        if ($createdAt) {
            $item->created_at = $createdAt;
        }
        $item->save();

        return response()->json($item->load('supplier'), 201);
    }

    public function show(InventoryItem $inventory)
    {
        return response()->json($inventory->load(['supplier', 'history.user']));
    }

    public function update(Request $request, InventoryItem $inventory)
    {
        if (!\App\Support\Money::visible()) {
            $request->request->remove('price');
        }
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:raw,packaging,Box,Case,Vacbag,Label,Ticket,Wrap,Wax',
            'quantity' => 'sometimes|numeric|min:0',
            'unit' => 'sometimes|string|max:50',
            'price' => 'sometimes|numeric|min:0',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'min_stock' => 'sometimes|numeric|min:0',
            'lead_time_days' => 'nullable|integer|min:0',
            'lot' => 'nullable|string|max:50',
            'best_before' => 'nullable|date',
            'category' => 'nullable|in:dairy_fat,salt_emulsifier,texture_filler,additive',
            'fat_pct' => 'nullable|numeric|min:0|max:100',
            'protein_pct' => 'nullable|numeric|min:0|max:100',
            'code' => 'nullable|string|max:100',
            'created_at' => 'nullable|date',
        ]);

        // Best-before and category only apply to raw materials; fat / protein only to dairy & fats
        $effType = $validated['type'] ?? $inventory->type;
        if ($effType !== 'raw') {
            if (array_key_exists('best_before', $validated)) {
                $validated['best_before'] = null;
            }
            $validated['category'] = null;
        }
        $effCategory = array_key_exists('category', $validated) ? $validated['category'] : $inventory->category;
        if ($effCategory !== 'dairy_fat') {
            $validated['fat_pct'] = null;
            $validated['protein_pct'] = null;
        }

        // Record history
        foreach ($validated as $key => $value) {
            if ($key === 'created_at') continue; // Don't track created_at changes in history for now
            if (!isset($inventory->$key) && $value === null) continue;
            if ($inventory->$key != $value) {
                InventoryHistory::create([
                    'item_id' => $inventory->id,
                    'field' => $key,
                    'old_value' => (string) $inventory->$key,
                    'new_value' => (string) $value,
                    'changed_by' => auth()->id(),
                ]);
            }
        }

        $inventory->update($validated);
        return response()->json($inventory->refresh()->load(['supplier', 'history.user']));
    }

    /** One truck, several lots: save each lot's share of the transport fee (overwrites a previous split). */
    public function transport(Request $request)
    {
        $data = $request->validate([
            'transporter' => 'nullable|string|max:255',
            'date' => 'nullable|date',
            'lines' => 'required|array|min:1',
            'lines.*.item_id' => 'required|integer|exists:inventory_items,id',
            'lines.*.share' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['lines'] as $line) {
                $item = InventoryItem::findOrFail($line['item_id']);
                $kg = (float) $item->quantity;
                $item->update([
                    'transport_share' => $line['share'],
                    'transport_per_kg' => $kg > 0 ? round($line['share'] / $kg, 4) : 0,
                    'transporter' => $data['transporter'] ?? null,
                    'transport_date' => $data['date'] ?? now()->toDateString(),
                ]);
            }
        });

        return response()->json(['saved' => count($data['lines'])]);
    }

    public function destroy(InventoryItem $inventory)
    {
        $usedInRecipes = \DB::table('recipe_ingredients')
            ->where('material_id', $inventory->id)
            ->join('recipes', 'recipes.id', '=', 'recipe_ingredients.recipe_id')
            ->pluck('recipes.name')
            ->unique()
            ->values();

        if ($usedInRecipes->isNotEmpty()) {
            return response()->json([
                'message' => "Cannot delete \"{$inventory->name}\" — it is used in " . $usedInRecipes->count() . " recipe(s): " . $usedInRecipes->implode(', ') . '.',
            ], 409);
        }

        $inventory->delete();
        return response()->json(null, 204);
    }
}
