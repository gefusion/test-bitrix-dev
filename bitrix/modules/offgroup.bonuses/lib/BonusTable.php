<?php
namespace Offgroup\Bonuses;

use Bitrix\Main\Entity;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class BonusTable extends Entity\DataManager
{
    public static function getTableName()
    {
        return 'offgroup_bonuses';
    }

    public static function getMap()
    {
        return [
            new Entity\IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true,
                'title' => 'ID'
            ]),

            new Entity\IntegerField('EMPLOYEE_ID', [
                'required' => true,
                'title' => Loc::getMessage('OFFGROUP_BONUSES_EMPLOYEE_ID')
            ]),

            new Entity\ReferenceField(
                'EMPLOYEE',
                '\Bitrix\Main\UserTable',
                ['=this.EMPLOYEE_ID' => 'ref.ID']
            ),

            new Entity\DatetimeField('DATE_CREATE', [
                'required' => true,
                'default_value' => new DateTime(),
                'title' => Loc::getMessage('OFFGROUP_BONUSES_DATE_CREATE')
            ]),

            new Entity\FloatField('AMOUNT', [
                'required' => false,
                'title' => Loc::getMessage('OFFGROUP_BONUSES_AMOUNT')
            ]),

            new Entity\TextField('REASON', [
                'required' => false,
                'title' => Loc::getMessage('OFFGROUP_BONUSES_REASON')
            ]),

            new Entity\IntegerField('DEAL_ID', [
                'title' => Loc::getMessage('OFFGROUP_BONUSES_DEAL_ID')
            ])
        ];
    }
}