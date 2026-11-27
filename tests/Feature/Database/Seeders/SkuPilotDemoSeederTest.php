<?php

use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\CatalogDemoSeeder;
use Database\Seeders\SkuPilotDemoSeeder;

test('the SKU pilot seed emits numeric and letter SKUs and can be repeated', function () {
    $this->seed(CatalogDemoSeeder::class);
    $this->seed(SkuPilotDemoSeeder::class);
    $this->seed(SkuPilotDemoSeeder::class);

    $skus = fn (string $code): array => Product::query()->where('code', $code)->sole()
        ->variants()->pluck('sku', 'size')->all();

    expect($skus('DEMO-SKU-0001'))->toBe(['34' => 'SKI01AZS34', '36' => 'SKI01AZS36', '38' => 'SKI01AZS38'])
        ->and($skus('DEMO-SKU-0002'))->toBe(['PP' => 'MOM03PRC01', 'M' => 'MOM03PRC03', 'GG' => 'MOM03PRC05'])
        ->and($skus('DEMO-SKU-0003'))->toBe([])
        ->and(ProductVariant::query()->count())->toBe(6);
});

test('the SKU pilot seed does nothing outside local and testing', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    $this->artisan('db:seed', ['--class' => SkuPilotDemoSeeder::class, '--force' => true])->assertSuccessful();

    $this->assertDatabaseEmpty('product_models');
    $this->assertDatabaseEmpty('product_variants');
});
