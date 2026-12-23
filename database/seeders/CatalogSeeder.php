<?php

namespace Database\Seeders;

use App\Enums\Availability;
use App\Enums\ProductType;
use App\Enums\RoastLevel;
use App\Enums\Unit;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\FilterLanding;
use App\Models\GrindOption;
use App\Models\Product;
use App\Models\ProductAttribute;
use Illuminate\Database\Seeder;
use LogicException;

/**
 * A starter catalog in both languages: categories, attributes, grinds,
 * a dozen real-world coffees, accessories and groceries, and SEO landings.
 * Prices, texts and nutrition facts are placeholders to replace with the
 * labels of the real goods in the admin panel. Skipped when the catalog
 * already has categories, so it may be run again.
 *
 * DatabaseSeeder runs WithoutModelEvents, which skips the HasUrls and
 * search-text hooks — addresses and search texts are built explicitly.
 */
class CatalogSeeder extends Seeder
{
    /**
     * @var array<string, array{uk: string, ru: string}>
     */
    private const array GRINDS = [
        'beans' => ['uk' => 'В зернах', 'ru' => 'В зёрнах'],
        'espresso' => ['uk' => 'Під еспресо', 'ru' => 'Под эспрессо'],
        'turka' => ['uk' => 'Під турку', 'ru' => 'Под турку'],
        'filter' => ['uk' => 'Під фільтр (V60, кемекс)', 'ru' => 'Под фильтр (V60, кемекс)'],
        'french_press' => ['uk' => 'Під френч-прес', 'ru' => 'Под френч-пресс'],
        'geyser' => ['uk' => 'Під гейзерну кавоварку', 'ru' => 'Под гейзерную кофеварку'],
    ];

    /**
     * code => [name, landing allowed, values: slug => [uk, ru, colour]]
     *
     * @var array<string, array{uk: string, ru: string, landing: bool, values: array<string, array{0: string, 1: string, 2?: string}>}>
     */
    private const array ATTRIBUTES = [
        ProductAttribute::COUNTRY => [
            'uk' => 'Країна', 'ru' => 'Страна', 'landing' => true,
            'values' => [
                'efiopiia' => ['Ефіопія', 'Эфиопия'],
                'keniia' => ['Кенія', 'Кения'],
                'ruanda' => ['Руанда', 'Руанда'],
                'kolumbiia' => ['Колумбія', 'Колумбия'],
                'hvatemala' => ['Гватемала', 'Гватемала'],
                'braziliia' => ['Бразилія', 'Бразилия'],
                'indoneziia' => ['Індонезія', 'Индонезия'],
                'italiia' => ['Італія', 'Италия'],
                'ispaniia' => ['Іспанія', 'Испания'],
                'hretsiia' => ['Греція', 'Греция'],
            ],
        ],
        // Trade marks: the shop's own coffee, and placeholder brands of the
        // groceries to replace with the real ones in the admin panel.
        ProductAttribute::BRAND => [
            'uk' => 'Бренд', 'ru' => 'Бренд', 'landing' => true,
            'values' => [
                'vio' => ['Vio', 'Vio'],
                'frantoio-verde' => ['Frantoio Verde', 'Frantoio Verde'],
                'cacao-nero' => ['Cacao Nero', 'Cacao Nero'],
                'latteria-emilia' => ['Latteria Emilia', 'Latteria Emilia'],
                'halytska-ferma' => ['Галицька ферма', 'Галицкая ферма'],
                'pastificio-toscano' => ['Pastificio Toscano', 'Pastificio Toscano'],
                'mar-azul' => ['Mar Azul', 'Mar Azul'],
                'olympia-grove' => ['Olympia Grove', 'Olympia Grove'],
            ],
        ],
        ProductAttribute::PROCESSING => [
            'uk' => 'Обробка', 'ru' => 'Обработка', 'landing' => true,
            'values' => [
                'myta' => ['Мита', 'Мытая'],
                'naturalna' => ['Натуральна', 'Натуральная'],
                'khani' => ['Хані', 'Хани'],
            ],
        ],
        ProductAttribute::BREW_METHOD => [
            'uk' => 'Спосіб заварювання', 'ru' => 'Способ заваривания', 'landing' => true,
            'values' => [
                'espreso' => ['Еспресо', 'Эспрессо'],
                'filtr' => ['Фільтр', 'Фильтр'],
                'turka' => ['Турка', 'Турка'],
                'french-pres' => ['Френч-прес', 'Френч-пресс'],
                'heizerna-kavovarka' => ['Гейзерна кавоварка', 'Гейзерная кофеварка'],
                'aeropres' => ['Аеропрес', 'Аэропресс'],
            ],
        ],
        ProductAttribute::FLAVOR => [
            'uk' => 'Ноти смаку', 'ru' => 'Ноты вкуса', 'landing' => false,
            'values' => [
                'yahody' => ['Ягоди', 'Ягоды', '#8E3B46'],
                'tsytrus' => ['Цитрус', 'Цитрус', '#D99A2B'],
                'kvity' => ['Квіти', 'Цветы', '#B98AB5'],
                'kistochkovi-frukty' => ['Кісточкові фрукти', 'Косточковые фрукты', '#D9824B'],
                'tropichni-frukty' => ['Тропічні фрукти', 'Тропические фрукты', '#D4A72C'],
                'shokolad' => ['Шоколад', 'Шоколад', '#5C3A21'],
                'horikh' => ['Горіх', 'Орех', '#9A6B3F'],
                'karamel' => ['Карамель', 'Карамель', '#C68642'],
                'med' => ['Мед', 'Мёд', '#C9971C'],
                'spetsii' => ['Спеції', 'Специи', '#8C4A2F'],
            ],
        ],
    ];

