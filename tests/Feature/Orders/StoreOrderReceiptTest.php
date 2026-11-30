<?php

use App\Enums\OrderEventType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function receiptSeller(Store $store): User
{
    return User::factory()->create(['role' => UserRole::Store, 'store_id' => $store->id]);
}

function completedStoreOrder(Store $store, int $sacks = 2): Order
{
    $order = Order::factory()->create([
        'store_id' => $store->id,
        'store_name' => $store->name,
        'status' => OrderStatus::Completed,
        'completed_at' => now(),
    ]);
    OrderItem::factory()->count($sacks)->create(['order_id' => $order->id]);

    return $order;
}

it('confirms that every sack arrived', function () {
    $store = Store::factory()->create();
    $seller = receiptSeller($store);
    $order = completedStoreOrder($store);

    $this->actingAs($seller)->get(route('store-account.show'))->assertInertia(fn (Assert $page) => $page
        ->where('orders.data.0.can_confirm_receipt', true)
        ->has('orders.data.0.items', 2));

    $this->actingAs($seller)->post(route('store-account.receipt', $order), [
        'missing_item_ids' => [],
        'receipt_note' => '   ',
    ])->assertRedirect(route('store-account.show'))->assertSessionHasNoErrors();

    $order->refresh();
    expect($order->received_at)->not->toBeNull()
        ->and($order->received_by)->toBe($seller->id)
        ->and($order->receipt_note)->toBeNull()
        ->and($order->items()->where('missing_at_receipt', true)->count())->toBe(0)
        ->and($order->events()->first()->event)->toBe(OrderEventType::Received);
});

it('records missing sacks with the reason and shows them to the factory', function () {
    $store = Store::factory()->create();
    $seller = receiptSeller($store);
    $order = completedStoreOrder($store);
    $missing = $order->items()->orderBy('id')->first();

    $this->actingAs($seller)->post(route('store-account.receipt', $order), [
        'missing_item_ids' => [$missing->id],
        'receipt_note' => '',
    ])->assertInvalid('receipt_note');
    expect($order->refresh()->received_at)->toBeNull();

    $this->actingAs($seller)->post(route('store-account.receipt', $order), [
        'missing_item_ids' => [$missing->id],
        'receipt_note' => 'Não veio na remessa.',
    ])->assertSessionHasNoErrors();

    expect($missing->refresh()->missing_at_receipt)->toBeTrue()
        ->and($order->refresh()->receipt_note)->toBe('Não veio na remessa.');

    $this->actingAs(User::factory()->admin()->create())->get(route('orders.show', $order))
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.receipt_note', 'Não veio na remessa.')
            ->where('order.items', fn ($items): bool => collect($items)->firstWhere('id', $missing->id)['missing_at_receipt'] === true
                && collect($items)->where('missing_at_receipt', true)->count() === 1));
});

it('refuses receipts from other stores, twice, for pending orders or with foreign sacks', function () {
    $store = Store::factory()->create();
    $seller = receiptSeller($store);
    $order = completedStoreOrder($store);
    $other = completedStoreOrder(Store::factory()->create());
    $payload = ['missing_item_ids' => [], 'receipt_note' => null];

    $this->actingAs($seller)->post(route('store-account.receipt', $other), $payload)->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->post(route('store-account.receipt', $order), $payload)->assertForbidden();

    $this->actingAs($seller)->post(route('store-account.receipt', $order), [
        'missing_item_ids' => [$other->items()->value('id')],
        'receipt_note' => 'Teste',
    ])->assertInvalid('missing_item_ids');

    $this->actingAs($seller)->post(route('store-account.receipt', $order), $payload)->assertSessionHasNoErrors();
    $this->actingAs($seller)->post(route('store-account.receipt', $order), $payload)->assertInvalid('receipt');

    $pending = completedStoreOrder($store);
    $pending->update(['status' => OrderStatus::Pending, 'completed_at' => null]);
    $this->actingAs($seller)->post(route('store-account.receipt', $pending), $payload)->assertInvalid('receipt');
});
