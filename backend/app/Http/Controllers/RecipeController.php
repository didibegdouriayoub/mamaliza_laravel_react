<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\RecipeHistory;
use App\Models\RecipeIngredient;
use Illuminate\Http\Request;

class RecipeController extends Controller
{
    public function index()
    {
        return response()->json(Recipe::with(['ingredients', 'history.user'])->latest()->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                         => 'required|string|max:255',
            'description'                  => 'nullable|string',
            'steps'                        => 'nullable|array',
            'cheese_type'   => 'nullable|in:mozzarella,fondue',
            'target_temp'   => 'nullable|numeric|min:0|max:200',
            'ph_min'        => 'nullable|numeric|min:0|max:14',
            'ph_max'        => 'nullable|numeric|min:0|max:14|gte:ph_min',
            'default_water_kg' => 'nullable|numeric|min:0',
            'target_weight'                => 'nullable|numeric|min:0',
            'recipe_status'                => 'nullable|string|in:semi_final,final',
            'packages'                     => 'nullable|array',
            'version'                      => 'nullable|integer|min:1',
            'ingredients'                  => 'nullable|array',
            'ingredients.*.material_id'    => 'required|exists:inventory_items,id',
            'ingredients.*.quantity'       => 'required|numeric|min:0',
        ]);

        $validated['version'] = $validated['version'] ?? 1;

        $ingredients = $validated['ingredients'] ?? [];
        unset($validated['ingredients']);

        $recipe = Recipe::create($validated);

        foreach ($ingredients as $ing) {
            $material = \App\Models\InventoryItem::find($ing['material_id']);
            $recipe->ingredients()->create([
                'material_id'   => $ing['material_id'],
                'material_name' => $material->name,
                'quantity'      => $ing['quantity'],
                'unit'          => $material->unit,
                'unit_price'    => $material->cost_per_kg,
            ]);
        }

        return response()->json($recipe->load(['ingredients', 'history.user']), 201);
    }

    // Hide / show a recipe in the Recipes list. Not a recipe change: no new version, no history entry.
    public function setHidden(Request $request, Recipe $recipe)
    {
        $validated = $request->validate(['hidden' => 'required|boolean']);
        $recipe->forceFill(['hidden' => $validated['hidden']])->saveQuietly();

        return response()->json(['id' => $recipe->id, 'hidden' => $recipe->hidden]);
    }

    public function show(Recipe $recipe)
    {
        return response()->json($recipe->load(['ingredients', 'history']));
    }

    public function update(Request $request, Recipe $recipe)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'steps' => 'nullable|array',
            'cheese_type'   => 'nullable|in:mozzarella,fondue',
            'target_temp'   => 'nullable|numeric|min:0|max:200',
            'ph_min'        => 'nullable|numeric|min:0|max:14',
            'ph_max'        => 'nullable|numeric|min:0|max:14|gte:ph_min',
            'default_water_kg' => 'nullable|numeric|min:0',
            'target_weight' => 'sometimes|numeric|min:0',
            'recipe_status' => 'sometimes|string|in:semi_final,final',
            'packages' => 'sometimes|array',
            'ingredients' => 'sometimes|array',
            'ingredients.*.material_id' => 'required|exists:inventory_items,id',
            'ingredients.*.quantity' => 'required|numeric|min:0',
        ]);

        // Record history for main fields (including steps array)
        foreach (['name', 'description', 'target_weight', 'recipe_status', 'packages', 'steps', 'cheese_type', 'target_temp', 'ph_min', 'ph_max', 'default_water_kg'] as $field) {
            if (isset($validated[$field])) {
                $oldVal = $recipe->$field;
                $newVal = $validated[$field];
                
                $oldStr = is_array($oldVal) ? json_encode($oldVal) : (string)$oldVal;
                $newStr = is_array($newVal) ? json_encode($newVal) : (string)$newVal;

                if ($oldStr !== $newStr) {
                    RecipeHistory::create([
                        'recipe_id' => $recipe->id,
                        'field' => $field,
                        'old_value' => $oldStr,
                        'new_value' => $newStr,
                        'changed_by' => auth()->id(),
                    ]);
                }
            }
        }

        $recipe->update($validated);
        $recipe->increment('version');

        if (isset($validated['ingredients'])) {
            // Check if ingredients actually changed
            $oldIngs = $recipe->ingredients->map(fn($i) => ['material_id' => $i->material_id, 'quantity' => (float)$i->quantity])->values()->all();
            $newIngs = collect($validated['ingredients'])->map(fn($i) => ['material_id' => $i['material_id'], 'quantity' => (float)$i['quantity']])->values()->all();

            if (json_encode($oldIngs) !== json_encode($newIngs)) {
                 RecipeHistory::create([
                    'recipe_id' => $recipe->id,
                    'field' => 'ingredients',
                    'old_value' => count($oldIngs) . " ingredients",
                    'new_value' => count($newIngs) . " ingredients (updated)",
                    'changed_by' => auth()->id(),
                ]);
            }

            // Sync ingredients
            $recipe->ingredients()->delete();
            foreach ($validated['ingredients'] as $ing) {
                $material = \App\Models\InventoryItem::find($ing['material_id']);
                $recipe->ingredients()->create([
                    'material_id' => $ing['material_id'],
                    'material_name' => $material->name,
                    'quantity' => $ing['quantity'],
                    'unit' => $material->unit,
                    'unit_price' => $material->cost_per_kg,
                ]);
            }
        }

        return response()->json($recipe->refresh()->load(['ingredients', 'history.user']));
    }

    public function destroy(Recipe $recipe)
    {
        $recipe->delete();
        return response()->json(null, 204);
    }
}