    /**
     * key => [uk name, ru name, uk slug, ru slug, parent key, intro uk, intro ru]
     *
     * All kinds of goods are equally important: each is one top-level
     * category, coffee included (its forms are subcategories).
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string, 4: string|null, 5: string, 6: string}>
     */
    private const array CATEGORIES = [
        'coffee' => ['Кава', 'Кофе', 'kava', 'kofe', null,
            'Кава в зернах, мелена та дріп-кава: моносорти й бленди для еспресо, фільтра та турки.',
            'Кофе в зернах, молотый и дрип-кофе: моносорта и бленды для эспрессо, фильтра и турки.'],
        'beans' => ['Кава в зернах', 'Кофе в зернах', 'kava-v-zernakh', 'kofe-v-zernah', 'coffee',
            'Свіжообсмажена кава в зернах: моносорти specialty та бленди для еспресо, фільтра й турки.',
            'Свежеобжаренный кофе в зернах: моносорта specialty и бленды для эспрессо, фильтра и турки.'],
        'mono' => ['Моносорти', 'Моносорта', 'monosorty', 'monosorta', 'beans',
            'Кава з однієї країни, регіону чи ферми — з характерним смаком свого походження.',
            'Кофе из одной страны, региона или фермы — с характерным вкусом своего происхождения.'],
        'blends' => ['Бленди', 'Бленды', 'blendy', 'blendy', 'beans',
            'Збалансовані суміші для щоденної чашки, еспресо та капучино.',
            'Сбалансированные смеси для ежедневной чашки, эспрессо и капучино.'],
        'espresso' => ['Для еспресо', 'Для эспрессо', 'dlia-espreso', 'dlya-espresso', 'beans',
            'Кава з насиченим тілом і солодкістю для кавомашини та гейзерної кавоварки.',
            'Кофе с насыщенным телом и сладостью для кофемашины и гейзерной кофеварки.'],
        'filter' => ['Для фільтра', 'Для фильтра', 'dlia-filtra', 'dlya-filtra', 'beans',
            'Яскрава кава світлого обсмаження для V60, кемексу та аеропресу.',
            'Яркий кофе светлой обжарки для V60, кемекса и аэропресса.'],
        'ground' => ['Мелена кава', 'Молотый кофе', 'melena-kava', 'molotyj-kofe', 'coffee',
            'Меляємо свіжу каву під ваш спосіб заварювання в день відправки.',
            'Мелем свежий кофе под ваш способ заваривания в день отправки.'],
        'drip' => ['Дріп-кава', 'Дрип-кофе', 'drip-kava', 'drip-kofe', 'coffee',
            'Фільтр-пакети з меленою кавою: specialty-чашка без кавомолки за дві хвилини.',
            'Фильтр-пакеты с молотым кофе: specialty-чашка без кофемолки за две минуты.'],
        'cheese' => ['Сири та вершкове масло', 'Сыры и сливочное масло', 'syry-ta-vershkove-maslo', 'syry-i-slivochnoe-maslo', null,
            'Витримані сири та вершкове масло у фасованих упаковках.',
            'Выдержанные сыры и сливочное масло в фасованных упаковках.'],
        'sweets' => ['Шоколад і солодощі', 'Шоколад и сладости', 'shokolad-i-solodoshchi', 'shokolad-i-sladosti', null,
            'Чорний і молочний шоколад, цукерки та десерти — до чаю, кави чи на подарунок.',
            'Тёмный и молочный шоколад, конфеты и десерты — к чаю, кофе или в подарок.'],
        'oils' => ['Олія', 'Растительное масло', 'oliia', 'rastitelnoe-maslo', null,
            'Оливкова та інші олії першого холодного віджиму.',
            'Оливковое и другие масла первого холодного отжима.'],
        'olive_oil' => ['Оливкова олія', 'Оливковое масло', 'olyvkova-oliia', 'olivkovoe-maslo', 'oils',
            'Оливкова олія extra virgin з Італії, Іспанії та Греції — для салатів, пасти й хліба.',
            'Оливковое масло extra virgin из Италии, Испании и Греции — для салатов, пасты и хлеба.'],
        'pasta' => ['Макарони та крупи', 'Макароны и крупы', 'makarony-ta-krupy', 'makarony-i-krupy', null,
            'Італійська паста з твердих сортів пшениці та рис для різото.',
            'Итальянская паста из твёрдых сортов пшеницы и рис для ризотто.'],
        'canned' => ['Консерви', 'Консервы', 'konservy', 'konservy', null,
            'Тунець, оливки та маслини — готові до столу.',
            'Тунец, оливки и маслины — готовые к столу.'],
        'tuna' => ['Тунець', 'Тунец', 'tunets', 'tunets', 'canned',
            'Консервований тунець в олії та власному соку.',
            'Консервированный тунец в масле и собственном соку.'],
        'olives' => ['Оливки та маслини', 'Оливки и маслины', 'olyvky-ta-maslyny', 'olivki-i-masliny', 'canned',
            'Оливки та маслини з кісточкою і без — для салатів, піци та закусок.',
            'Оливки и маслины с косточкой и без — для салатов, пиццы и закусок.'],
        'accessories' => ['Аксесуари', 'Аксессуары', 'aksesuary', 'aksessuary', null,
            'Все для заварювання вдома: пуровери, фільтри, кавомолки.',
            'Всё для заваривания дома: пуроверы, фильтры, кофемолки.'],
    ];

    public function run(): void
    {
        if (Category::query()->exists()) {
            return;
        }

        $grinds = $this->seedGrinds();
        $values = $this->seedAttributes();
        $categories = $this->seedCategories();

        foreach ($this->products() as $position => $data) {
            $this->seedProduct($data, $position, $categories, $values, $grinds);
        }

        $this->seedLandings($categories, $values);
    }

    /**
     * @return array<string, GrindOption>
     */
    private function seedGrinds(): array
    {
        $grinds = [];
        $position = 0;

        foreach (self::GRINDS as $key => $name) {
            $grinds[$key] = GrindOption::create(['name' => $name, 'position' => $position++]);
        }

        return $grinds;
    }

