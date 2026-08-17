<?php
/**
 * Library functions for local_hhrecruitment.
 *
 * @package     local_hhrecruitment
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Add a "Recruitment pipeline" link to the primary navigation for users who can manage it.
 *
 * @param global_navigation $navigation
 */
function local_hhrecruitment_extend_navigation(global_navigation $navigation) {
    $context = context_system::instance();
    if (!has_capability('local/hhrecruitment:manage', $context)) {
        return;
    }

    $node = navigation_node::create(
        get_string('pipeline_title', 'local_hhrecruitment'),
        new moodle_url('/local/hhrecruitment/pipeline.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'hhrecruitmentpipeline',
        new pix_icon('i/report', '')
    );
    $navigation->add_node($node);
}

/**
 * Known pipeline stages, in order.
 *
 * @return array stage key => language string identifier
 */
function local_hhrecruitment_get_stages(): array {
    return [
        'sourced'     => 'stage_sourced',
        'screening'   => 'stage_screening',
        'hired'       => 'stage_hired',
        'onboarding'  => 'stage_onboarding',
        'training'    => 'stage_training',
        'adaptation'  => 'stage_adaptation',
        'completed'   => 'stage_completed',
    ];
}
