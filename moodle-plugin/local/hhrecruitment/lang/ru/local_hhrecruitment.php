<?php
/**
 * Русские строки для local_hhrecruitment.
 *
 * @package     local_hhrecruitment
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Интеграция с hh.ru (подбор персонала)';
$string['hhrecruitment:manage'] = 'Управление воронкой «подбор — обучение — адаптация»';

$string['settings_oauthheading'] = 'Приложение hh.ru (OAuth)';
$string['settings_oauthheading_desc'] = 'Зарегистрируйте приложение на https://dev.hh.ru/admin и вставьте его данные сюда.';
$string['settings_clientid'] = 'Client ID';
$string['settings_clientsecret'] = 'Client secret';
$string['settings_redirecturi'] = 'Redirect URI';
$string['settings_redirecturi_desc'] = 'Должен точно совпадать с redirect URI, указанным в настройках приложения на dev.hh.ru.';
$string['settings_pipelineheading'] = 'Настройки воронки';
$string['settings_vacancyids'] = 'ID отслеживаемых вакансий';
$string['settings_vacancyids_desc'] = 'ID вакансий hh.ru через запятую, отклики по которым нужно синхронизировать.';
$string['settings_onboardingcourse'] = 'ID курса онбординга';
$string['settings_onboardingcourse_desc'] = 'Курс Moodle, на который зачисляется кандидат при переходе в статус «нанят».';
$string['settings_adaptationcourse'] = 'ID курса адаптации';
$string['settings_adaptationcourse_desc'] = 'Курс Moodle, на который зачисляется кандидат после завершения обучения.';
$string['settings_syncstagetohh'] = 'Синхронизировать этап обратно в hh.ru';
$string['settings_syncstagetohh_desc'] = 'При включении смена этапа кандидата также обновляет статус отклика на hh.ru.';
$string['settings_stagestatusmap'] = 'Соответствие этапов статусам hh.ru';
$string['settings_stagestatusmap_desc'] = 'JSON-объект, сопоставляющий внутренние этапы (hired, onboarding, training, adaptation, completed) ID статусов воронки найма вашего аккаунта hh.ru, например {"hired":"123","adaptation":"456"}. Статусы воронки индивидуальны для каждого работодателя — узнайте их ID в настройках hh.ru или через API перед заполнением.';
$string['settings_statusheading'] = 'Статус подключения';
$string['settings_status_connected'] = 'Подключено к hh.ru.';
$string['settings_status_notconnected'] = 'Подключение не выполнено. Сначала пройдите авторизацию OAuth.';
$string['settings_connectlink'] = '(пере)подключиться к hh.ru';

$string['pipeline_title'] = 'Воронка подбора';
$string['pipeline_nocandidates'] = 'Пока нет кандидатов. Они появятся автоматически после запуска синхронизации, либо запустите синхронизацию вручную ниже.';
$string['pipeline_col_candidate'] = 'Кандидат';
$string['pipeline_col_vacancy'] = 'Вакансия';
$string['pipeline_col_stage'] = 'Этап';
$string['pipeline_col_updated'] = 'Обновлено';
$string['pipeline_col_actions'] = 'Действия';
$string['pipeline_advance'] = 'Перевести на этап «{$a}»';
$string['pipeline_syncnow'] = 'Синхронизировать сейчас';
$string['pipeline_stagechanged'] = 'Кандидат переведён на этап: {$a}';

$string['stage_sourced'] = 'Отклик получен';
$string['stage_screening'] = 'Первичный отбор';
$string['stage_hired'] = 'Нанят';
$string['stage_onboarding'] = 'Онбординг';
$string['stage_training'] = 'Обучение';
$string['stage_adaptation'] = 'Адаптация';
$string['stage_completed'] = 'Завершено';

$string['task_sync_candidates'] = 'Синхронизация кандидатов с hh.ru';

$string['error_notconfigured'] = 'Интеграция с hh.ru настроена не полностью.';
$string['error_apirequest'] = 'Ошибка запроса к API hh.ru: {$a}';
