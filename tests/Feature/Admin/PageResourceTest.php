<?php

use App\Enums\Locale;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('an admin creates a page in both languages and it gets its addresses', function () {
    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => ['uk' => 'Доставка і оплата', 'ru' => 'Доставка и оплата'],
            'slug' => ['uk' => 'dostavka-i-oplata', 'ru' => 'dostavka-i-oplata'],
            'body' => ['uk' => '<p>Нова пошта</p>', 'ru' => '<p>Новая почта</p>'],
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::sole();

    expect($page->translation('title', Locale::Ru))->toBe('Доставка и оплата')
        ->and($page->urlFor(Locale::Uk))->toBe(url('dostavka-i-oplata'))
        ->and($page->urlFor(Locale::Ru))->toBe(url('ru/dostavka-i-oplata'));
});

test('the page list shows each address and whether a russian version exists', function () {
    $translated = Page::factory()->withRussian()->create(['slug' => ['uk' => 'pro-nas', 'ru' => 'o-nas']]);
    $ukrainianOnly = Page::factory()->create(['slug' => ['uk' => 'kontakty']]);

    Livewire::test(ListPages::class)
        ->assertCanSeeTableRecords([$translated, $ukrainianOnly])
        ->assertSee('/pro-nas')
        ->assertTableColumnStateSet('has_russian_version', true, $translated)
        ->assertTableColumnStateSet('has_russian_version', false, $ukrainianOnly);
});

test('typing a title suggests a transliterated address', function () {
    Livewire::test(CreatePage::class)
        ->fillForm(['title' => ['uk' => 'Політика конфіденційності']])
        ->assertSchemaStateSet(['slug.uk' => 'polityka-konfidentsiynosti']);
});

test('the ukrainian title and address are required', function () {
    Livewire::test(CreatePage::class)
        ->fillForm(['title' => ['uk' => ''], 'slug' => ['uk' => '']])
        ->call('create')
        ->assertHasFormErrors(['title.uk' => 'required', 'slug.uk' => 'required']);

    $this->assertDatabaseCount('pages', 0);
});

test('a russian version needs both a title and an address', function () {
    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => ['uk' => 'Контакти', 'ru' => 'Контакты'],
            'slug' => ['uk' => 'kontakty', 'ru' => ''],
        ])
        ->call('create')
        ->assertHasFormErrors(['slug.ru' => 'required_with']);
});

test('an address must be a lowercase latin slug', function () {
    Livewire::test(CreatePage::class)
        ->fillForm(['title' => ['uk' => 'Контакти'], 'slug' => ['uk' => 'Контакти!']])
        ->call('create')
        ->assertHasFormErrors(['slug.uk' => 'regex']);
});

test('an address used by a system route is rejected', function (string $locale, string $slug) {
    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => ['uk' => 'Магазин', 'ru' => 'Магазин'],
            'slug' => ['uk' => 'magazyn', 'ru' => 'magazin', $locale => $slug],
        ])
        ->call('create')
        ->assertHasFormErrors(["slug.{$locale}" => 'Ця адреса зарезервована системною сторінкою сайту.']);
})->with([
    'ukrainian catalog route' => ['uk', 'shop'],
    'the russian prefix itself' => ['uk', 'ru'],
    'russian catalog route' => ['ru', 'shop'],
]);

test('an address of another page is rejected', function () {
    Page::factory()->create(['slug' => ['uk' => 'kontakty']]);

    Livewire::test(CreatePage::class)
        ->fillForm(['title' => ['uk' => 'Контакти'], 'slug' => ['uk' => 'kontakty']])
        ->call('create')
        ->assertHasFormErrors(['slug.uk' => 'Ця адреса вже використовується іншою сторінкою.']);
});

test('saving a page under its own address passes validation', function () {
    $page = Page::factory()->create(['slug' => ['uk' => 'kontakty']]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertSchemaStateSet(['slug.uk' => 'kontakty'])
        ->fillForm(['title' => ['uk' => 'Наші контакти']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->fresh()->translation('title', Locale::Uk))->toBe('Наші контакти');
});
