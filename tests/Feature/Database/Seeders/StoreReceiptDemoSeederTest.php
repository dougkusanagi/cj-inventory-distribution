<?php

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StoreReceiptDemoSeeder;

it('seeds a store account with orders awaiting and confirming receipt', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $store = Store::query()->where('name', StoreReceiptDemoSeeder::STORE_NAME)->sole();
    $orders = Order::query()->where('store_id', $store->id)->get();

    expect(User::query()->where('email', StoreReceiptDemoSeeder::EMAIL)->sole()->store_id)->toBe($store->id)
        ->and($orders)->toHaveCount(3)
        ->and($orders->whereNull('received_at'))->toHaveCount(1)
        ->and($orders->whereNotNull('receipt_note'))->toHaveCount(1);
});
