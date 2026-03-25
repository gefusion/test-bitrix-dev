<?php
class offgroup_bonuses extends CModule
{
    public $MODULE_ID = "offgroup.bonuses";
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME = "Система бонусов";
    public $MODULE_DESCRIPTION = "Начисление бонусов сотрудникам за закрытые сделки";

    public function __construct()
    {
        $arModuleVersion = [];
        include(__DIR__ . "/version.php");
        $this->MODULE_VERSION = $arModuleVersion["VERSION"];
        $this->MODULE_VERSION_DATE = $arModuleVersion["VERSION_DATE"];
    }

    public function DoInstall()
    {
        $this->InstallDB();
        $this->InstallEvents();
        $this->InstallFiles();
        \Bitrix\Main\ModuleManager::registerModule($this->MODULE_ID);
        return true;
    }

    public function DoUninstall()
    {
        $this->UnInstallDB();
        $this->UnInstallEvents();
        $this->UnInstallFiles();
        \Bitrix\Main\ModuleManager::unRegisterModule($this->MODULE_ID);
        return true;
    }

    public function InstallDB()
    {
        // Создаём таблицу через ORM
        \Bitrix\Main\Loader::includeModule($this->MODULE_ID);
        $connection = \Bitrix\Main\Application::getConnection();
        if (!$connection->isTableExists('offgroup_bonuses')) {
            $connection->queryExecute("
                CREATE TABLE IF NOT EXISTS `offgroup_bonuses` (
                    `ID` int(11) NOT NULL AUTO_INCREMENT,
                    `EMPLOYEE_ID` int(11) NOT NULL,
                    `DATE_CREATE` datetime NOT NULL,
                    `AMOUNT` decimal(10,2) NOT NULL DEFAULT '0.00',
                    `REASON` text NOT NULL,
                    `DEAL_ID` int(11) DEFAULT NULL,
                    PRIMARY KEY (`ID`),
                    KEY `ix_employee` (`EMPLOYEE_ID`),
                    KEY `ix_date` (`DATE_CREATE`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
        }
        return true;
    }

    public function UnInstallDB()
    {
        $connection = \Bitrix\Main\Application::getConnection();
        $connection->queryExecute("DROP TABLE IF EXISTS `offgroup_bonuses`");
        return true;
    }

    public function InstallEvents()
    {
        $eventManager = \Bitrix\Main\EventManager::getInstance();

        // Меню в левой панели
        $eventManager->registerEventHandler(
            'main',
            'OnBuildLeftMenu',
            $this->MODULE_ID,
            'Offgroup\Bonuses\EventHandlers',
            'buildLeftMenu'
        );

        // Автоначисление при закрытии сделки
        $eventManager->registerEventHandler(
            'crm',
            'OnBeforeCrmDealUpdate',
            $this->MODULE_ID,
            'Offgroup\Bonuses\EventHandlers',
            'handleDealClose'
        );

        // REST API
        $eventManager->registerEventHandler(
            'rest',
            'OnRestServiceBuildDescription',
            $this->MODULE_ID,
            'Offgroup\Bonuses\Rest',
            'OnRestServiceBuildDescription'
        );

        return true;
    }

    public function UnInstallEvents()
    {
        $eventManager = \Bitrix\Main\EventManager::getInstance();
        $eventManager->unRegisterEventHandler('main', 'OnBuildLeftMenu', $this->MODULE_ID, 'Offgroup\Bonuses\EventHandlers', 'buildLeftMenu');
        $eventManager->unRegisterEventHandler('crm', 'OnAfterCrmDealUpdate', $this->MODULE_ID, 'Offgroup\Bonuses\EventHandlers', 'handleDealClose');
        $eventManager->unRegisterEventHandler('rest', 'OnRestServiceBuildDescription', $this->MODULE_ID, 'Offgroup\Bonuses\Rest', 'OnRestServiceBuildDescription');
        return true;
    }

    public function InstallFiles()
    {
        // Копируем admin-файл
        CopyDirFiles(__DIR__ . '/admin', $_SERVER['DOCUMENT_ROOT'] . '/bitrix/admin/', true, true);
        return true;
    }

    public function UnInstallFiles()
    {
        DeleteDirFiles(__DIR__ . '/admin', $_SERVER['DOCUMENT_ROOT'] . '/bitrix/admin/');
        return true;
    }
}