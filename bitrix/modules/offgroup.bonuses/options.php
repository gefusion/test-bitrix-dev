<?php
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\HttpApplication;
use Bitrix\Main\Loader;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Context;

Loc::loadMessages(__FILE__);

$module_id = 'offgroup.bonuses';

if (!Loader::includeModule($module_id)) {
    return;
}

$request = HttpApplication::getInstance()->getContext()->getRequest();

// =============================================
// 📋 ОПИСАНИЕ ВКЛАДОК
// =============================================
$aTabs = [
    // Вкладка 1: Основные настройки
        [
                'DIV' => 'edit1',
                'TAB' => '⚙️ Основные',
                'TITLE' => 'Основные настройки бонусной системы',
                'OPTIONS' => [
                        ['bonus_percent', 'Процент от сделки (%)', '1', ['text', 5]],
                        ['round_precision', 'Точность округления', '2', [
                                'selectbox',
                                [
                                        0 => '0 знаков (целые)',
                                        1 => '1 знак',
                                        2 => '2 знака',
                                        3 => '3 знака'
                                ]
                        ]],
                        ['currency', 'Валюта', 'RUB', ['text', 10]],
                        ['auto_calc_on_deal_close', 'Автоматически начислять при закрытии сделки', 'Y', ['checkbox']],
                ]
        ],

    // Вкладка 2: Расширенные настройки
        [
                'DIV' => 'edit2',
                'TAB' => '🔧 Расширенные',
                'TITLE' => 'Расширенные настройки',
                'OPTIONS' => [
                        ['bonus_min_amount', 'Минимальная сумма бонуса', '0', ['text', 10]],
                        ['bonus_max_amount', 'Максимальная сумма бонуса', '10000', ['text', 10]],
                        ['deal_stages', 'Стадии для начисления', 'WON', [
                                'multiselectbox',
                                [
                                        'WON' => 'Успешно завершена',
                                        'PREPARATION' => 'Подготовка',
                                        'EXECUTING' => 'Выполнение',
                                        'LOSE' => 'Проиграна'
                                ]
                        ]],
                ]
        ],

    // Вкладка 3: Уведомления
        [
                'DIV' => 'edit3',
                'TAB' => '📧 Уведомления',
                'TITLE' => 'Настройка уведомлений',
                'OPTIONS' => [
                        ['notify_on_bonus', 'Уведомлять сотрудника о начислении', 'Y', ['checkbox']],
                        ['notify_email', 'Email для копии уведомлений', '', ['text', 30]],
                        ['notify_template', 'Шаблон уведомления', 'Вам начислен бонус {BONUS} за сделку #{DEAL_ID}', ['textarea', 40, 3]],
                ]
        ],

    // Вкладка 4: Отладка
        [
                'DIV' => 'edit4',
                'TAB' => '🐛 Отладка',
                'TITLE' => 'Настройки отладки',
                'OPTIONS' => [
                        ['debug_mode', 'Режим отладки', 'N', ['checkbox']],
                        ['log_events', 'Логировать события', 'N', ['checkbox']],
                        ['log_file', 'Файл лога', '/upload/bonus_debug.log', ['text', 50]],
                ]
        ],

    // Вкладка 5: Права доступа (обязательно)
        [
                'DIV' => 'edit5',
                'TAB' => '👥 Права доступа',
                'TITLE' => 'Настройка прав доступа',
        ],
];

// =============================================
// 💾 СОХРАНЕНИЕ НАСТРОЕК
// =============================================
if ($request->isPost() && $request->getPost('save') && check_bitrix_sessid()) {
    foreach ($aTabs as $aTab) {
        if (isset($aTab['OPTIONS']) && is_array($aTab['OPTIONS'])) {
            __AdmSettingsSaveOptions($module_id, $aTab['OPTIONS']);
        }
    }

    // Дополнительная обработка мультиселекта
    if ($request->getPost('deal_stages') && is_array($request->getPost('deal_stages'))) {
        Option::set($module_id, 'deal_stages', implode(',', $request->getPost('deal_stages')));
    }
}

// =============================================
// 📊 ТЕКУЩАЯ СТАТИСТИКА
// =============================================
$stats = [
        'TOTAL_BONUSES' => 0,
        'TOTAL_EMPLOYEES' => 0,
        'LAST_BONUS' => null,
];

if (Loader::includeModule('offgroup.bonuses')) {
    $stats['TOTAL_BONUSES'] = \Offgroup\Bonuses\BonusTable::getCount();
    $stats['TOTAL_EMPLOYEES'] = \Offgroup\Bonuses\BonusTable::getCount([
            '!=EMPLOYEE_ID' => false
    ], ['EMPLOYEE_ID']);

    $last = \Offgroup\Bonuses\BonusTable::getList([
            'order' => ['DATE_CREATE' => 'DESC'],
            'limit' => 1,
            'select' => ['DATE_CREATE', 'AMOUNT']
    ])->fetch();

    if ($last) {
        $stats['LAST_BONUS'] = $last['AMOUNT'] . ' руб. (' . $last['DATE_CREATE']->format('d.m.Y H:i') . ')';
    }
}

