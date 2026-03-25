<?php
namespace Offgroup\Bonuses;

use Bitrix\Main\Loader;
use Bitrix\Rest\RestException;

class Rest
{
    public static $allowedGroups = [12,];
    /**
     * Описание REST-методов модуля
     */
    public static function OnRestServiceBuildDescription()
    {
        return [
            'offgroup.bonuses' => [ // Название скоупа
                'offgroup.bonuses.gettotal' => [
                    'callback' => [__CLASS__, 'getTotal'],
                    'options' => [],
                    'params' => [
                        'employee_id' => [
                            'type' => 'int',
                            'required' => true
                        ]
                    ]
                ]
            ]
        ];
    }

    /**
     * Получение суммы бонусов сотрудника
     */
    public static function getTotal($params, $n, \CRestServer $server)
    {
        global $USER;
        if (!$USER->IsAdmin() && !in_array(12, self::$allowedGroups)) {
            throw new RestException('Доступ запрещен', 'ACCESS_DENIED');
        }

        $employeeId = (int)$params['employee_id'];
        if ($employeeId <= 0) {
            throw new RestException('Неверный ID сотрудника', 'INVALID_PARAM');
        }

        if (!Loader::includeModule('offgroup.bonuses')) {
            throw new RestException('Модуль бонусов не загружен', 'MODULE_NOT_FOUND');
        }

        $result = BonusTable::getList([
            'filter' => ['EMPLOYEE_ID' => $employeeId],
            'runtime' => [
                new \Bitrix\Main\Entity\ExpressionField('TOTAL', 'SUM(%s)', 'AMOUNT')
            ],
            'select' => ['TOTAL']
        ])->fetch();

        return [
            'total' => $result ? (float)$result['TOTAL'] : 0
        ];
    }
}