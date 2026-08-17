<?php
/**
 * Recruitment pipeline board: lists candidates synced from hh.ru and lets
 * an HR manager move them through sourced -> ... -> completed.
 *
 * @package local_hhrecruitment
 */

require(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/hhrecruitment:manage', $context);

$PAGE->set_url('/local/hhrecruitment/pipeline.php');
$PAGE->set_context($context);
$PAGE->set_title(get_string('pipeline_title', 'local_hhrecruitment'));
$PAGE->set_heading(get_string('pipeline_title', 'local_hhrecruitment'));
$PAGE->set_pagelayout('admin');

$action = optional_param('action', '', PARAM_ALPHA);

if ($action === 'sync') {
    require_sesskey();
    $manager = new \local_hhrecruitment\candidate_manager();
    $created = $manager->sync_all_vacancies();
    redirect($PAGE->url, get_string('pipeline_syncnow', 'local_hhrecruitment') . ": {$created}", 0);
} else if ($action === 'advance') {
    require_sesskey();
    $candidateid = required_param('id', PARAM_INT);
    $stage = required_param('stage', PARAM_ALPHANUMEXT);
    $manager = new \local_hhrecruitment\candidate_manager();
    $manager->advance_stage($candidateid, $stage);

    $stages = local_hhrecruitment_get_stages();
    $label = get_string($stages[$stage], 'local_hhrecruitment');
    redirect($PAGE->url, get_string('pipeline_stagechanged', 'local_hhrecruitment', $label), 0);
}

echo $OUTPUT->header();

$syncurl = new moodle_url('/local/hhrecruitment/pipeline.php', ['action' => 'sync', 'sesskey' => sesskey()]);
echo html_writer::div(
    html_writer::link($syncurl, get_string('pipeline_syncnow', 'local_hhrecruitment'), ['class' => 'btn btn-primary'])
);

$stages = local_hhrecruitment_get_stages();
$stagekeys = array_keys($stages);

$candidates = $DB->get_records('local_hhrecruitment_cand', null, 'timemodified DESC');

if (empty($candidates)) {
    echo $OUTPUT->notification(get_string('pipeline_nocandidates', 'local_hhrecruitment'), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('pipeline_col_candidate', 'local_hhrecruitment'),
        get_string('pipeline_col_vacancy', 'local_hhrecruitment'),
        get_string('pipeline_col_stage', 'local_hhrecruitment'),
        get_string('pipeline_col_updated', 'local_hhrecruitment'),
        get_string('pipeline_col_actions', 'local_hhrecruitment'),
    ];

    foreach ($candidates as $candidate) {
        $currentindex = array_search($candidate->stage, $stagekeys, true);
        $nextstage = ($currentindex !== false && isset($stagekeys[$currentindex + 1]))
            ? $stagekeys[$currentindex + 1]
            : null;

        $actions = '';
        if ($nextstage !== null) {
            $advanceurl = new moodle_url('/local/hhrecruitment/pipeline.php', [
                'action'  => 'advance',
                'id'      => $candidate->id,
                'stage'   => $nextstage,
                'sesskey' => sesskey(),
            ]);
            $label = get_string('pipeline_advance', 'local_hhrecruitment', get_string($stages[$nextstage], 'local_hhrecruitment'));
            $actions = html_writer::link($advanceurl, $label, ['class' => 'btn btn-secondary btn-sm']);
        }

        $candidatename = !empty($candidate->moodle_userid)
            ? html_writer::link(new moodle_url('/user/profile.php', ['id' => $candidate->moodle_userid]), s($candidate->fullname))
            : s($candidate->fullname);

        $table->data[] = [
            $candidatename,
            s($candidate->vacancy_id),
            get_string($stages[$candidate->stage] ?? $candidate->stage, 'local_hhrecruitment'),
            userdate($candidate->timemodified, get_string('strftimedatetimeshort', 'langconfig')),
            $actions,
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
