<?php

namespace App\Http\Controllers;

use App\Models\BatchGroup;
use App\Models\InventoryItem;
use Illuminate\Http\Request;

class BatchGroupController extends Controller
{
    public function index()
    {
        return response()->json(
            BatchGroup::with(['batches.notes', 'batches.qualityControl'])
                ->withSum('finishingSources as used_kg', 'kg_used')
                ->orderBy('created_at', 'desc')->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipe_id'         => 'nullable|integer|required_with:batches',
            'recipe_name'       => 'required|string|max:255',
            'batch_count'       => 'required|integer|min:1',
            'target_weight'     => 'nullable|numeric|min:0',
            'piece_weight_value'=> 'nullable|numeric|min:0',
            'created_by'        => 'nullable|string|max:255',
            'date'              => 'nullable|date',
            'leftover_kg'       => 'nullable|numeric|min:0',
            // Optional: the batches of the group, saved together with it (all or nothing)
            'batches'                     => 'nullable|array|min:1',
            'batches.*.input_materials'   => 'nullable|array',
            'batches.*.output_quantity'   => 'nullable|numeric|min:0',
            'batches.*.output_unit'       => 'nullable|string|max:50',
            'batches.*.started_at'        => 'nullable|date',
            'batches.*.note'              => 'nullable|string|max:2000',
        ]);

        $batches = $validated['batches'] ?? null;
        $leftover = (float) ($validated['leftover_kg'] ?? 0);

        // The group, its batches, the stock taken and the notes are saved in ONE step: if anything is refused
        // (for example an ingredient is short) nothing at all is saved and no stock is taken.
        $group = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $batches, $leftover, $request) {
            $group = BatchGroup::create(collect($validated)->except(['date', 'leftover_kg', 'batches'])->all());
            if ($batches) {
                $group->update(['batch_count' => count($batches)]);
            }
            if ($leftover > 0) {
                // leftover scraped from the machines is recorded with the day's batches
                $this->recordLeftover($group, $leftover);
            }
            if (!empty($validated['date'])) {
                // The group takes the production date chosen in the form
                $group->created_at = $validated['date'];
                $group->save();
            }

            $user = $request->user();
            $creator = app(\App\Services\BatchCreationService::class);
            foreach ($batches ?? [] as $b) {
                $batch = $creator->create([
                    'recipe_id'       => $validated['recipe_id'] ?? null,
                    'recipe_name'     => $validated['recipe_name'],
                    'batch_group_id'  => $group->id,
                    'status'          => 'completed',
                    'input_materials' => \App\Services\BatchCreationService::priceFromCatalog($b['input_materials'] ?? []),
                    'output_quantity' => $b['output_quantity'] ?? $validated['target_weight'] ?? 0,
                    'output_unit'     => $b['output_unit'] ?? 'kg',
                    'operator_id'     => $user?->id,
                    'operator_name'   => $user?->name,
                    'started_at'      => $b['started_at'] ?? $validated['date'] ?? null,
                ]);
                if (!empty($b['note'])) {
                    $batch->notes()->create(['text' => $b['note'], 'author' => $user?->name ?? 'Unknown', 'author_id' => $user?->id]);
                }
            }

            return $group;
        });

        return response()->json($batches ? $group->load('batches') : $group, 201);
    }

    /** Record the leftover dough (kg) and mark the group done. Loss = expected - used - leftover (negative = gain). */
    public function close(Request $request, BatchGroup $batchGroup)
    {
        $validated = $request->validate(['leftover_kg' => 'nullable|numeric|min:0']);
        $leftover = (float) ($validated['leftover_kg'] ?? 0);

        if ($batchGroup->closed_at) {
            return response()->json(['message' => 'This batch group is already done.'], 422);
        }

        $batchGroup->update(['closed_at' => now()]);
        // leftover already recorded when the group was created is kept as is
        if ($leftover > 0 && (float) $batchGroup->leftover_qty <= 0) {
            $this->recordLeftover($batchGroup, $leftover);
        }

        return response()->json($batchGroup->loadSum('finishingSources as used_kg', 'kg_used'));
    }

    /** Save the leftover dough on the group and add it to inventory (min_stock 0 => never flagged "low"). */
    private function recordLeftover(BatchGroup $group, float $kg): void
    {
        $group->update(['leftover_qty' => $kg, 'leftover_unit' => 'kg']);
        InventoryItem::create([
            'name'        => 'LO-' . now()->format('d-m-Y') . "-{$group->recipe_name}",
            'type'        => 'leftover',
            'quantity'    => $kg,
            'unit'        => 'kg',
            'price'       => 0,
            'min_stock'   => 0,
            'supplier_id' => null,
        ]);
    }

    public function update(Request $request, BatchGroup $batchGroup)
    {
        $validated = $request->validate([
            'pieces_produced' => 'nullable|numeric|min:0',
            'leftover_qty'    => 'nullable|numeric|min:0',
            'leftover_unit'   => 'nullable|string|max:50',
        ]);

        $batchGroup->update($validated);

        // Auto-create leftover inventory entry
        if (!empty($validated['leftover_qty']) && $validated['leftover_qty'] > 0) {
            $date = now()->format('d-m-Y');
            InventoryItem::create([
                'name'        => "LO-{$date}-{$batchGroup->recipe_name}",
                'type'        => 'leftover',
                'quantity'    => $validated['leftover_qty'],
                'unit'        => $validated['leftover_unit'] ?? 'kg',
                'price'       => 0,
                'min_stock'   => 1,
                'supplier_id' => null,
            ]);
        }

        // Auto-create/update product inventory entry
        if (!empty($validated['pieces_produced']) && $validated['pieces_produced'] > 0) {
            $existing = InventoryItem::where('name', $batchGroup->recipe_name)
                ->where('type', 'product')->first();
            if ($existing) {
                $existing->increment('quantity', $validated['pieces_produced']);
            } else {
                InventoryItem::create([
                    'name'        => $batchGroup->recipe_name,
                    'type'        => 'product',
                    'quantity'    => $validated['pieces_produced'],
                    'unit'        => 'pcs',
                    'price'       => 0,
                    'min_stock'   => 0,
                    'supplier_id' => null,
                ]);
            }
        }

        return response()->json($batchGroup->load('batches'));
    }

    public function destroy(BatchGroup $batchGroup)
    {
        // Each batch gives its ingredients and packaging back to stock before it is removed
        // (a plain query delete skipped this, so deleting a group never restored anything)
        \Illuminate\Support\Facades\DB::transaction(function () use ($batchGroup) {
            $stock = app(\App\Services\BatchStockService::class);
            foreach ($batchGroup->batches()->with('batchGroup')->get() as $batch) {
                $stock->restore($batch);
                $batch->delete();
            }
            $batchGroup->delete();
        });
        return response()->json(null, 204);
    }
}
