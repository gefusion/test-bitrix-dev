<?php
use Bitrix\Main\Loader;

if (!Loader::includeModule('offgroup.bonuses')) {
    return [];
}

global $USER;

// Получаем ID текущего пользователя
$userId = $USER->GetID();

return [
    [
        'parent_menu' => 'global_menu_services',
        'sort' => 100,
        'text' => 'Бонусы сотрудников',
        'title' => 'Управление бонусами',
        'icon' => 'rating_menu_icon',
        'page_icon' => 'rating_page_icon',
        'items_id' => 'menu_offgroup_bonuses',
        'items' => [
            [
                'text' => 'Мои бонусы',
                'title' => 'Просмотр моих бонусов',
                'url' => 'offgroup_bonuses_my_bonuses.php',
                'more_url' => []
            ]
        ]
    ]
];