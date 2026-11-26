<?php

use App\Models\Category;
use App\Models\ProductModel;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('registers a model with valid categories and keeps its code fixed', function () {
    $this->actingAs(User::factory()->stock()->create());
    $pants = Category::factory()->create(['name' => 'Calça', 'sku_code' => '01']);
    $shorts = Category::factory()->create(['name' => 'Bermuda', 'sku_code' => '02']);

    $this->post(route('product-models.store'), [
        'code' => ' ski ', 'name' => ' Skinny   cintura alta ', 'is_active' => true, 'category_ids' => [$pants->id],
    ])->assertRedirect(route('product-models.index'))->assertSessionHasNoErrors();

    $model = ProductModel::query()->sole();
    expect($model->code)->toBe('SKI')->and($model->name)->toBe('Skinny cintura alta')
        ->and($model->categories->modelKeys())->toBe([$pants->id]);
    $this->get(route('product-models.index', ['search' => 'skinny']))
        ->assertInertia(fn (Assert $page) => $page->component('product-models/index')
            ->where('models.data.0.code', 'SKI')
            ->where('models.data.0.categories.0.sku_code', '01')
            ->has('categories', 2));

    $this->put(route('product-models.update', $model), [
        'code' => 'NEW', 'name' => 'Skinny', 'is_active' => true, 'category_ids' => [$pants->id],
    ])->assertInvalid('code');

    $pants->update(['is_active' => false]);
    $this->put(route('product-models.update', $model), [
        'name' => 'Skinny', 'is_active' => false, 'category_ids' => [$pants->id, $shorts->id],
    ])->assertSessionHasNoErrors();
    expect($model->refresh())->code->toBe('SKI')->is_active->toBeFalse()
        ->and($model->categories()->pluck('categories.id')->sort()->values()->all())->toBe([$pants->id, $shorts->id]);

    $this->post(route('product-models.store'), [
        'code' => 'SKI', 'name' => 'Outro', 'is_active' => true, 'category_ids' => [$shorts->id],
    ])->assertInvalid('code');
    $this->assertDatabaseCount('product_models', 1);
});

it('rejects categories without code, inactive categories and empty selections', function () {
    $this->actingAs(User::factory()->stock()->create());
    $withoutCode = Category::factory()->create(['sku_code' => null]);
    $inactive = Category::factory()->create(['sku_code' => '03', 'is_active' => false]);
    $payload = ['code' => 'WID', 'name' => 'Wide', 'is_active' => true];

    $this->post(route('product-models.store'), $payload)->assertInvalid('category_ids');
    $this->post(route('product-models.store'), [...$payload, 'category_ids' => []])->assertInvalid('category_ids');
    $this->post(route('product-models.store'), [...$payload, 'category_ids' => [$withoutCode->id]])->assertInvalid('category_ids');
    $this->post(route('product-models.store'), [...$payload, 'category_ids' => [$inactive->id]])->assertInvalid('category_ids');
    $this->post(route('product-models.store'), [...$payload, 'code' => 'W1D', 'category_ids' => []])->assertInvalid('code');
    $this->assertDatabaseEmpty('product_models');
});

it('restricts model management to staff', function () {
    $category = Category::factory()->create(['sku_code' => '01']);
    $this->get(route('product-models.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->marketing()->create())
        ->post(route('product-models.store'), ['code' => 'SKI', 'name' => 'Skinny', 'is_active' => true, 'category_ids' => [$category->id]])
        ->assertForbidden();
    $this->assertDatabaseEmpty('product_models');
});
