<?php

use App\Models\ProductColor;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('registers, finds and deactivates a color while preserving its identity', function () {
    $this->actingAs(User::factory()->stock()->create())
        ->post(route('product-colors.store'), ['name' => ' Azul   petróleo ', 'is_active' => true])
        ->assertRedirect(route('product-colors.index'))->assertSessionHasNoErrors();

    $color = ProductColor::query()->sole();
    expect($color->name)->toBe('Azul petróleo');
    $this->get(route('product-colors.index', ['search' => 'AZUL']))
        ->assertInertia(fn (Assert $page) => $page->component('product-colors/index')->where('colors.data.0.id', $color->id));

    $this->put(route('product-colors.update', $color), ['name' => 'Azul petróleo', 'is_active' => false])
        ->assertSessionHasNoErrors();
    expect($color->refresh()->is_active)->toBeFalse();

    $this->post(route('product-colors.store'), ['name' => 'AZUL PETRÓLEO', 'is_active' => true])
        ->assertInvalid('name');
    $this->assertDatabaseCount('product_colors', 1);
});

it('restricts color management to staff', function () {
    $this->get(route('product-colors.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->marketing()->create())
        ->post(route('product-colors.store'), ['name' => 'Preto', 'is_active' => true])
        ->assertForbidden();
    $this->assertDatabaseEmpty('product_colors');
});
