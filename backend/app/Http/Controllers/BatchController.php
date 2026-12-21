<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Services\BatchCreationService;
use App\Services\BatchStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BatchController extends Controller
{
    public function index()
    {
        return response()->json(Batch::with(['notes', 'qualityControl'])->latest('id')->get());
    }

    public function store(Request $request)
    {
        $this->priceMaterialsFromCatalog($request);
        $validated = $request->validate([
            'recipe_id' => 'required|exists:recipes,id',
            'recipe_name' => 'required|string|max:255',
            'lot' => 'nullable|string|max:100',
            'status' => 'nullable|string|in:completed,failed',
            'batch_group_id' => 'nullable|exists:batch_groups,id',
            'input_materials' => 'nullable|array',
            'output_quantity' => 'nullable|numeric|min:0',
            'output_unit' => 'nullable|string|max:50',
            'quality_score' => 'nullable|numeric|min:0|max:100',
            'operator_id' => 'nullable|exists:users,id',
            'operator_name' => 'nullable|string|max:255',
            'started_at' => 'nullable|date',
            'completed_at' => 'nullable|date',
        ]);

        // Lot number, stock deduction (never below 0) and the batch are saved together
        $batch = DB::transaction(fn () => app(BatchCreationService::class)->create($validated));

        return response()->json($batch, 201);
    }

    /** A user without the money permission cannot send prices: fill them from the inventory. */
    private function priceMaterialsFromCatalog(Request $request): void
    {
        if (is_array($request->input('input_materials'))) {
            $request->merge(['input_materials' => BatchCreationService::priceFromCatalog($request->input('input_materials'))]);
        }
    }

    public function show(Batch $batch)
    {
        return response()->json($batch->load(['notes', 'qualityControl']));
    }

    public function update(Request $request, Batch $batch)
    {
        $this->priceMaterialsFromCatalog($request);
        $validated = $request->validate([
            'status' => 'sometimes|string|in:completed,failed',
            'lot' => 'nullable|string|max:100',
            'input_materials' => 'nullable|array',
            'output_quantity' => 'nullable|numeric|min:0',
            'output_unit' => 'nullable|string|max:50',
            'quality_score' => 'nullable|numeric|min:0|max:100',
            'operator_id' => 'nullable|exists:users,id',
            'operator_name' => 'nullable|string|max:255',
            'started_at' => 'nullable|date',
            'completed_at' => 'nullable|date',
        ]);

        // Editing a batch: stock follows the difference (never below 0) and the packaging follows the output
        DB::transaction(function () use ($batch, $validated) {
            $stock = app(BatchStockService::class);
            if (array_key_exists('input_materials', $validated)) {
                $stock->adjust($batch, $validated['input_materials'] ?? []);
            }
            if (array_key_exists('output_quantity', $validated) && $validated['output_quantity'] !== null) {
                $stock->rescaleEmballage($batch, (float) $batch->output_quantity, (float) $validated['output_quantity']);
            }
            $batch->update($validated);
        });

        return response()->json($batch->fresh());
    }

    public function storeNote(Request $request, Batch $batch)
    {
        $validated = $request->validate([
            'text'   => 'required|string',
            'author' => 'nullable|string|max:255',
        ]);

        $note = $batch->notes()->create([
            'text'      => $validated['text'],
            'author'    => $validated['author'] ?? (auth()->user()?->name ?? 'Unknown'),
            'author_id' => auth()->id(),
        ]);

        return response()->json($note, 201);
    }

    public function destroy(Batch $batch)
    {
        // Everything the batch took (ingredients and packaging) goes back to stock, then the batch is removed
        DB::transaction(function () use ($batch) {
            app(BatchStockService::class)->restore($batch);
            $batch->delete();
        });

        return response()->json(null, 204);
    }
}
