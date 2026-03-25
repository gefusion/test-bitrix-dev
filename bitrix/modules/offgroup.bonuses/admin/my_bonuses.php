<?php
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_admin_before.php");

use Bitrix\Main\Loader;
use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\UI\PageNavigation;
use Bitrix\Main\Type\DateTime;
use Offgroup\Bonuses\BonusTable;

global $USER;

if (!Loader::includeModule('offgroup.bonuses')) {
    ShowError('Модуль не установлен');
    require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_admin.php");
    return;
}

if (!$USER->IsAuthorized()) {
    $APPLICATION->AuthForm('Необходима авторизация');
}

$APPLICATION->SetTitle('Мои бонусы');

$gridId = 'bonuses_grid';
$gridOptions = new GridOptions($gridId);
$sorting = $gridOptions->GetSorting(['sort' => ['DATE_CREATE' => 'DESC']]);
$navParams = $gridOptions->GetNavParams();

$pageNavigation = new PageNavigation('bonuses');
$pageNavigation->allowAllRecords(false)
    ->setPageSize($navParams['nPageSize'])
    ->initFromUri();

// Только бонусы текущего пользователя
$query = BonusTable::getList([
    'filter' => ['EMPLOYEE_ID' => $USER->GetID()],
    'select' => [
        'ID',
        'DATE_CREATE',
        'AMOUNT',
        'REASON',
        'DEAL_ID',
        'EMPLOYEE_NAME' => 'EMPLOYEE.NAME',
        'EMPLOYEE_LAST_NAME' => 'EMPLOYEE.LAST_NAME',
    ],
    'order' => $sorting['sort'],
    'count_total' => true,
    'offset' => $pageNavigation->getOffset(),
    'limit' => $pageNavigation->getLimit()
]);

$bonuses = $query->fetchAll();
$pageNavigation->setRecordCount($query->getCount());

$rows = [];
foreach ($bonuses as $bonus) {
    $date = $bonus['DATE_CREATE'] instanceof DateTime
        ? $bonus['DATE_CREATE']->format('d.m.Y H:i')
        : $bonus['DATE_CREATE'];

    $employee = trim($bonus['EMPLOYEE_LAST_NAME'] . ' ' . $bonus['EMPLOYEE_NAME']);
    if (!$employee) {
        $employee = 'Сотрудник #' . $bonus['EMPLOYEE_ID'];
    }

    $rows[] = [
        'data' => [
            'EMPLOYEE' => $employee,
            'DATE_CREATE' => $date,
            'AMOUNT' => number_format($bonus['AMOUNT'], 2, '.', ' ') . ' руб.',
            'REASON' => $bonus['REASON'],
            'DEAL_ID' => $bonus['DEAL_ID']
                ? '<a href="/crm/deal/details/' . $bonus['DEAL_ID'] . '/">' . $bonus['DEAL_ID'] . '</a>'
                : ''
        ]
    ];
}

$columns = [
    ['id' => 'EMPLOYEE', 'name' => 'Сотрудник', 'sort' => 'EMPLOYEE_LAST_NAME', 'default' => true],
    ['id' => 'DATE_CREATE', 'name' => 'Дата начисления', 'sort' => 'DATE_CREATE', 'default' => true],
    ['id' => 'AMOUNT', 'name' => 'Сумма', 'sort' => 'AMOUNT', 'default' => true],
    ['id' => 'REASON', 'name' => 'Причина', 'default' => true],
    ['id' => 'DEAL_ID', 'name' => 'Сделка', 'default' => true],
];

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_admin_after.php");

$APPLICATION->IncludeComponent('bitrix:main.ui.grid', '', [
    'GRID_ID' => $gridId,
    'COLUMNS' => $columns,
    'ROWS' => $rows,
    'SHOW_ROW_CHECKBOXES' => false,
    'NAV_OBJECT' => $pageNavigation,
    'AJAX_MODE' => 'Y',
    'ALLOW_COLUMNS_SORT' => true,
    'SHOW_PAGINATION' => true,
    'SHOW_PAGESIZE' => true,
    'PAGE_SIZES' => [['NAME' => '20', 'VALUE' => '20'], ['NAME' => '50', 'VALUE' => '50']],
    'DEFAULT_PAGE_SIZE' => 20,
]);

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_admin.php");