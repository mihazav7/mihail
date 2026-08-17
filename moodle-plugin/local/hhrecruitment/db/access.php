<?php
/**
 * Capability definitions for local_hhrecruitment.
 *
 * @package     local_hhrecruitment
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/hhrecruitment:manage' => [
        'riskbitmask'  => RISK_PERSONAL | RISK_CONFIG,
        'captype'      => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            'manager' => CAP_ALLOW,
        ],
    ],
];
