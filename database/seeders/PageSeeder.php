<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The shop's standard content pages in both languages, with placeholder
 * text to be replaced in the admin panel. Pages that already exist (by
 * Ukrainian slug) are left alone, so the seeder may be run again.
 */
class PageSeeder extends Seeder
{
    /**
     * @var list<array{uk: string, ru: string, body_uk: string, body_ru: string}>
     */
    private const array PAGES = [
        [
            'uk' => 'Про нас',
            'ru' => 'О нас',
            'body_uk' => 'Ми обсмажуємо каву невеликими партіями щотижня та відправляємо її свіжою по всій Україні.',
            'body_ru' => 'Мы обжариваем кофе небольшими партиями каждую неделю и отправляем его свежим по всей Украине.',
        ],
        [
            'uk' => 'Доставка і оплата',
            'ru' => 'Доставка и оплата',
            'body_uk' => 'Доставляємо Новою поштою у відділення, поштомат або кур\'єром. Оплата карткою онлайн або при отриманні.',
            'body_ru' => 'Доставляем Новой почтой в отделение, почтомат или курьером. Оплата картой онлайн или при получении.',
        ],
        [
            'uk' => 'Обмін і повернення',
            'ru' => 'Обмен и возврат',
            'body_uk' => 'Умови обміну та повернення товару відповідно до Закону України «Про захист прав споживачів».',
            'body_ru' => 'Условия обмена и возврата товара в соответствии с Законом Украины «О защите прав потребителей».',
        ],
        [
            'uk' => 'Контакти',
            'ru' => 'Контакты',
            'body_uk' => 'Телефон, email і години роботи служби підтримки.',
            'body_ru' => 'Телефон, email и часы работы службы поддержки.',
        ],
        [
            'uk' => 'Публічна оферта',
            'ru' => 'Публичная оферта',
            'body_uk' => 'Текст публічного договору купівлі-продажу.',
            'body_ru' => 'Текст публичного договора купли-продажи.',
        ],
        [
            'uk' => 'Політика конфіденційності',
            'ru' => 'Политика конфиденциальности',
            'body_uk' => 'Як ми збираємо, зберігаємо та захищаємо персональні дані.',
            'body_ru' => 'Как мы собираем, храним и защищаем персональные данные.',
        ],
    ];

    public function run(): void
    {
        foreach (self::PAGES as $page) {
            $slug = Str::slug($page['uk'], '-', 'uk');

            if (Page::query()->where('slug->uk', $slug)->exists()) {
                continue;
            }

            $created = Page::create([
                'title' => ['uk' => $page['uk'], 'ru' => $page['ru']],
                'slug' => ['uk' => $slug, 'ru' => Str::slug($page['ru'], '-', 'ru')],
                'body' => ['uk' => "<p>{$page['body_uk']}</p>", 'ru' => "<p>{$page['body_ru']}</p>"],
                'is_published' => true,
            ]);

            // DatabaseSeeder runs WithoutModelEvents, which skips the
            // HasUrls "saved" hook — create the addresses explicitly.
            $created->syncUrls();
        }
    }
}
