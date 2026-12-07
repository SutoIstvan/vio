<?php

use App\Enums\RedirectStatus;
use App\Filament\Resources\NotFoundLogs\Pages\ManageNotFoundLogs;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Models\NotFoundLog;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('an admin creates a redirect from a full url of the old site', function () {
    Livewire::test(ManageRedirects::class)
        ->callAction('create', data: [
            'from_path' => 'https://old-shop.com.ua/Catalog/Coffee/?page=2',
            'to_path' => '/kava-v-zernakh',
            'status_code' => RedirectStatus::Permanent,
        ])
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('redirects', [
        'from_path' => '/catalog/coffee',
        'to_path' => '/kava-v-zernakh',
        'status_code' => 301,
    ]);
});

test('a redirect cannot shadow a page that exists', function (string $fromPath, string $message) {
    Page::factory()->create(['slug' => ['uk' => 'kontakty']]);
    Redirect::factory()->create(['from_path' => '/stara-storinka']);

    Livewire::test(ManageRedirects::class)
        ->callAction('create', data: ['from_path' => $fromPath, 'to_path' => '/'])
        ->assertHasFormErrors(['from_path' => $message]);
})->with([
    'duplicate' => ['/Stara-Storinka/', 'Редірект з цієї адреси вже існує.'],
    'system route' => ['/shop', 'За цією адресою працює сторінка сайту — редірект не спрацює.'],
    'home page' => ['/ru', 'За цією адресою працює сторінка сайту — редірект не спрацює.'],
    'content page' => ['/kontakty', 'Ця адреса належить сторінці сайту (або вже перенаправляється автоматично).'],
]);

test('a redirect target must be a site path or a full url', function () {
    Livewire::test(ManageRedirects::class)
        ->callAction('create', data: ['from_path' => '/old', 'to_path' => 'kava'])
        ->assertHasFormErrors(['to_path' => 'regex']);
});

test('a 404 log entry is turned into a redirect and leaves the log', function () {
    $entry = NotFoundLog::factory()->create(['path' => '/stara-akciia']);

    Livewire::test(ManageNotFoundLogs::class)
        ->callAction(TestAction::make('createRedirect')->table($entry), data: [
            'to_path' => '/ru',
            'status_code' => RedirectStatus::Temporary,
        ])
        ->assertHasNoFormErrors()
        ->assertNotified('Редірект створено');

    $this->assertDatabaseHas('redirects', ['from_path' => '/stara-akciia', 'to_path' => '/ru', 'status_code' => 302]);
    $this->assertModelMissing($entry);
});

test('the 404 log cannot be filled in by hand', function () {
    Livewire::test(ManageNotFoundLogs::class)
        ->assertActionDoesNotExist('create');
});
