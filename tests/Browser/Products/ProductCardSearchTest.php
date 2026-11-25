<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Vite;

beforeEach(function (): void {
    config(['inertia.ssr.enabled' => false]);
    Vite::useHotFile(storage_path('framework/testing-hot-file'));
});

it('lets staff search products in cards on mobile', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Calça reta azul']);
    Product::factory()->create(['name' => 'Bermuda de sarja']);

    $this->actingAs($user);

    visit(route('products.index', [], false))
        ->resize(390, 844)
        ->assertPresent('[data-testid="product-card-v3"]')
        ->assertSee($product->name)
        ->fill('#mobile-product-filter-search', 'não existe')
        ->assertSee('0 encontrados')
        ->assertMissing('[data-testid="product-card-v3"]')
        ->click('button[aria-label="Limpar busca"]:visible')
        ->assertSee($product->name)
        ->assertNoJavaScriptErrors();
});
