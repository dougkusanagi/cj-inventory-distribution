<?php

use App\Enums\StockOfferType;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Vite;

beforeEach(function (): void {
    config(['inertia.ssr.enabled' => false]);
    Vite::useHotFile(storage_path('framework/testing-hot-file'));
});

it('shows stock first and shows the product note when staff open it', function () {
    $product = Product::factory()->create([
        'name' => 'Calça de reposição',
        'notes' => 'Separar por tonalidade',
    ]);
    $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
    $volume = $product->stockVolumes()->create(['sort_order' => 0, 'total_quantity' => 4]);
    $volume->items()->create([
        'size' => '38',
        'sort_order' => 0,
        'is_active' => true,
        'quantity' => 4,
    ]);
    $this->actingAs(User::factory()->create());

    visit(route('products.index', [], false))
        ->resize(390, 844)
        ->assertPresent('[data-testid="product-card-v3"]')
        ->assertSee($product->name)
        ->assertSee('4 peças')
        ->assertDontSee('Separar por tonalidade')
        ->click('button[aria-label="Ver observação de Calça de reposição"]')
        ->assertSee('Separar por tonalidade')
        ->assertSee('Disponível')
        ->assertNoJavaScriptErrors();
});
