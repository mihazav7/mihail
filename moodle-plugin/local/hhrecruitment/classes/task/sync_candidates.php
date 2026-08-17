<?php
namespace local_hhrecruitment\task;

defined('MOODLE_INTERNAL') || die();

use local_hhrecruitment\candidate_manager;

/**
 * Scheduled task: pull new responses for configured hh.ru vacancies and
 * create candidate records in the pipeline.
 *
 * @package local_hhrecruitment
 */
class sync_candidates extends \core\task\scheduled_task {

    public function get_name(): string {
        return get_string('task_sync_candidates', 'local_hhrecruitment');
    }

    public function execute(): void {
        if (empty(get_config('local_hhrecruitment', 'hh_access_token'))) {
            mtrace('local_hhrecruitment: skipping sync, hh.ru is not connected yet.');
            return;
        }

        $manager = new candidate_manager();
        $created = $manager->sync_all_vacancies();
        mtrace("local_hhrecruitment: sync complete, {$created} new candidate(s) created.");
    }
}
