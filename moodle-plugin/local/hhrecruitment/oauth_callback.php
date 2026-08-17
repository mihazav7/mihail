<?php
/**
 * OAuth callback: hh.ru redirects here with ?code=... after the admin
 * approves the application. Exchanges the code for an access/refresh token
 * and stores it in plugin config.
 *
 * @package local_hhrecruitment
 */

require(__DIR__ . '/../../config.php');

require_login();
require_capability('local/hhrecruitment:manage', context_system::instance());

$code = required_param('code', PARAM_RAW_TRIMMED);

$PAGE->set_url('/local/hhrecruitment/oauth_callback.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('pluginname', 'local_hhrecruitment'));

$client = new \local_hhrecruitment\hh_client();
$client->exchange_code_for_token($code);

$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'local_hhrecruitment']);
redirect($settingsurl, get_string('settings_status_connected', 'local_hhrecruitment'), 0, \core\output\notification::NOTIFY_SUCCESS);
