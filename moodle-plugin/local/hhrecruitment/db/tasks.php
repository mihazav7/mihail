<?php
/**
 * Scheduled task definitions for local_hhrecruitment.
 *
 * @package     local_hhrecruitment
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'local_hhrecruitment\task\sync_candidates',
        'blocking'  => 0,
        'minute'    => '*/15',
        'hour'      => '*',
        'day'       => '*',
        'dayofweek' => '*',
        'month'     => '*',
    ],
];
