<?php

use App\Enums\PromoCodeType;
use App\Filament\Resources\PromoCodes\Pages\ManagePromoCodes;
use App\Models\PromoCode;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('an admin creates a fixed-sum code entered in hryvnias, stored upper-case in kopecks', function () {
    Livewire::test(ManagePromoCodes::class)
        ->callAction('create', data: [
            'code' => 'welcome',
            'type' => PromoCodeType::Fixed,
            'value' => '150.50',
            'min_subtotal' => '1000',
            'is_active' => true,
        ])
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('promo_codes', [
        'code' => 'WELCOME',
        'type' => 'fixed',
        'value' => 15050,
        'min_subtotal' => 100000,
    ]);
});

test('a fixed sum is edited in hryvnias', function () {
    $code = PromoCode::factory()->fixed(15050)->create();

    Livewire::test(ManagePromoCodes::class)
        ->mountAction(TestAction::make('edit')->table($code))
        ->assertSchemaStateSet(['value' => '150.50'])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect($code->fresh()->value)->toBe(15050);
});

test('percent codes are capped at 100', function () {
    Livewire::test(ManagePromoCodes::class)
        ->callAction('create', data: ['code' => 'ALL', 'type' => PromoCodeType::Percent, 'value' => 150])
        ->assertHasFormErrors(['value' => 'max']);
});

test('a code differing only in case is a duplicate', function () {
    PromoCode::factory()->create(['code' => 'VIO10']);

    Livewire::test(ManagePromoCodes::class)
        ->callAction('create', data: ['code' => 'vio10', 'type' => PromoCodeType::Percent, 'value' => 5])
        ->assertHasFormErrors(['code' => 'Такий промокод уже існує.']);
});
