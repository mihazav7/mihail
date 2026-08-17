<?php
/**
 * English language strings for local_hhrecruitment.
 *
 * @package     local_hhrecruitment
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'hh.ru recruitment integration';
$string['hhrecruitment:manage'] = 'Manage the recruitment-to-adaptation pipeline';

$string['settings_oauthheading'] = 'hh.ru application (OAuth)';
$string['settings_oauthheading_desc'] = 'Register an application at https://dev.hh.ru/admin and paste its credentials here.';
$string['settings_clientid'] = 'Client ID';
$string['settings_clientsecret'] = 'Client secret';
$string['settings_redirecturi'] = 'Redirect URI';
$string['settings_redirecturi_desc'] = 'Must match the redirect URI configured for the application on dev.hh.ru exactly.';
$string['settings_pipelineheading'] = 'Pipeline configuration';
$string['settings_vacancyids'] = 'Tracked vacancy IDs';
$string['settings_vacancyids_desc'] = 'Comma-separated hh.ru vacancy IDs whose responses should be synced.';
$string['settings_onboardingcourse'] = 'Onboarding course ID';
$string['settings_onboardingcourse_desc'] = 'Moodle course a candidate is enrolled into once marked as hired.';
$string['settings_adaptationcourse'] = 'Adaptation course ID';
$string['settings_adaptationcourse_desc'] = 'Moodle course a candidate is enrolled into once training is complete.';
$string['settings_syncstagetohh'] = 'Sync stage changes back to hh.ru';
$string['settings_syncstagetohh_desc'] = 'When enabled, advancing a candidate\'s stage updates the negotiation state on hh.ru as well.';
$string['settings_stagestatusmap'] = 'Stage to hh.ru hiring status mapping';
$string['settings_stagestatusmap_desc'] = 'JSON object mapping internal stage keys (hired, onboarding, training, adaptation, completed) to your hh.ru employer hiring-status IDs, e.g. {"hired":"123","adaptation":"456"}. Hiring statuses are custom per hh.ru employer account; find their IDs in your hh.ru employer settings or via the API before filling this in.';
$string['settings_statusheading'] = 'Connection status';
$string['settings_status_connected'] = 'Connected to hh.ru.';
$string['settings_status_notconnected'] = 'Not connected yet. Complete the OAuth authorization flow first.';
$string['settings_connectlink'] = '(re)connect to hh.ru';

$string['pipeline_title'] = 'Recruitment pipeline';
$string['pipeline_nocandidates'] = 'No candidates yet. Candidates appear automatically once the sync task runs, or trigger a manual sync below.';
$string['pipeline_col_candidate'] = 'Candidate';
$string['pipeline_col_vacancy'] = 'Vacancy';
$string['pipeline_col_stage'] = 'Stage';
$string['pipeline_col_updated'] = 'Updated';
$string['pipeline_col_actions'] = 'Actions';
$string['pipeline_advance'] = 'Advance to {$a}';
$string['pipeline_syncnow'] = 'Sync now';
$string['pipeline_stagechanged'] = 'Candidate moved to stage: {$a}';

$string['stage_sourced'] = 'Sourced';
$string['stage_screening'] = 'Screening';
$string['stage_hired'] = 'Hired';
$string['stage_onboarding'] = 'Onboarding';
$string['stage_training'] = 'Training';
$string['stage_adaptation'] = 'Adaptation';
$string['stage_completed'] = 'Completed';

$string['task_sync_candidates'] = 'Sync candidates from hh.ru';

$string['error_notconfigured'] = 'hh.ru integration is not fully configured yet.';
$string['error_apirequest'] = 'hh.ru API request failed: {$a}';