// =============================================
// 🎨 ВЫВОД ФОРМЫ
// =============================================
$tabControl = new \CAdminTabControl('tabControl', $aTabs);
?>

    <style>
        .bonus-stats {
            background: #f5f9ff;
            border: 1px solid #c9e0f0;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .bonus-stat-item {
            flex: 1;
            min-width: 150px;
            padding: 10px;
            background: white;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .bonus-stat-label {
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .bonus-stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2a6d9a;
            margin-top: 5px;
        }
        .bonus-note {
            background: #fff8e7;
            border-left: 4px solid #f0a72f;
            padding: 10px 15px;
            margin: 20px 0;
            font-size: 13px;
        }
    </style>

    <form method="post" action="<?= $APPLICATION->GetCurPage() ?>?mid=<?= htmlspecialcharsbx($module_id) ?>&lang=<?= LANGUAGE_ID ?>">
        <?= bitrix_sessid_post() ?>

        <?php
        $tabControl->Begin();

        // =========================================
        // ВКЛАДКА 1: Основные
        // =========================================
        $tabControl->BeginNextTab();
        ?>

        <!-- Статистика (только для информации) -->
        <tr>
            <td colspan="2">
                <div class="bonus-stats">
                    <div class="bonus-stat-item">
                        <div class="bonus-stat-label">Всего начислено</div>
                        <div class="bonus-stat-value"><?= $stats['TOTAL_BONUSES'] ?></div>
                    </div>
                    <div class="bonus-stat-item">
                        <div class="bonus-stat-label">Сотрудников с бонусами</div>
                        <div class="bonus-stat-value"><?= $stats['TOTAL_EMPLOYEES'] ?></div>
                    </div>
                    <div class="bonus-stat-item">
                        <div class="bonus-stat-label">Последний бонус</div>
                        <div class="bonus-stat-value" style="font-size: 16px;"><?= $stats['LAST_BONUS'] ?: 'нет' ?></div>
                    </div>
                </div>
            </td>
        </tr>

        <?php
        __AdmSettingsDrawList($module_id, $aTabs[0]['OPTIONS']);

        // =========================================
        // ВКЛАДКА 2: Расширенные
        // =========================================
        $tabControl->BeginNextTab();

        // Текущее значение мультиселекта
        $selectedStages = explode(',', Option::get($module_id, 'deal_stages', 'WON'));
        ?>

        <tr>
            <td width="40%">Стадии для начисления:</td>
            <td width="60%">
                <select name="deal_stages[]" multiple size="4" style="width: 300px;">
                    <?php
                    $stages = [
                            'WON' => 'Успешно завершена',
                            'PREPARATION' => 'Подготовка',
                            'EXECUTING' => 'Выполнение',
                            'LOSE' => 'Проиграна',
                            'APOLOGY' => 'Отложена',
                    ];
                    foreach ($stages as $val => $label): ?>
                        <option value="<?= $val ?>" <?= in_array($val, $selectedStages) ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <br><small>Можно выбрать несколько (Ctrl+клик)</small>
            </td>
        </tr>

        <?php
        __AdmSettingsDrawList($module_id, $aTabs[1]['OPTIONS']);

        // =========================================
        // ВКЛАДКА 3: Уведомления
        // =========================================
        $tabControl->BeginNextTab();
        __AdmSettingsDrawList($module_id, $aTabs[2]['OPTIONS']);
        ?>

        <tr>
            <td colspan="2">
                <div class="bonus-note">
                    <b>📌 Доступные переменные для шаблона:</b><br>
                    {BONUS} - сумма бонуса<br>
                    {DEAL_ID} - ID сделки<br>
                    {DEAL_TITLE} - название сделки<br>
                    {EMPLOYEE_NAME} - имя сотрудника<br>
                    {DATE} - дата начисления
                </div>
            </td>
        </tr>

        <?php
        // =========================================
        // ВКЛАДКА 4: Отладка
        // =========================================
        $tabControl->BeginNextTab();
        __AdmSettingsDrawList($module_id, $aTabs[3]['OPTIONS']);
        ?>

        <tr>
            <td colspan="2">
                <div style="margin-top: 15px;">
                    <a href="/bitrix/admin/offgroup_bonuses_my_bonuses.php" class="adm-btn" target="_blank">📊 Перейти к списку бонусов</a>
                    &nbsp;&nbsp;
                    <a href="<?= $APPLICATION->GetCurPage() ?>?mid=<?= $module_id ?>&lang=<?= LANGUAGE_ID ?>&clear_log=Y" class="adm-btn">🗑️ Очистить лог</a>
                </div>
            </td>
        </tr>

        <?php
        // =========================================
        // ВКЛАДКА 5: Права доступа
        // =========================================
        $tabControl->BeginNextTab();
        require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/admin/group_rights.php');

        $tabControl->Buttons();
        ?>

        <input type="submit" name="save" value="<?= Loc::getMessage('MAIN_SAVE') ?>" class="adm-btn-save">
        <input type="reset" name="reset" value="<?= Loc::getMessage('MAIN_RESET') ?>">

        <?php
        $tabControl->End();
        ?>

    </form>

<?php
// =============================================
// 🧹 ОЧИСТКА ЛОГА
// =============================================
if ($request->get('clear_log') === 'Y') {
    $logFile = $_SERVER['DOCUMENT_ROOT'] . Option::get($module_id, 'log_file', '/upload/bonus_debug.log');
    if (file_exists($logFile)) {
        unlink($logFile);
        echo '<script>alert("Лог очищен"); window.location.href = "' . $APPLICATION->GetCurPage() . '?mid=' . $module_id . '&lang=' . LANGUAGE_ID . '";</script>';
    }
}