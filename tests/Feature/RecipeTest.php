<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeTest extends TestCase
{
    use RefreshDatabase;

    public function test_recipe_and_inventory_ingredients_are_persisted_and_costed_from_actual_hpp(): void
    {
        $user = User::factory()->admin()->create();
        $barang = $this->createBarang('RUM-700', 'Rum 700ml', 700000);

        $this->actingAs($user)
            ->post('/resep-cocktail', [
                'code' => 'RCP-RUM',
                'name' => 'Rum Highball',
                'category' => 'Classic',
                'sale_price' => 150000,
                'is_active' => '1',
                'ingredients' => [
                    ['barang_id' => $barang->id, 'quantity' => 45, 'unit' => 'ml'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $recipe = Recipe::with('ingredients.barang')->firstOrFail();
        $this->assertSame(1, $recipe->ingredients->count());
        $this->assertSame(45000.0, $recipe->ingredients->first()->cost);

        $this->actingAs($user)
            ->get('/resep-cocktail?recipe='.$recipe->id)
            ->assertOk()
            ->assertSee('Rp 45.000')
            ->assertSee('30,0%');
    }

    public function test_recipe_cost_is_not_estimated_when_actual_hpp_is_missing(): void
    {
        $user = User::factory()->admin()->create();
        $barang = $this->createBarang('NO-HPP', 'Unpriced Ingredient', null);
        $recipe = Recipe::create([
            'code' => 'RCP-UNPRICED',
            'name' => 'Unpriced Recipe',
            'sale_price' => 100000,
            'is_active' => true,
        ]);
        $recipe->ingredients()->create([
            'barang_id' => $barang->id,
            'quantity' => 50,
            'unit' => 'ml',
        ]);

        $this->actingAs($user)
            ->get('/resep-cocktail?recipe='.$recipe->id)
            ->assertOk()
            ->assertSee('Belum dapat dihitung')
            ->assertDontSee('Rp 0');
    }

    public function test_recipe_can_be_updated_and_deleted(): void
    {
        $user = User::factory()->admin()->create();
        $barang = $this->createBarang('CRUD-RCP', 'Recipe CRUD Ingredient', 700000);
        $recipe = Recipe::create([
            'code' => 'RCP-CRUD',
            'name' => 'Old Recipe Name',
            'is_active' => true,
        ]);
        $recipe->ingredients()->create([
            'barang_id' => $barang->id,
            'quantity' => 30,
            'unit' => 'ml',
        ]);

        $this->actingAs($user)
            ->put("/resep-cocktail/{$recipe->id}", [
                'code' => $recipe->code,
                'name' => 'Updated Recipe Name',
                'sale_price' => 125000,
                'ingredients' => [
                    ['barang_id' => $barang->id, 'quantity' => 45, 'unit' => 'ml'],
                ],
            ])
            ->assertRedirect(route('resep.index', ['recipe' => $recipe->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('recipes', ['id' => $recipe->id, 'name' => 'Updated Recipe Name']);
        $this->assertDatabaseHas('recipe_ingredients', [
            'recipe_id' => $recipe->id,
            'barang_id' => $barang->id,
            'quantity' => 45,
        ]);

        $this->actingAs($user)
            ->delete("/resep-cocktail/{$recipe->id}")
            ->assertRedirect('/resep-cocktail')
            ->assertSessionHas('success');

        $this->assertModelMissing($recipe);
        $this->assertDatabaseCount('recipe_ingredients', 0);
    }

    public function test_recipe_catalog_has_no_sample_recipes_when_database_is_empty(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/resep-cocktail')
            ->assertOk()
            ->assertSee('Belum ada resep')
            ->assertDontSee('Mojito');
    }

    public function test_recipe_requires_existing_distinct_inventory_ingredients(): void
    {
        $user = User::factory()->admin()->create();
        $barang = $this->createBarang('DUP-RCP', 'Duplicate Recipe Item', 700000);

        $this->actingAs($user)
            ->from('/resep-cocktail/create')
            ->post('/resep-cocktail', [
                'code' => 'RCP-DUP',
                'name' => 'Duplicate Recipe',
                'ingredients' => [
                    ['barang_id' => $barang->id, 'quantity' => 20, 'unit' => 'ml'],
                    ['barang_id' => $barang->id, 'quantity' => 10, 'unit' => 'ml'],
                ],
            ])
            ->assertRedirect('/resep-cocktail/create')
            ->assertSessionHasErrors('ingredients.1.barang_id');

        $this->assertDatabaseCount('recipes', 0);
    }

    private function createBarang(string $code, string $name, ?int $hpp): Barang
    {
        return Barang::create([
            'kode_barang' => $code,
            'nama_barang' => $name,
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 2,
            'stok_minimum' => 1,
            'ukuran_ml' => 700,
            'hpp' => $hpp,
        ]);
    }
}
