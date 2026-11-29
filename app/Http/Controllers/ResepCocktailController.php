<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResepCocktailController extends Controller
{
    public function index(Request $request): View
    {
        $recipes = Recipe::query()
            ->with(['ingredients.barang'])
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        $recipes->each(function (Recipe $recipe) {
            $ingredientCosts = $recipe->ingredients->map(
                fn (RecipeIngredient $ingredient) => $ingredient->cost
            );
            $costIsKnown = $ingredientCosts->isNotEmpty() && $ingredientCosts->every(fn ($cost) => $cost !== null);
            $recipe->setAttribute('cost_total', $costIsKnown ? $ingredientCosts->sum() : null);
            $recipe->setAttribute(
                'beverage_cost_percent',
                $costIsKnown && (float) $recipe->sale_price > 0
                    ? round($ingredientCosts->sum() / (float) $recipe->sale_price * 100, 1)
                    : null
            );
        });

        $selectedRecipe = $recipes->firstWhere('id', $request->integer('recipe')) ?? $recipes->first();
        $pricedRecipes = $recipes->filter(
            fn (Recipe $recipe) => $recipe->is_active && $recipe->beverage_cost_percent !== null
        );
        $avgBeverageCost = $pricedRecipes->isNotEmpty()
            ? number_format($pricedRecipes->avg('beverage_cost_percent'), 1, ',', '.').'%'
            : null;

        return view('resep.index', compact('recipes', 'selectedRecipe', 'avgBeverageCost'));
    }

    public function create(): View
    {
        return view('resep.form', [
            'recipe' => new Recipe,
            'barangs' => Barang::query()->orderBy('nama_barang')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $recipe = DB::transaction(function () use ($data) {
            $recipe = Recipe::create($data['recipe']);
            $recipe->ingredients()->createMany($data['ingredients']);

            return $recipe;
        });

        return redirect()->route('resep.index', ['recipe' => $recipe->id])
            ->with('success', 'Resep berhasil disimpan.');
    }

    public function edit(Recipe $recipe): View
    {
        $recipe->load('ingredients');

        return view('resep.form', [
            'recipe' => $recipe,
            'barangs' => Barang::query()->orderBy('nama_barang')->get(),
        ]);
    }

    public function update(Request $request, Recipe $recipe): RedirectResponse
    {
        $data = $this->validatedData($request, $recipe);

        DB::transaction(function () use ($data, $recipe) {
            $recipe->update($data['recipe']);
            $recipe->ingredients()->delete();
            $recipe->ingredients()->createMany($data['ingredients']);
        });

        return redirect()->route('resep.index', ['recipe' => $recipe->id])
            ->with('success', 'Resep berhasil diperbarui.');
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        Gate::authorize('delete', $recipe);

        $recipe->delete();

        return redirect()->route('resep.index')->with('success', 'Resep berhasil dihapus.');
    }

    private function validatedData(Request $request, ?Recipe $recipe = null): array
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255', Rule::unique('recipes', 'code')->ignore($recipe?->id)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'glassware' => ['nullable', 'string', 'max:255'],
            'method' => ['nullable', 'string', 'max:255'],
            'garnish' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.barang_id' => ['required', 'integer', 'distinct', 'exists:barangs,id'],
            'ingredients.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'ingredients.*.unit' => ['required', 'string', 'max:50'],
        ]);

        $ingredients = $validated['ingredients'];
        unset($validated['ingredients']);
        $validated['is_active'] = $request->boolean('is_active');

        return [
            'recipe' => $validated,
            'ingredients' => $ingredients,
        ];
    }
}
