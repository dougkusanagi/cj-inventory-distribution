<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAppearance;
use App\Models\ProductColor;
use App\Models\ProductModel;
use App\Models\User;
use App\Models\WashType;
use Inertia\Testing\AssertableInertia as Assert;

function skuSetup(): array
{
    $category = Category::factory()->create(['name' => 'Calça', 'sku_code' => '01']);
    $model = ProductModel::factory()->create(['code' => 'SKI', 'name' => 'Skinny']);
    $model->categories()->attach($category);
    $color = ProductColor::factory()->create(['name' => 'Azul']);
    $wash = WashType::factory()->create(['name' => 'Stone']);
    $appearance = ProductAppearance::factory()->create(['code' => 'AZS', 'product_color_id' => $color->id, 'wash_type_id' => $wash->id]);

    return compact('category', 'model', 'color', 'wash', 'appearance');
}

function skuPayload(array $setup, array $overrides = []): array
{
    return [
        'name' => 'Calça Skinny Azul',
        'category_id' => $setup['category']->id,
        'wash_type_id' => $setup['wash']->id,
        'product_model_id' => $setup['model']->id,
        'product_color_id' => $setup['color']->id,
        'sku_sizes' => ['34', ' m '],
        ...$overrides,
    ];
}

it('emits one SKU per size when the product is created', function () {
    $setup = skuSetup();
    $this->actingAs(User::factory()->stock()->create())
        ->post(route('products.store'), skuPayload($setup))
        ->assertSessionHasNoErrors();

    $product = Product::query()->with('variants')->sole();
    expect($product->variants->pluck('sku', 'size')->all())->toBe(['34' => 'SKI01AZS34', 'M' => 'SKI01AZS03'])
        ->and($product->product_model_id)->toBe($setup['model']->id)
        ->and($product->product_color_id)->toBe($setup['color']->id);

    $this->get(route('products.edit', $product))->assertInertia(fn (Assert $page) => $page
        ->where('product.variants.0.sku', 'SKI01AZS34')
        ->where('skuOptions.appearances.0.code', 'AZS')
        ->where('skuOptions.models.0.category_ids', [$setup['category']->id])
        ->has('skuOptions.sizes', 12));
});

it('keeps emitted SKUs, adds new sizes and locks the identity fields', function () {
    $setup = skuSetup();
    $user = User::factory()->stock()->create();
    $this->actingAs($user)->post(route('products.store'), skuPayload($setup, ['sku_sizes' => ['36']]))->assertSessionHasNoErrors();
    $product = Product::query()->sole();
    $update = skuPayload($setup, ['sku_sizes' => ['38'], 'name' => 'Calça Skinny Azul Stone']);

    $this->put(route('products.update', $product), $update)->assertSessionHasNoErrors();
    expect($product->variants()->pluck('sku')->all())->toBe(['SKI01AZS36', 'SKI01AZS38'])
        ->and($product->refresh()->name)->toBe('Calça Skinny Azul Stone');

    $otherColor = ProductColor::factory()->create();
    $this->put(route('products.update', $product), [...$update, 'product_color_id' => $otherColor->id])->assertInvalid('product_color_id');
    $this->put(route('products.update', $product), [...$update, 'category_id' => null])->assertInvalid('category_id');
    $this->put(route('products.update', $product), [...$update, 'wash_type_id' => WashType::factory()->create()->id])->assertInvalid('wash_type_id');
    expect($product->refresh()->product_color_id)->toBe($setup['color']->id)
        ->and($product->variants()->count())->toBe(2);
});

it('points to the existing product when the variant already exists', function () {
    $setup = skuSetup();
    $this->actingAs(User::factory()->stock()->create());
    $this->post(route('products.store'), skuPayload($setup, ['sku_sizes' => ['40']]))->assertSessionHasNoErrors();
    $existing = Product::query()->sole();

    $this->post(route('products.store'), skuPayload($setup, ['name' => 'Cópia', 'sku_sizes' => ['40']]))
        ->assertInvalid(['sku_sizes' => "O SKU SKI01AZS40 já pertence ao produto {$existing->code}"]);
    $this->assertDatabaseCount('products', 1);
});

it('blocks emission when a registration is missing', function () {
    $setup = skuSetup();
    $this->actingAs(User::factory()->stock()->create());
    $otherCategory = Category::factory()->create(['sku_code' => '02']);
    $withoutCode = Category::factory()->create(['sku_code' => null]);
    $washWithoutAppearance = WashType::factory()->create();

    $this->post(route('products.store'), skuPayload($setup, ['category_id' => $otherCategory->id]))->assertInvalid('product_model_id');
    $this->post(route('products.store'), skuPayload($setup, ['category_id' => $withoutCode->id]))->assertInvalid('category_id');
    $this->post(route('products.store'), skuPayload($setup, ['wash_type_id' => $washWithoutAppearance->id]))->assertInvalid('product_color_id');
    $this->post(route('products.store'), skuPayload($setup, ['product_color_id' => null]))->assertInvalid('product_color_id');
    $this->post(route('products.store'), skuPayload($setup, ['sku_sizes' => ['XG']]))->assertInvalid('sku_sizes');
    $setup['appearance']->update(['is_active' => false]);
    $this->post(route('products.store'), skuPayload($setup))->assertInvalid('product_color_id');
    $this->assertDatabaseEmpty('products');
    $this->assertDatabaseEmpty('product_variants');
});

it('keeps legacy products without SKU fields working', function () {
    $setup = skuSetup();
    $this->actingAs(User::factory()->stock()->create());
    $this->post(route('products.store'), ['name' => 'Produto antigo', 'model' => '2451'])->assertSessionHasNoErrors();
    $product = Product::query()->sole();

    $this->put(route('products.update', $product), ['name' => 'Produto antigo', 'product_model_id' => $setup['model']->id])->assertSessionHasNoErrors();
    expect($product->refresh()->product_model_id)->toBe($setup['model']->id)
        ->and($product->variants()->exists())->toBeFalse();
});
