<?php
/**
 * Admin settings for the hh.ru recruitment integration.
 *
 * @package     local_hhrecruitment
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_hhrecruitment', get_string('pluginname', 'local_hhrecruitment'));
    $ADMIN->add('localplugins', $settings);

    $settings->add(new admin_setting_heading(
        'local_hhrecruitment/oauthheading',
        get_string('settings_oauthheading', 'local_hhrecruitment'),
        get_string('settings_oauthheading_desc', 'local_hhrecruitment')
    ));

    $settings->add(new admin_setting_configtext(
        'local_hhrecruitment/hh_client_id',
        get_string('settings_clientid', 'local_hhrecruitment'),
        '',
        '',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_hhrecruitment/hh_client_secret',
        get_string('settings_clientsecret', 'local_hhrecruitment'),
        '',
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_hhrecruitment/hh_redirect_uri',
        get_string('settings_redirecturi', 'local_hhrecruitment'),
        get_string('settings_redirecturi_desc', 'local_hhrecruitment'),
        (new moodle_url('/local/hhrecruitment/oauth_callback.php'))->out(false),
        PARAM_URL
    ));

    $settings->add(new admin_setting_heading(
        'local_hhrecruitment/pipelineheading',
        get_string('settings_pipelineheading', 'local_hhrecruitment'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_hhrecruitment/hh_vacancy_ids',
        get_string('settings_vacancyids', 'local_hhrecruitment'),
        get_string('settings_vacancyids_desc', 'local_hhrecruitment'),
        '',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configtext(
        'local_hhrecruitment/onboarding_courseid',
        get_string('settings_onboardingcourse', 'local_hhrecruitment'),
        get_string('settings_onboardingcourse_desc', 'local_hhrecruitment'),
        '',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_hhrecruitment/adaptation_courseid',
        get_string('settings_adaptationcourse', 'local_hhrecruitment'),
        get_string('settings_adaptationcourse_desc', 'local_hhrecruitment'),
        '',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_hhrecruitment/sync_stage_to_hh',
        get_string('settings_syncstagetohh', 'local_hhrecruitment'),
        get_string('settings_syncstagetohh_desc', 'local_hhrecruitment'),
        1
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_hhrecruitment/hh_stage_status_map',
        get_string('settings_stagestatusmap', 'local_hhrecruitment'),
        get_string('settings_stagestatusmap_desc', 'local_hhrecruitment'),
        '{}'
    ));

    // Read-only status of the OAuth connection, filled in once an admin completes the flow.
    $connected = !empty(get_config('local_hhrecruitment', 'hh_access_token'));
    $statusstring = $connected
        ? get_string('settings_status_connected', 'local_hhrecruitment')
        : get_string('settings_status_notconnected', 'local_hhrecruitment');
    $connecturl = new moodle_url('/local/hhrecruitment/oauth_start.php');
    $statusstring .= ' ' . \html_writer::link($connecturl, get_string('settings_connectlink', 'local_hhrecruitment'));
    $settings->add(new admin_setting_heading(
        'local_hhrecruitment/statusheading',
        get_string('settings_statusheading', 'local_hhrecruitment'),
        $statusstring
    ));
}
