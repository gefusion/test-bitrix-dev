<?php
namespace Offgroup\Bonuses;

use Bitrix\Main\Loader;
use Bitrix\Crm\DealTable;
use Bitrix\Main\Type\DateTime;

class EventHandlers
{
    // Добавление пункта в левое меню портала
    public static function buildLeftMenu(&$arResult)
    {
        $arResult[] = [
            'TEXT' => '🎁 Мои бонусы',
            'LINK' => '/bitrix/admin/offgroup_bonuses_my_bonuses.php',
            'ID' => 'menu_bonuses',
            'COUNTER' => 0,
            'COUNTER_ID' => 'bonuses_counter',
            'NEW_PAGE' => 'N',
        ];
    }

    // Начисление бонуса при закрытии сделки
    public static function handleDealClose($arFields)
    {
        $logFile = $_SERVER['DOCUMENT_ROOT'] . '/upload/handleDealClose.log';
        file_put_contents($logFile, date('Y-m-d H:i:s') . " Метод начисления запущен\n", FILE_APPEND);

        file_put_contents($logFile, "arFields:\n" . print_r($arFields,true), FILE_APPEND);

        // Только если статус сменился на WON
        if (!isset($arFields['STAGE_ID']) || $arFields['STAGE_ID'] !== 'WON') {
            return;
        }

        if (!Loader::includeModule('crm') || !Loader::includeModule('offgroup.bonuses')) {
            return;
        }

        $dealId = $arFields['ID'];
        $deal = $arFields;
        file_put_contents($logFile, "arFields:\n" . print_r($arFields,true), FILE_APPEND);
        if (!$deal || $deal['ASSIGNED_BY_ID'] <= 0 || $deal['OPPORTUNITY'] <= 0) {
            return;
        }

        // Проверим, не начислен ли уже бонус за эту сделку
        $exists = BonusTable::getList([
            'filter' => ['DEAL_ID' => $dealId],
            'select' => ['ID']
        ])->fetch();
        if ($exists) {
            return;
        }

        $bonus = round($deal['OPPORTUNITY'] * 0.01, 2); // 1%

        BonusTable::add([
            'EMPLOYEE_ID' => $deal['ASSIGNED_BY_ID'],
            'AMOUNT' => $bonus,
            'REASON' => 'Бонус за закрытую сделку №' . $dealId,
            'DATE_CREATE' => new DateTime(),
            'DEAL_ID' => $dealId
        ]);
    }
}