    /**
     * @return array<string, AttributeValue> Keyed by "code:slug".
     */
    private function seedAttributes(): array
    {
        $values = [];
        $attributePosition = 0;

        foreach (self::ATTRIBUTES as $code => $attribute) {
            $model = ProductAttribute::create([
                'code' => $code,
                'name' => ['uk' => $attribute['uk'], 'ru' => $attribute['ru']],
                'is_filterable' => true,
                'is_landing_allowed' => $attribute['landing'],
                'position' => $attributePosition++,
            ]);

            $position = 0;

            foreach ($attribute['values'] as $slug => $value) {
                $values["{$code}:{$slug}"] = $model->values()->create([
                    'value' => ['uk' => $value[0], 'ru' => $value[1]],
                    'slug' => $slug,
                    'color' => $value[2] ?? null,
                    'position' => $position++,
                ]);
            }
        }

        return $values;
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $categories = [];
        $position = 0;

        foreach (self::CATEGORIES as $key => [$nameUk, $nameRu, $slugUk, $slugRu, $parent, $introUk, $introRu]) {
            $category = Category::create([
                'parent_id' => $parent === null ? null : ($categories[$parent] ?? throw new LogicException("Parent [{$parent}] must come first."))->id,
                'name' => ['uk' => $nameUk, 'ru' => $nameRu],
                'slug' => ['uk' => $slugUk, 'ru' => $slugRu],
                'description' => ['uk' => $introUk, 'ru' => $introRu],
                'seo_text' => $key === 'beans' ? $this->beansSeoText() : null,
                'h1' => $key === 'beans' ? ['uk' => 'Кава в зернах', 'ru' => 'Кофе в зернах'] : null,
                'meta_description' => $key === 'beans' ? [
                    'uk' => 'Купити свіжообсмажену каву в зернах з доставкою по Україні: моносорти та бленди, обсмажка щотижня, Нова пошта 1–2 дні.',
                    'ru' => 'Купить свежеобжаренный кофе в зернах с доставкой по Украине: моносорта и бленды, обжарка каждую неделю, Новая почта 1–2 дня.',
                ] : null,
                'position' => $position++,
                'is_active' => true,
            ]);

            $category->syncUrls();
            $categories[$key] = $category;
        }

        return $categories;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, Category>  $categories
     * @param  array<string, AttributeValue>  $values
     * @param  array<string, GrindOption>  $grinds
     */
    private function seedProduct(array $data, int $position, array $categories, array $values, array $grinds): void
    {
        /** @var list<string> $categoryKeys */
        $categoryKeys = $data['categories'];
        /** @var list<array{0: string, 1: int|null, 2: int, 3?: int}> $variants */
        $variants = $data['variants'];
        /** @var list<string> $attributeKeys */
        $attributeKeys = $data['attributes'] ?? [];
        $type = $data['type'] ?? ProductType::Coffee;
        // Coffee is roasted by the shop itself; other goods name their brand.
        /** @var string|null $brand */
        $brand = $data['brand'] ?? ($type->isGrindable() || $type === ProductType::Drip ? 'vio' : null);

        if ($brand !== null) {
            $attributeKeys[] = ProductAttribute::BRAND.':'.$brand;
        }
        /** @var array<string, mixed> $food */
        $food = $data['food'] ?? [];
        /** @var int $packaging */
        $packaging = $data['packaging'] ?? 30;

        $product = Product::create([
            'type' => $type,
            'unit' => $data['unit'] ?? Unit::Gram,
            'primary_category_id' => $categories[$categoryKeys[0]]->id,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'short_description' => $data['short'],
            'description' => $data['description'],
            'region' => $data['region'] ?? null,
            'farm' => $data['farm'] ?? null,
            'variety' => $data['variety'] ?? null,
            'altitude_min' => $data['altitude'][0] ?? null,
            'altitude_max' => $data['altitude'][1] ?? null,
            'roast_level' => $data['roast'] ?? null,
            'sca_score' => $data['sca'] ?? null,
            'acidity' => $data['scales'][0] ?? null,
            'body' => $data['scales'][1] ?? null,
            'sweetness' => $data['scales'][2] ?? null,
            'bitterness' => $data['scales'][3] ?? null,
            'ingredients' => $food['ingredients'] ?? null,
            'allergens' => $food['allergens'] ?? null,
            'nutrition' => $food['nutrition'] ?? null,
            'storage_conditions' => $food['storage'] ?? null,
            'shelf_life' => $food['shelf_life'] ?? null,
            'is_active' => true,
            'is_featured' => $data['featured'] ?? false,
            'position' => $position,
        ]);

        foreach ($variants as $index => [$sku, $quantity, $price]) {
            $product->variants()->create([
                'sku' => $sku,
                'net_quantity' => $quantity,
                'price' => $price * 100,
                'compare_at_price' => isset($variants[$index][3]) ? $variants[$index][3] * 100 : null,
                'shipping_weight_grams' => $quantity === null ? null : $quantity + $packaging,
                'availability' => $data['availability'] ?? Availability::InStock,
                'is_default' => $index === 0,
                'position' => $index,
            ]);
        }

        $product->categories()->attach(collect($categoryKeys)->map(fn (string $key): int => $categories[$key]->id)->all());
        $product->attributeValues()->attach(collect($attributeKeys)->map(fn (string $key): int => $values[$key]->id)->all());

        if ($type->isGrindable()) {
            $product->grindOptions()->attach(collect($grinds)->pluck('id')->all());
        }

        $product->syncUrls();
        $product->refreshSearchText();
    }

    /**
     * @param  array<string, Category>  $categories
     * @param  array<string, AttributeValue>  $values
     */
    private function seedLandings(array $categories, array $values): void
    {
        $landings = [
            [ProductAttribute::COUNTRY.':efiopiia', ['uk' => 'Кава в зернах з Ефіопії', 'ru' => 'Кофе в зернах из Эфиопии'], ['uk' => 'efiopiia', 'ru' => 'efiopiya'],
                ['uk' => 'Ефіопія — батьківщина кави: квіткові, цитрусові та ягідні сорти з Іргачеффе й Сідамо.', 'ru' => 'Эфиопия — родина кофе: цветочные, цитрусовые и ягодные сорта из Иргачеффе и Сидамо.']],
            [ProductAttribute::COUNTRY.':kolumbiia', ['uk' => 'Колумбійська кава в зернах', 'ru' => 'Колумбийский кофе в зернах'], ['uk' => 'kolumbiia', 'ru' => 'kolumbiya'],
                ['uk' => 'Збалансована кава з Колумбії з нотами карамелі, горіха та кісточкових фруктів.', 'ru' => 'Сбалансированный кофе из Колумбии с нотами карамели, ореха и косточковых фруктов.']],
            [ProductAttribute::PROCESSING.':naturalna', ['uk' => 'Кава натуральної обробки', 'ru' => 'Кофе натуральной обработки'], ['uk' => 'naturalna-obrobka', 'ru' => 'naturalnaya-obrabotka'],
                ['uk' => 'Зерна сушать у ягоді: солодкий фруктовий смак і щільне тіло.', 'ru' => 'Зёрна сушат в ягоде: сладкий фруктовый вкус и плотное тело.']],
        ];

        foreach ($landings as [$valueKey, $h1, $slug, $description]) {
            FilterLanding::create([
                'category_id' => $categories['beans']->id,
                'attribute_value_id' => $values[$valueKey]->id,
                'h1' => $h1,
                'slug' => $slug,
                'description' => $description,
                'is_active' => true,
            ])->syncUrls();
        }
    }

    /**
     * @return array{uk: string, ru: string}
     */
    private function beansSeoText(): array
    {
        return [
            'uk' => '<h2>Як обрати каву в зернах</h2><p>Зерно зберігає аромат значно довше, ніж мелена кава: змелюйте його безпосередньо перед заварюванням. Світле обсмаження розкриває кислотність і фруктові ноти — воно для фільтра й аеропресу. Середнє й темне дають шоколад, горіх і щільне тіло — їх обирають для еспресо, капучино й турки.</p><h2>Свіжість обсмаження</h2><p>Ми обсмажуємо каву щотижня невеликими партіями та відправляємо її Новою поштою по всій Україні. Найкращий смак — з 5-го по 30-й день після обсмаження.</p>',
            'ru' => '<h2>Как выбрать кофе в зернах</h2><p>Зерно сохраняет аромат намного дольше молотого кофе: мелите его непосредственно перед завариванием. Светлая обжарка раскрывает кислотность и фруктовые ноты — она для фильтра и аэропресса. Средняя и тёмная дают шоколад, орех и плотное тело — их выбирают для эспрессо, капучино и турки.</p><h2>Свежесть обжарки</h2><p>Мы обжариваем кофе каждую неделю небольшими партиями и отправляем его Новой почтой по всей Украине. Лучший вкус — с 5-го по 30-й день после обжарки.</p>',
        ];
    }

    /**
     * Prices in hryvnias: [sku, grams, price, old price?].
     *
     * @return list<array<string, mixed>>
     */
    private function products(): array
    {
        $country = ProductAttribute::COUNTRY;
        $processing = ProductAttribute::PROCESSING;
        $brew = ProductAttribute::BREW_METHOD;
        $flavor = ProductAttribute::FLAVOR;

        return [
            [
                'name' => ['uk' => 'Ефіопія Іргачеффе', 'ru' => 'Эфиопия Иргачеффе'],
                'slug' => ['uk' => 'efiopiia-irhacheffe', 'ru' => 'efiopiya-irgacheffe'],
                'short' => ['uk' => 'Жасмин, бергамот і лимонна цедра — класика ефіопської митої кави.', 'ru' => 'Жасмин, бергамот и лимонная цедра — классика эфиопского мытого кофе.'],
                'description' => ['uk' => '<p>Кава з кооперативів регіону Іргачеффе, вирощена на висоті понад 1900 метрів. Мита обробка підкреслює чистоту чашки: квітковий аромат, яскрава цитрусова кислотність і довгий чайний післясмак.</p><p>Найкраще розкривається у V60, кемексі та аеропресі.</p>', 'ru' => '<p>Кофе из кооперативов региона Иргачеффе, выращенный на высоте более 1900 метров. Мытая обработка подчёркивает чистоту чашки: цветочный аромат, яркая цитрусовая кислотность и долгое чайное послевкусие.</p><p>Лучше всего раскрывается в V60, кемексе и аэропрессе.</p>'],
                'region' => ['uk' => 'Іргачеффе, Гедео', 'ru' => 'Иргачеффе, Гедео'],
                'variety' => ['uk' => 'Ефіопські місцеві різновиди', 'ru' => 'Эфиопские местные разновидности'],
                'altitude' => [1900, 2200], 'roast' => RoastLevel::Light, 'sca' => 87.0, 'scales' => [5, 2, 4, 1], 'featured' => true,
                'categories' => ['mono', 'filter'],
                'attributes' => ["{$country}:efiopiia", "{$processing}:myta", "{$brew}:filtr", "{$brew}:aeropres", "{$flavor}:kvity", "{$flavor}:tsytrus", "{$flavor}:yahody"],
                'variants' => [['ETH-YRG-250', 250, 420], ['ETH-YRG-500', 500, 790], ['ETH-YRG-1000', 1000, 1490]],
            ],
            [
                'name' => ['uk' => 'Ефіопія Сідамо Натурал', 'ru' => 'Эфиопия Сидамо Натурал'],
                'slug' => ['uk' => 'efiopiia-sidamo-natural', 'ru' => 'efiopiya-sidamo-natural'],
                'short' => ['uk' => 'Чорниця, полуничний джем і темний шоколад.', 'ru' => 'Черника, клубничный джем и тёмный шоколад.'],
                'description' => ['uk' => '<p>Натуральна обробка: ягоди сушать на африканських ліжках цілком, тож зерно вбирає солодкість плоду. У чашці — насичені ягоди, тропічні фрукти та щільне тіло.</p>', 'ru' => '<p>Натуральная обработка: ягоды сушат на африканских кроватях целиком, поэтому зерно впитывает сладость плода. В чашке — насыщенные ягоды, тропические фрукты и плотное тело.</p>'],
                'region' => ['uk' => 'Сідамо', 'ru' => 'Сидамо'],
                'variety' => ['uk' => 'Ефіопські місцеві різновиди', 'ru' => 'Эфиопские местные разновидности'],
                'altitude' => [1800, 2100], 'roast' => RoastLevel::MediumLight, 'sca' => 86.0, 'scales' => [4, 3, 5, 1],
                'categories' => ['mono', 'filter', 'espresso'],
                'attributes' => ["{$country}:efiopiia", "{$processing}:naturalna", "{$brew}:filtr", "{$brew}:espreso", "{$flavor}:yahody", "{$flavor}:tropichni-frukty", "{$flavor}:shokolad"],
                'variants' => [['ETH-SID-250', 250, 395], ['ETH-SID-500', 500, 740], ['ETH-SID-1000', 1000, 1390]],
            ],
            [
                'name' => ['uk' => 'Кенія АА Ньєрі', 'ru' => 'Кения АА Ньери'],
                'slug' => ['uk' => 'keniia-aa-nieri', 'ru' => 'keniya-aa-nyeri'],
                'short' => ['uk' => 'Чорна смородина, грейпфрут і томатна солодкість.', 'ru' => 'Чёрная смородина, грейпфрут и томатная сладость.'],
                'description' => ['uk' => '<p>Зерна найвищого кенійського класу АА з регіону Ньєрі на схилах гори Кенія. Сорти SL28 і SL34 дають соковиту ягідну кислотність, за яку кенійську каву люблять бариста всього світу.</p>', 'ru' => '<p>Зёрна высшего кенийского класса АА из региона Ньери на склонах горы Кения. Сорта SL28 и SL34 дают сочную ягодную кислотность, за которую кенийский кофе любят бариста всего мира.</p>'],
                'region' => ['uk' => 'Ньєрі', 'ru' => 'Ньери'],
                'variety' => ['uk' => 'SL28, SL34', 'ru' => 'SL28, SL34'],
                'altitude' => [1700, 1900], 'roast' => RoastLevel::Light, 'sca' => 87.5, 'scales' => [5, 3, 4, 1],
                'categories' => ['mono', 'filter'],
                'attributes' => ["{$country}:keniia", "{$processing}:myta", "{$brew}:filtr", "{$brew}:aeropres", "{$flavor}:yahody", "{$flavor}:tsytrus"],
                'variants' => [['KEN-NYE-250', 250, 460], ['KEN-NYE-500', 500, 860], ['KEN-NYE-1000', 1000, 1620]],
            ],
            [
                'name' => ['uk' => 'Руанда Ківу', 'ru' => 'Руанда Киву'],
                'slug' => ['uk' => 'ruanda-kivu', 'ru' => 'ruanda-kivu'],
                'short' => ['uk' => 'Червоні ягоди, чорний чай і квітковий мед.', 'ru' => 'Красные ягоды, чёрный чай и цветочный мёд.'],
                'description' => ['uk' => '<p>Кава з берегів озера Ківу, де вулканічні ґрунти та прохолодні ночі дають Червоному Бурбону ніжну солодкість і чайну структуру.</p>', 'ru' => '<p>Кофе с берегов озера Киву, где вулканические почвы и прохладные ночи дают Красному Бурбону нежную сладость и чайную структуру.</p>'],
                'region' => ['uk' => 'Західна провінція, озеро Ківу', 'ru' => 'Западная провинция, озеро Киву'],
                'variety' => ['uk' => 'Червоний Бурбон', 'ru' => 'Красный Бурбон'],
                'altitude' => [1700, 2000], 'roast' => RoastLevel::MediumLight, 'sca' => 86.0, 'scales' => [4, 3, 4, 2],
                'categories' => ['mono', 'filter'],
                'attributes' => ["{$country}:ruanda", "{$processing}:myta", "{$brew}:filtr", "{$flavor}:yahody", "{$flavor}:kvity", "{$flavor}:med"],
                'variants' => [['RWA-KIV-250', 250, 430], ['RWA-KIV-500', 500, 810]],
            ],
            [
                'name' => ['uk' => 'Колумбія Уїла', 'ru' => 'Колумбия Уила'],
                'slug' => ['uk' => 'kolumbiia-uila', 'ru' => 'kolumbiya-uila'],
                'short' => ['uk' => 'Карамель, червоне яблуко та мигдаль.', 'ru' => 'Карамель, красное яблоко и миндаль.'],
                'description' => ['uk' => '<p>Збалансована колумбійська кава з департаменту Уїла: солодка, з м’якою кислотністю та горіховим післясмаком. Універсальна — смачна і в еспресо, і у фільтрі.</p>', 'ru' => '<p>Сбалансированный колумбийский кофе из департамента Уила: сладкий, с мягкой кислотностью и ореховым послевкусием. Универсальный — вкусный и в эспрессо, и в фильтре.</p>'],
                'region' => ['uk' => 'Уїла', 'ru' => 'Уила'],
                'variety' => ['uk' => 'Катурра, Кастільйо', 'ru' => 'Катурра, Кастильо'],
                'altitude' => [1600, 1900], 'roast' => RoastLevel::Medium, 'sca' => 85.0, 'scales' => [3, 3, 4, 2],
                'categories' => ['mono', 'espresso', 'ground'],
                'attributes' => ["{$country}:kolumbiia", "{$processing}:myta", "{$brew}:espreso", "{$brew}:filtr", "{$brew}:turka", "{$flavor}:karamel", "{$flavor}:horikh", "{$flavor}:kistochkovi-frukty"],
                'variants' => [['COL-HUI-250', 250, 360, 400], ['COL-HUI-500', 500, 680], ['COL-HUI-1000', 1000, 1280]],
            ],
            [
                'name' => ['uk' => 'Колумбія Декаф', 'ru' => 'Колумбия Декаф'],
                'slug' => ['uk' => 'kolumbiia-dekaf', 'ru' => 'kolumbiya-dekaf'],
                'short' => ['uk' => 'Кава без кофеїну з природною солодкістю: шоколад і карамель.', 'ru' => 'Кофе без кофеина с природной сладостью: шоколад и карамель.'],
                'description' => ['uk' => '<p>Кофеїн видалено природним способом — етилацетатом із цукрової тростини. Смак залишається повним: молочний шоколад, карамель, м’яке тіло. Для вечірньої чашки.</p>', 'ru' => '<p>Кофеин удалён природным способом — этилацетатом из сахарного тростника. Вкус остаётся полным: молочный шоколад, карамель, мягкое тело. Для вечерней чашки.</p>'],
                'region' => ['uk' => 'Толіма', 'ru' => 'Толима'],
                'variety' => ['uk' => 'Кастільйо', 'ru' => 'Кастильо'],
                'altitude' => [1500, 1800], 'roast' => RoastLevel::Medium, 'sca' => 84.0, 'scales' => [2, 3, 4, 2],
                'categories' => ['mono'],
                'attributes' => ["{$country}:kolumbiia", "{$processing}:myta", "{$brew}:espreso", "{$brew}:french-pres", "{$flavor}:shokolad", "{$flavor}:karamel"],
                'variants' => [['COL-DEC-250', 250, 380], ['COL-DEC-500', 500, 720]],
            ],
            [
                'name' => ['uk' => 'Гватемала Антигуа', 'ru' => 'Гватемала Антигуа'],
                'slug' => ['uk' => 'hvatemala-antyhua', 'ru' => 'gvatemala-antigua'],
                'short' => ['uk' => 'Какао, спеції та коричневий цукор.', 'ru' => 'Какао, специи и коричневый сахар.'],
                'description' => ['uk' => '<p>Долина Антигуа оточена трьома вулканами: попіл збагачує ґрунт, а кава отримує глибокий шоколадний смак із пряними нотами.</p>', 'ru' => '<p>Долина Антигуа окружена тремя вулканами: пепел обогащает почву, а кофе получает глубокий шоколадный вкус с пряными нотами.</p>'],
                'region' => ['uk' => 'Антигуа', 'ru' => 'Антигуа'],
                'variety' => ['uk' => 'Бурбон', 'ru' => 'Бурбон'],
                'altitude' => [1500, 1700], 'roast' => RoastLevel::Medium, 'sca' => 85.0, 'scales' => [3, 4, 3, 3],
                'categories' => ['mono', 'espresso'],
                'attributes' => ["{$country}:hvatemala", "{$processing}:myta", "{$brew}:espreso", "{$brew}:french-pres", "{$flavor}:shokolad", "{$flavor}:spetsii", "{$flavor}:karamel"],
                'variants' => [['GTM-ANT-250', 250, 380], ['GTM-ANT-500', 500, 720], ['GTM-ANT-1000', 1000, 1350]],
            ],
            [
                'name' => ['uk' => 'Бразилія Серрадо', 'ru' => 'Бразилия Серрадо'],
                'slug' => ['uk' => 'braziliia-serrado', 'ru' => 'braziliya-serrado'],
                'short' => ['uk' => 'Молочний шоколад, фундук і низька кислотність.', 'ru' => 'Молочный шоколад, фундук и низкая кислотность.'],
                'description' => ['uk' => '<p>Класична бразильська кава натуральної обробки: м’яка, солодка, з горіховими нотами. Ідеальна основа для еспресо з молоком і кави в турці.</p>', 'ru' => '<p>Классический бразильский кофе натуральной обработки: мягкий, сладкий, с ореховыми нотами. Идеальная основа для эспрессо с молоком и кофе в турке.</p>'],
                'region' => ['uk' => 'Серрадо Мінейро', 'ru' => 'Серрадо Минейро'],
                'variety' => ['uk' => 'Мундо Ново, Катуаї', 'ru' => 'Мундо Ново, Катуаи'],
                'altitude' => [900, 1200], 'roast' => RoastLevel::MediumDark, 'sca' => 83.0, 'scales' => [1, 4, 3, 3],
                'categories' => ['mono', 'espresso', 'ground'],
                'attributes' => ["{$country}:braziliia", "{$processing}:naturalna", "{$brew}:espreso", "{$brew}:turka", "{$brew}:heizerna-kavovarka", "{$brew}:french-pres", "{$flavor}:shokolad", "{$flavor}:horikh"],
                'variants' => [['BRA-CER-250', 250, 310], ['BRA-CER-500', 500, 580], ['BRA-CER-1000', 1000, 1090]],
            ],
            [
                'name' => ['uk' => 'Бленд «Ранковий»', 'ru' => 'Бленд «Утренний»'],
                'slug' => ['uk' => 'blend-rankovyi', 'ru' => 'blend-utrennij'],
                'short' => ['uk' => 'Бразилія та Колумбія: шоколад, горіх і карамель для щоденної чашки.', 'ru' => 'Бразилия и Колумбия: шоколад, орех и карамель для ежедневной чашки.'],
                'description' => ['uk' => '<p>Наш найпопулярніший бленд для дому та офісу. Добре поводиться з молоком, не гірчить у турці та гейзерній кавоварці.</p>', 'ru' => '<p>Наш самый популярный бленд для дома и офиса. Хорошо ведёт себя с молоком, не горчит в турке и гейзерной кофеварке.</p>'],
                'roast' => RoastLevel::MediumDark, 'scales' => [2, 4, 3, 3], 'featured' => true,
                'categories' => ['blends', 'espresso', 'ground'],
                'attributes' => ["{$country}:braziliia", "{$country}:kolumbiia", "{$brew}:espreso", "{$brew}:turka", "{$brew}:heizerna-kavovarka", "{$flavor}:shokolad", "{$flavor}:horikh", "{$flavor}:karamel"],
                'variants' => [['BLD-MOR-250', 250, 290, 330], ['BLD-MOR-500', 500, 540], ['BLD-MOR-1000', 1000, 990]],
            ],
            [
                'name' => ['uk' => 'Бленд «Еспресо Класика»', 'ru' => 'Бленд «Эспрессо Классика»'],
                'slug' => ['uk' => 'blend-espreso-klasyka', 'ru' => 'blend-espresso-klassika'],
                'short' => ['uk' => 'Насичене еспресо з густою кремою: какао, спеції, темний шоколад.', 'ru' => 'Насыщенный эспрессо с густой кремой: какао, специи, тёмный шоколад.'],
                'description' => ['uk' => '<p>Бразилія, Гватемала та Індонезія в одній чашці. Щільне тіло й тривалий післясмак — для кавомашини та гейзерної кавоварки.</p>', 'ru' => '<p>Бразилия, Гватемала и Индонезия в одной чашке. Плотное тело и долгое послевкусие — для кофемашины и гейзерной кофеварки.</p>'],
                'roast' => RoastLevel::Dark, 'scales' => [1, 5, 2, 4],
                'categories' => ['blends', 'espresso'],
                'attributes' => ["{$country}:braziliia", "{$country}:hvatemala", "{$country}:indoneziia", "{$brew}:espreso", "{$brew}:heizerna-kavovarka", "{$flavor}:shokolad", "{$flavor}:spetsii"],
                'variants' => [['BLD-ESP-250', 250, 300], ['BLD-ESP-500', 500, 560], ['BLD-ESP-1000', 1000, 1040]],
            ],
            [
                'type' => ProductType::Drip,
                'name' => ['uk' => 'Дріп-кава Ефіопія, 10 шт', 'ru' => 'Дрип-кофе Эфиопия, 10 шт'],
                'slug' => ['uk' => 'drip-kava-efiopiia', 'ru' => 'drip-kofe-efiopiya'],
                'short' => ['uk' => '10 фільтр-пакетів по 12 г: квіти та цитрус без кавомолки.', 'ru' => '10 фильтр-пакетов по 12 г: цветы и цитрус без кофемолки.'],
                'description' => ['uk' => '<p>Розкрийте пакет, закріпіть на чашці й повільно залийте 180 мл води при 93 °C. Свіжа specialty-кава в дорозі, в офісі чи на природі.</p>', 'ru' => '<p>Откройте пакет, закрепите на чашке и медленно залейте 180 мл воды при 93 °C. Свежий specialty-кофе в дороге, в офисе или на природе.</p>'],
                'roast' => RoastLevel::Light, 'scales' => [4, 2, 4, 1],
                'categories' => ['drip'],
                'attributes' => ["{$country}:efiopiia", "{$flavor}:kvity", "{$flavor}:tsytrus"],
                'variants' => [['DRP-ETH-10', null, 260]],
            ],
            [
                'type' => ProductType::Accessory,
                'name' => ['uk' => 'Керамічний пуровер V60', 'ru' => 'Керамический пуровер V60'],
                'slug' => ['uk' => 'keramichnyi-puruver-v60', 'ru' => 'keramicheskij-purover-v60'],
                'short' => ['uk' => 'Воронка для заварювання фільтр-кави на 1–4 чашки.', 'ru' => 'Воронка для заваривания фильтр-кофе на 1–4 чашки.'],
                'description' => ['uk' => '<p>Конічна форма зі спіральними ребрами та великим отвором дає контроль над швидкістю проливу. Кераміка довго тримає тепло.</p>', 'ru' => '<p>Коническая форма со спиральными рёбрами и большим отверстием даёт контроль над скоростью пролива. Керамика долго держит тепло.</p>'],
                'featured' => true,
                'categories' => ['accessories'],
                'attributes' => ["{$brew}:filtr"],
                'variants' => [['ACC-V60-02', null, 650]],
            ],
            [
                'type' => ProductType::Accessory,
                'name' => ['uk' => 'Паперові фільтри для V60, 100 шт', 'ru' => 'Бумажные фильтры для V60, 100 шт'],
                'slug' => ['uk' => 'paperovi-filtry-v60', 'ru' => 'bumazhnye-filtry-v60'],
                'short' => ['uk' => 'Конічні фільтри розміру 02 без запаху паперу.', 'ru' => 'Конические фильтры размера 02 без запаха бумаги.'],
                'description' => ['uk' => '<p>Перед заварюванням промийте фільтр гарячою водою — це прогріє пуровер і прибере паперовий присмак.</p>', 'ru' => '<p>Перед завариванием промойте фильтр горячей водой — это прогреет пуровер и уберёт бумажный привкус.</p>'],
                'categories' => ['accessories'],
                'attributes' => ["{$brew}:filtr"],
                'variants' => [['ACC-FLT-100', null, 180]],
            ],
            ...$this->groceries(),
        ];
    }

    /**
     * Prices in hryvnias: [sku, grams or ml, price]; nutrition per 100 g / ml.
     *
     * @return list<array<string, mixed>>
     */
    private function groceries(): array
    {
        $country = ProductAttribute::COUNTRY;
        $dry = ['uk' => 'У сухому прохолодному місці', 'ru' => 'В сухом прохладном месте'];
        $chilled = ['uk' => 'При температурі від +2 до +6 °C', 'ru' => 'При температуре от +2 до +6 °C'];
        $milk = ['uk' => 'Містить молоко.', 'ru' => 'Содержит молоко.'];

        return [
            [
                'type' => ProductType::Grocery,
                'name' => ['uk' => 'Оливкова олія Extra Virgin', 'ru' => 'Оливковое масло Extra Virgin'],
                'brand' => 'frantoio-verde',
                'slug' => ['uk' => 'olyvkova-oliia-extra-virgin', 'ru' => 'olivkovoe-maslo-extra-virgin'],
                'short' => ['uk' => 'Нефільтрована олія першого холодного віджиму: трав’яний аромат і пікантна гірчинка.', 'ru' => 'Нефильтрованное масло первого холодного отжима: травяной аромат и пикантная горчинка.'],
                'description' => ['uk' => '<p>Олія з оливок раннього збору, віджата механічним способом без нагрівання. Додавайте в салати, пасту та до хліба — нагрівання приглушує аромат.</p>', 'ru' => '<p>Масло из оливок раннего сбора, отжатое механическим способом без нагрева. Добавляйте в салаты, пасту и к хлебу — нагрев приглушает аромат.</p>'],
                'unit' => Unit::Milliliter, 'packaging' => 450, 'featured' => true,
                'categories' => ['olive_oil'],
                'attributes' => ["{$country}:italiia"],
                'variants' => [['OIL-EVO-500', 500, 420], ['OIL-EVO-1000', 1000, 780]],
                'food' => [
                    'ingredients' => ['uk' => 'олія оливкова нерафінована вищої якості (extra virgin), отримана безпосередньо з оливок механічним способом.', 'ru' => 'масло оливковое нерафинированное высшего качества (extra virgin), полученное непосредственно из оливок механическим способом.'],
                    'nutrition' => ['energy_kj' => 3389, 'energy_kcal' => 824, 'fat' => 91.6, 'saturated_fat' => 13.1, 'carbohydrates' => 0, 'sugars' => 0, 'protein' => 0, 'salt' => 0],
                    'storage' => ['uk' => 'У темному прохолодному місці, подалі від джерел тепла', 'ru' => 'В тёмном прохладном месте, вдали от источников тепла'],
                    'shelf_life' => ['uk' => '18 місяців', 'ru' => '18 месяцев'],
                ],
            ],
            [
                'type' => ProductType::Grocery,
                'name' => ['uk' => 'Шоколад чорний 70% какао', 'ru' => 'Шоколад тёмный 70% какао'],
                'brand' => 'cacao-nero',
                'slug' => ['uk' => 'shokolad-chornyi-70', 'ru' => 'shokolad-temnyj-70'],
                'short' => ['uk' => 'Насичений смак какао з нотами червоних ягід і легкою гірчинкою.', 'ru' => 'Насыщенный вкус какао с нотами красных ягод и лёгкой горчинкой.'],
                'description' => ['uk' => '<p>Плитка з какао-бобів одного походження: щільна, з довгим післясмаком. Чудово пасує до чашки фільтр-кави чи еспресо.</p>', 'ru' => '<p>Плитка из какао-бобов одного происхождения: плотная, с долгим послевкусием. Отлично подходит к чашке фильтр-кофе или эспрессо.</p>'],
                'packaging' => 10, 'featured' => true,
                'categories' => ['sweets'],
                'variants' => [['CHO-DRK70-100', 100, 145]],
                'food' => [
                    'ingredients' => ['uk' => 'какао терте, цукор, какао-масло, емульгатор лецитин соєвий, натуральний екстракт ванілі. Какао-продукти не менше 70%.', 'ru' => 'какао тёртое, сахар, какао-масло, эмульгатор лецитин соевый, натуральный экстракт ванили. Какао-продукты не менее 70%.'],
                    'allergens' => ['uk' => 'Містить сою. Може містити сліди молока та горіхів.', 'ru' => 'Содержит сою. Может содержать следы молока и орехов.'],
                    'nutrition' => ['energy_kj' => 2400, 'energy_kcal' => 580, 'fat' => 43, 'saturated_fat' => 26, 'carbohydrates' => 33, 'sugars' => 28, 'protein' => 9, 'salt' => 0.02],
                    'storage' => ['uk' => 'У сухому місці при температурі від +15 до +20 °C', 'ru' => 'В сухом месте при температуре от +15 до +20 °C'],
                    'shelf_life' => ['uk' => '18 місяців', 'ru' => '18 месяцев'],
                ],
            ],
            [
                'type' => ProductType::Grocery,
                'name' => ['uk' => 'Пармезан, витримка 24 місяці', 'ru' => 'Пармезан, выдержка 24 месяца'],
                'brand' => 'latteria-emilia',
                'slug' => ['uk' => 'parmezan-vytrymka-24-misiatsi', 'ru' => 'parmezan-vyderzhka-24-mesyaca'],
                'short' => ['uk' => 'Твердий сир із зернистою текстурою та горіховим смаком.', 'ru' => 'Твёрдый сыр с зернистой текстурой и ореховым вкусом.'],
                'description' => ['uk' => '<p>Витриманий сир із коров’ячого молока: натріть на пасту й різото або подавайте шматочками з медом і грушею. Фасований шматок у вакуумній упаковці.</p>', 'ru' => '<p>Выдержанный сыр из коровьего молока: натрите на пасту и ризотто или подавайте кусочками с мёдом и грушей. Фасованный кусок в вакуумной упаковке.</p>'],
                'packaging' => 20, 'featured' => true,
                // Brought from the importer for the buyer: shows the "on order" flow.
                'availability' => Availability::OnOrder,
                'categories' => ['cheese'],
                'attributes' => ["{$country}:italiia"],
                'variants' => [['CHS-PRM-200', 200, 340]],
                'food' => [
                    'ingredients' => ['uk' => 'молоко коров’яче, сіль, сичужний фермент.', 'ru' => 'молоко коровье, соль, сычужный фермент.'],
                    'allergens' => $milk,
                    'nutrition' => ['energy_kj' => 1680, 'energy_kcal' => 402, 'fat' => 29, 'saturated_fat' => 19, 'carbohydrates' => 0, 'sugars' => 0, 'protein' => 33, 'salt' => 1.6],
                    'storage' => $chilled,
                    'shelf_life' => ['uk' => '6 місяців', 'ru' => '6 месяцев'],
                ],
            ],
            [
                'type' => ProductType::Grocery,
                'name' => ['uk' => 'Масло вершкове 82%', 'ru' => 'Масло сливочное 82%'],
                'brand' => 'halytska-ferma',
                'slug' => ['uk' => 'maslo-vershkove-82', 'ru' => 'maslo-slivochnoe-82'],
                'short' => ['uk' => 'Солодковершкове масло високої жирності — для випічки та бутербродів.', 'ru' => 'Сладкосливочное масло высокой жирности — для выпечки и бутербродов.'],
                'description' => ['uk' => '<p>Масло з пастеризованих вершків без рослинних жирів. Перед подачею дайте йому 10 хвилин постояти при кімнатній температурі.</p>', 'ru' => '<p>Масло из пастеризованных сливок без растительных жиров. Перед подачей дайте ему 10 минут постоять при комнатной температуре.</p>'],
                'packaging' => 10,
                'categories' => ['cheese'],
                'variants' => [['BUT-82-200', 200, 125]],
                'food' => [
                    'ingredients' => ['uk' => 'вершки пастеризовані.', 'ru' => 'сливки пастеризованные.'],
                    'allergens' => $milk,
                    'nutrition' => ['energy_kj' => 3061, 'energy_kcal' => 744, 'fat' => 82, 'saturated_fat' => 53, 'carbohydrates' => 0.8, 'sugars' => 0.8, 'protein' => 0.7, 'salt' => 0.02],
                    'storage' => $chilled,
                    'shelf_life' => ['uk' => '45 діб', 'ru' => '45 суток'],
                ],
            ],
            [
                'type' => ProductType::Grocery,
                'name' => ['uk' => 'Спагеті з твердих сортів пшениці', 'ru' => 'Спагетти из твёрдых сортов пшеницы'],
                'brand' => 'pastificio-toscano',
                'slug' => ['uk' => 'spaheti-z-tverdykh-sortiv-pshenytsi', 'ru' => 'spagetti-iz-tverdyh-sortov-pshenicy'],
                'short' => ['uk' => 'Бронзова матриця й повільне сушіння: шорсткі спагеті, які добре тримають соус.', 'ru' => 'Бронзовая матрица и медленная сушка: шероховатые спагетти, которые хорошо держат соус.'],
                'description' => ['uk' => '<p>Варіть 9–10 хвилин у підсоленій воді до стану al dente. Шорстка поверхня вбирає соус — від класичного помодоро до карбонари.</p>', 'ru' => '<p>Варите 9–10 минут в подсоленной воде до состояния al dente. Шероховатая поверхность впитывает соус — от классического помодоро до карбонары.</p>'],
                'packaging' => 20, 'featured' => true,
                'categories' => ['pasta'],
                'attributes' => ["{$country}:italiia"],
                'variants' => [['PAS-SPG-500', 500, 95]],
                'food' => [
                    'ingredients' => ['uk' => 'борошно з твердих сортів пшениці, вода.', 'ru' => 'мука из твёрдых сортов пшеницы, вода.'],
                    'allergens' => ['uk' => 'Містить глютен. Може містити сліди яєць і сої.', 'ru' => 'Содержит глютен. Может содержать следы яиц и сои.'],
                    'nutrition' => ['energy_kj' => 1521, 'energy_kcal' => 359, 'fat' => 1.5, 'saturated_fat' => 0.3, 'carbohydrates' => 71, 'sugars' => 3.5, 'protein' => 13, 'salt' => 0.01],
                    'storage' => $dry,
                    'shelf_life' => ['uk' => '24 місяці', 'ru' => '24 месяца'],
                ],
            ],
            [
                'type' => ProductType::Grocery,
                'name' => ['uk' => 'Рис для різото Арборіо', 'ru' => 'Рис для ризотто Арборио'],
                'brand' => 'pastificio-toscano',
                'slug' => ['uk' => 'rys-dlia-rizoto-arborio', 'ru' => 'ris-dlya-rizotto-arborio'],
                'short' => ['uk' => 'Крохмалистий італійський рис для кремового різото.', 'ru' => 'Крахмалистый итальянский рис для кремового ризотто.'],
                'description' => ['uk' => '<p>Великі зерна Арборіо поступово віддають крохмаль, і різото стає кремовим, а серцевина залишається пружною. Варіть 16–18 хвилин, поступово додаючи бульйон.</p>', 'ru' => '<p>Крупные зёрна Арборио постепенно отдают крахмал, и ризотто становится кремовым, а сердцевина остаётся упругой. Варите 16–18 минут, постепенно добавляя бульон.</p>'],
                'packaging' => 20,
                'categories' => ['pasta'],
                'attributes' => ["{$country}:italiia"],
                'variants' => [['RIC-ARB-1000', 1000, 160]],
                'food' => [
                    'ingredients' => ['uk' => 'рис шліфований сорту Арборіо.', 'ru' => 'рис шлифованный сорта Арборио.'],
                    'nutrition' => ['energy_kj' => 1490, 'energy_kcal' => 351, 'fat' => 0.6, 'saturated_fat' => 0.2, 'carbohydrates' => 78, 'sugars' => 0.3, 'protein' => 7.5, 'salt' => 0],
                    'storage' => $dry,
                    'shelf_life' => ['uk' => '18 місяців', 'ru' => '18 месяцев'],
                ],
            ],
            [
                'type' => ProductType::Grocery,
                'name' => ['uk' => 'Тунець в оливковій олії', 'ru' => 'Тунец в оливковом масле'],
                'brand' => 'mar-azul',
                'slug' => ['uk' => 'tunets-v-olyvkovii-olii', 'ru' => 'tunets-v-olivkovom-masle'],
                'short' => ['uk' => 'Ніжні шматочки філе тунця — для салатів, пасти й бутербродів.', 'ru' => 'Нежные кусочки филе тунца — для салатов, пасты и бутербродов.'],
                'description' => ['uk' => '<p>Філе жовтоперого тунця, консервоване в оливковій олії. Готовий до вживання: додайте до салату нісуаз або пасти з томатами.</p>', 'ru' => '<p>Филе желтопёрого тунца, консервированное в оливковом масле. Готов к употреблению: добавьте в салат нисуаз или пасту с томатами.</p>'],
                'packaging' => 40, 'featured' => true,
                'categories' => ['tuna'],
                'attributes' => ["{$country}:ispaniia"],
                'variants' => [['TUN-OIL-160', 160, 135]],
                'food' => [
                    'ingredients' => ['uk' => 'тунець жовтоперий (Thunnus albacares), олія оливкова, сіль.', 'ru' => 'тунец желтопёрый (Thunnus albacares), масло оливковое, соль.'],
                    'allergens' => ['uk' => 'Містить рибу.', 'ru' => 'Содержит рыбу.'],
                    'nutrition' => ['energy_kj' => 1000, 'energy_kcal' => 240, 'fat' => 16, 'saturated_fat' => 2.6, 'carbohydrates' => 0, 'sugars' => 0, 'protein' => 24, 'salt' => 1.1],
                    'storage' => ['uk' => 'При температурі від 0 до +25 °C. Відкриту банку — в холодильнику до 2 діб', 'ru' => 'При температуре от 0 до +25 °C. Открытую банку — в холодильнике до 2 суток'],
                    'shelf_life' => ['uk' => '4 роки', 'ru' => '4 года'],
                ],
            ],
            [
                'type' => ProductType::Grocery,
                'name' => ['uk' => 'Оливки Каламата без кісточки', 'ru' => 'Оливки Каламата без косточки'],
                'brand' => 'olympia-grove',
                'slug' => ['uk' => 'olyvky-kalamata-bez-kistochky', 'ru' => 'olivki-kalamata-bez-kostochki'],
                'short' => ['uk' => 'Грецькі оливки з винним ароматом і м’якою соковитою текстурою.', 'ru' => 'Греческие оливки с винным ароматом и мягкой сочной текстурой.'],
                'description' => ['uk' => '<p>Темно-фіолетові оливки сорту Каламата з Пелопоннесу, витримані в розсолі з винним оцтом. Для грецького салату, піци та закусок.</p>', 'ru' => '<p>Тёмно-фиолетовые оливки сорта Каламата с Пелопоннеса, выдержанные в рассоле с винным уксусом. Для греческого салата, пиццы и закусок.</p>'],
                'packaging' => 250,
                'categories' => ['olives'],
                'attributes' => ["{$country}:hretsiia"],
                'variants' => [['OLV-KAL-350', 350, 165]],
                'food' => [
                    'ingredients' => ['uk' => 'оливки Каламата, вода, сіль, винний оцет, регулятор кислотності кислота лимонна.', 'ru' => 'оливки Каламата, вода, соль, винный уксус, регулятор кислотности кислота лимонная.'],
                    'nutrition' => ['energy_kj' => 1020, 'energy_kcal' => 248, 'fat' => 26, 'saturated_fat' => 3.5, 'carbohydrates' => 1, 'sugars' => 0, 'protein' => 1.2, 'salt' => 3.5],
                    'storage' => ['uk' => 'До відкриття — при температурі до +25 °C, після — в холодильнику в розсолі до 7 діб', 'ru' => 'До вскрытия — при температуре до +25 °C, после — в холодильнике в рассоле до 7 суток'],
                    'shelf_life' => ['uk' => '24 місяці', 'ru' => '24 месяца'],
                ],
            ],
        ];
    }
}
