<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAppearance;
use App\Models\ProductColor;
use App\Models\ProductModel;
use App\Models\User;
use App\Models\WashType;

it('previews and emits SKUs per size in the product form', function (int $width) {
    $category = Category::factory()->create(['name' => 'Calça', 'sku_code' => '01']);
    $model = ProductModel::factory()->create(['code' => 'SKI', 'name' => 'Skinny']);
    $model->categories()->attach($category);
    $color = ProductColor::factory()->create(['name' => 'Azul petróleo']);
    $wash = WashType::factory()->create(['name' => 'Stone']);
    ProductAppearance::factory()->create(['code' => 'AZS', 'product_color_id' => $color->id, 'wash_type_id' => $wash->id]);
    $product = Product::factory()->create(['name' => 'Calça Skinny', 'category_id' => $category->id, 'wash_type_id' => $wash->id]);
    $this->actingAs(User::factory()->stock()->create());

    $page = visit(route('products.edit', $product, false))->resize($width, 844)
        ->click('#product-sku-model')
        ->click('[cmdk-item]:has-text("SKI · Skinny")')
        ->click('#product-sku-color')
        ->click('[cmdk-item]:has-text("Azul petróleo")')
        ->click('[aria-label="Tamanho 34"]')
        ->click('[aria-label="Tamanho M"]')
        ->assertSee('SKI01AZS34')
        ->assertSee('SKI01AZS03')
        ->assertNoJavaScriptErrors()
        ->assertScript('document.documentElement.scrollWidth <= innerWidth')
        ->screenshot(filename: "sku-previa-$width");

    $page->click('button[type="submit"]')->assertRoute('products.index');
    expect($product->variants()->pluck('sku')->all())->toBe(['SKI01AZS34', 'SKI01AZS03']);

    visit(route('products.edit', $product, false))->resize($width, 844)
        ->assertSee('Emitido')
        ->assertSee('SKI01AZS34')
        ->assertScript('document.querySelector("#product-sku-color").disabled')
        ->assertScript('document.documentElement.scrollWidth <= innerWidth')
        ->screenshot(filename: "sku-emitido-$width");
})->with([390, 768, 1366]);

it('points to the missing registration and marks a size group at once', function (int $width) {
    $category = Category::factory()->create(['name' => 'Calça', 'sku_code' => '01']);
    $model = ProductModel::factory()->create(['code' => 'SKI', 'name' => 'Skinny']);
    $model->categories()->attach($category);
    ProductColor::factory()->create(['name' => 'Off-white']);
    $wash = WashType::factory()->create(['name' => 'Stone']);
    $product = Product::factory()->create(['name' => 'Calça Skinny', 'category_id' => $category->id, 'wash_type_id' => $wash->id]);
    $this->actingAs(User::factory()->stock()->create());

    visit(route('products.edit', $product, false))->resize($width, 844)
        ->assertSee('Marque os tamanhos para ver os códigos antes de salvar.')
        ->click('#product-sku-model')
        ->click('[cmdk-item]:has-text("SKI · Skinny")')
        ->click('#product-sku-color')
        ->click('[cmdk-item]:has-text("Off-white")')
        ->assertSee('Falta um cadastro para gerar os SKUs')
        ->assertSee('Esta cor e lavagem ainda não têm aparência ativa.')
        ->assertPresent('a[href$="/aparencias"]')
        ->click('Marcar letras')
        ->assertSee('5 novos')
        ->assertSee('Aguardando cadastro')
        ->assertSee('Desmarcar letras')
        ->assertNoJavaScriptErrors()
        ->assertScript('document.documentElement.scrollWidth <= innerWidth');
})->with([390, 1366]);
