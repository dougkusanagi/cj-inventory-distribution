<?php

use App\Models\ProductAppearance;
use App\Models\ProductColor;
use App\Models\User;
use App\Models\WashType;
use Inertia\Testing\AssertableInertia as Assert;

it('registers a unique appearance and preserves its identity when deactivated', function () {
    $this->actingAs(User::factory()->stock()->create());
    $color = ProductColor::factory()->create(['name' => 'Azul petróleo']);
    $wash = WashType::factory()->create(['name' => 'Stone']);
    $payload = ['product_color_id' => $color->id, 'wash_type_id' => $wash->id, 'code' => ' azs '];

    $this->post(route('product-appearances.store'), $payload)->assertSessionHasNoErrors();
    $appearance = ProductAppearance::query()->sole();
    expect($appearance->code)->toBe('AZS');
    $this->get(route('product-appearances.index', ['search' => 'stone']))
        ->assertInertia(fn (Assert $page) => $page->where('appearances.data.0.code', 'AZS'));

    $this->put(route('product-appearances.update', $appearance), ['is_active' => false, 'code' => 'NEW'])->assertSessionHasNoErrors();
    expect($appearance->refresh()->is_active)->toBeFalse()->and($appearance->code)->toBe('AZS');
    $this->post(route('product-appearances.store'), [...$payload, 'code' => 'ALT'])->assertInvalid('wash_type_id');
    $this->post(route('product-appearances.store'), [...$payload, 'wash_type_id' => WashType::factory()->create()->id])->assertInvalid('code');
    $this->delete(route('wash-types.destroy', $wash))->assertInvalid('washType');
    $this->assertNotSoftDeleted($wash);

    $wash->update(['is_active' => false]);
    $this->put(route('product-appearances.update', $appearance), ['is_active' => true])->assertInvalid('wash_type_id');
    $this->assertDatabaseCount('product_appearances', 1);
});

it('requires active options and staff authorization', function () {
    $color = ProductColor::factory()->create(['is_active' => false]);
    $wash = WashType::factory()->create();
    $payload = ['product_color_id' => $color->id, 'wash_type_id' => $wash->id, 'code' => 'PRE'];
    $this->actingAs(User::factory()->marketing()->create())->post(route('product-appearances.store'), $payload)->assertForbidden();
    $this->actingAs(User::factory()->stock()->create())->post(route('product-appearances.store'), $payload)->assertInvalid('product_color_id');
    $this->assertDatabaseEmpty('product_appearances');
});
