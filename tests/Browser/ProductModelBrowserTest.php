<?php

use App\Models\Category;
use App\Models\ProductModel;
use App\Models\User;

it('registers a model with its valid categories through the drawer', function (int $width) {
    Category::factory()->create(['name' => 'Calça', 'sku_code' => '01']);
    Category::factory()->create(['name' => 'Bermuda', 'sku_code' => '02']);
    $this->actingAs(User::factory()->stock()->create());

    visit(route('product-models.index', [], false))->resize($width, 844)
        ->click('Novo modelo')
        ->fill('#product-model-code', 'ski')
        ->fill('#product-model-name', 'Skinny')
        ->click('01 · Calça')
        ->screenshot(filename: "cadastro-modelo-$width")
        ->click('Salvar modelo')
        ->assertSee('SKI')
        ->assertSee('Skinny')
        ->assertNoJavaScriptErrors()
        ->assertScript('document.documentElement.scrollWidth <= innerWidth')
        ->screenshot(filename: "modelos-$width");

    expect(ProductModel::query()->sole()->categories->pluck('sku_code')->all())->toBe(['01']);
})->with([390, 768, 1366]);
