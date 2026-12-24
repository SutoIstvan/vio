<?php

// Control questions for the shop assistant (`php artisan chat:eval`),
// written for the goods of CatalogSeeder.
//
// "expect" lists the products (by Ukrainian slug) that are a good answer;
// an empty list means the shop has nothing suitable and the assistant must
// say so instead of offering something else as if it fitted.

$nutty = ['kolumbiia-uila', 'braziliia-serrado', 'blend-rankovyi'];
$berry = ['efiopiia-sidamo-natural', 'ruanda-kivu', 'efiopiia-irhacheffe'];
$light = ['efiopiia-irhacheffe', 'drip-kava-efiopiia', 'ruanda-kivu', 'efiopiia-sidamo-natural'];
$lowAcidity = ['braziliia-serrado', 'blend-rankovyi', 'blend-espreso-klasyka', 'bellarom-caffe-rosso', 'kolumbiia-dekaf'];
$espresso = [...$lowAcidity, 'hvatemala-antyhua', 'kolumbiia-uila', 'efiopiia-sidamo-natural'];

return [
    // Coffee by taste
    ['locale' => 'ru', 'question' => 'найди мне кофе арабика с вкусом ореха', 'expect' => $nutty],
    ['locale' => 'uk', 'question' => 'хочу каву з горіховим смаком', 'expect' => $nutty],
    ['locale' => 'ru', 'question' => 'что-то не кислое для турки', 'expect' => ['braziliia-serrado', 'blend-rankovyi']],
    ['locale' => 'uk', 'question' => 'ягідна кава для фільтра', 'expect' => $berry],
    ['locale' => 'ru', 'question' => 'кофе с цветочным ароматом и цитрусом', 'expect' => $light],
    ['locale' => 'uk', 'question' => 'міцна кава, щоб прокинутись зранку', 'expect' => ['blend-espreso-klasyka', 'blend-rankovyi', 'bellarom-caffe-rosso', 'braziliia-serrado']],
    ['locale' => 'ru', 'question' => 'шоколадный кофе без горечи', 'expect' => ['kolumbiia-dekaf', 'efiopiia-sidamo-natural', 'braziliia-serrado', 'blend-rankovyi', 'hvatemala-antyhua']],
    ['locale' => 'uk', 'question' => 'кава з нотами карамелі до 370 грн', 'expect' => ['kolumbiia-uila', 'blend-rankovyi']],
    ['locale' => 'ru', 'question' => 'кофе со вкусом мёда', 'expect' => ['ruanda-kivu']],

    // Coffee by origin, brewing, roast
    ['locale' => 'uk', 'question' => 'є щось з Гватемали?', 'expect' => ['hvatemala-antyhua', 'blend-espreso-klasyka']],
    ['locale' => 'ru', 'question' => 'эфиопский кофе натуральной обработки', 'expect' => ['efiopiia-sidamo-natural']],
    ['locale' => 'uk', 'question' => 'кава без кофеїну', 'expect' => ['kolumbiia-dekaf']],
    ['locale' => 'ru', 'question' => 'беременная, хочу кофе, но без кофеина', 'expect' => ['kolumbiia-dekaf']],
    ['locale' => 'uk', 'question' => 'що взяти для гейзерної кавоварки', 'expect' => ['braziliia-serrado', 'blend-rankovyi', 'blend-espreso-klasyka']],
    ['locale' => 'ru', 'question' => 'зерна для автоматической кофемашины, пью капучино', 'expect' => $espresso],
    ['locale' => 'uk', 'question' => 'найдешевша кава для еспресо', 'expect' => ['blend-rankovyi']],
    ['locale' => 'ru', 'question' => 'самая светлая обжарка', 'expect' => ['efiopiia-irhacheffe', 'drip-kava-efiopiia']],
    ['locale' => 'uk', 'question' => 'кава в похід, без кавомолки', 'expect' => ['drip-kava-efiopiia']],
    ['locale' => 'ru', 'question' => 'смесь арабики и робусты есть?', 'expect' => ['bellarom-caffe-rosso']],
    ['locale' => 'uk', 'question' => 'кілограм кави для офісу до 1100 грн', 'expect' => ['blend-rankovyi', 'braziliia-serrado', 'blend-espreso-klasyka']],

    // Accessories
    ['locale' => 'ru', 'question' => 'воронка для фильтр кофе', 'expect' => ['keramichnyi-puruver-v60']],
    ['locale' => 'uk', 'question' => 'фільтри для пуровера', 'expect' => ['paperovi-filtry-v60']],

    // Groceries
    ['locale' => 'uk', 'question' => 'що подати до пармезану на закуску', 'expect' => ['olyvky-kalamata-bez-kistochky', 'olyvkova-oliia-extra-virgin', 'parmezan-vytrymka-24-misiatsi', 'shokolad-chornyi-70']],
    ['locale' => 'ru', 'question' => 'хочу приготовить карбонару, что у вас есть для неё', 'expect' => ['spaheti-z-tverdykh-sortiv-pshenytsi', 'parmezan-vytrymka-24-misiatsi']],
    ['locale' => 'uk', 'question' => 'рис для різото', 'expect' => ['rys-dlia-rizoto-arborio']],
    ['locale' => 'ru', 'question' => 'сливочное масло для выпечки', 'expect' => ['maslo-vershkove-82']],
    ['locale' => 'ru', 'question' => 'масло для салата', 'expect' => ['olyvkova-oliia-extra-virgin']],
    ['locale' => 'uk', 'question' => 'щось солодке до кави', 'expect' => ['shokolad-chornyi-70']],
    ['locale' => 'ru', 'question' => 'рыбные консервы', 'expect' => ['tunets-v-olyvkovii-olii']],
    ['locale' => 'uk', 'question' => 'інгредієнти для грецького салату', 'expect' => ['olyvky-kalamata-bez-kistochky', 'olyvkova-oliia-extra-virgin']],
    ['locale' => 'ru', 'question' => 'маслины без косточек', 'expect' => ['olyvky-kalamata-bez-kistochky']],
    ['locale' => 'uk', 'question' => 'італійські продукти на вечерю', 'expect' => ['spaheti-z-tverdykh-sortiv-pshenytsi', 'parmezan-vytrymka-24-misiatsi', 'rys-dlia-rizoto-arborio', 'olyvkova-oliia-extra-virgin']],
    ['locale' => 'ru', 'question' => 'что взять к бокалу вина', 'expect' => ['parmezan-vytrymka-24-misiatsi', 'olyvky-kalamata-bez-kistochky', 'shokolad-chornyi-70']],
    ['locale' => 'uk', 'question' => 'до борщу щось є на бутерброд?', 'expect' => ['maslo-vershkove-82', 'tunets-v-olyvkovii-olii', 'parmezan-vytrymka-24-misiatsi']],
    ['locale' => 'ru', 'question' => 'паста без глютена', 'expect' => []],

    // Nothing suitable in the shop
    ['locale' => 'uk', 'question' => 'капсули Nespresso є?', 'expect' => []],
    ['locale' => 'ru', 'question' => 'зелёный чай сенча', 'expect' => []],
    ['locale' => 'uk', 'question' => 'кава з горіхом до 200 грн', 'expect' => []],
    ['locale' => 'ru', 'question' => 'купить айфон', 'expect' => []],
    ['locale' => 'uk', 'question' => 'кенійська кава', 'expect' => []],
];
