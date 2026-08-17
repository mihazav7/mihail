<?php
namespace local_hhrecruitment;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/enrollib.php');

/**
 * Moves candidates through the "sourced -> screening -> hired -> onboarding
 * -> training -> adaptation -> completed" pipeline, bridging hh.ru responses
 * and Moodle user accounts / course enrolments.
 *
 * @package local_hhrecruitment
 */
class candidate_manager {

    /** @var hh_client */
    private $client;

    public function __construct(?hh_client $client = null) {
        $this->client = $client ?? new hh_client();
    }

    /**
     * Sync all vacancies configured in plugin settings.
     *
     * @return int number of new candidates created
     */
    public function sync_all_vacancies(): int {
        $vacancyids = array_filter(array_map(
            'trim',
            explode(',', (string) get_config('local_hhrecruitment', 'hh_vacancy_ids'))
        ));

        $created = 0;
        foreach ($vacancyids as $vacancyid) {
            $created += $this->sync_vacancy($vacancyid);
        }
        return $created;
    }

    /**
     * Pull negotiations (responses) for a single vacancy and create any
     * candidates not already tracked.
     *
     * @param string $vacancyid
     * @return int number of new candidates created
     */
    public function sync_vacancy(string $vacancyid): int {
        global $DB;

        $negotiations = $this->client->get_negotiations($vacancyid);
        $created = 0;

        foreach ($negotiations as $negotiation) {
            $negotiationid = (string) ($negotiation['id'] ?? '');
            if ($negotiationid === '') {
                continue;
            }
            if ($DB->record_exists('local_hhrecruitment_cand', ['hh_negotiation_id' => $negotiationid])) {
                continue;
            }

            $this->create_candidate($vacancyid, $negotiation);
            $created++;
        }

        return $created;
    }

    /**
     * Create a tracked candidate record (and Moodle user account) from a
     * single hh.ru negotiation item.
     *
     * @param string $vacancyid
     * @param array $negotiation raw negotiation item from the hh.ru API
     * @return int id of the new local_hhrecruitment_cand record
     */
    private function create_candidate(string $vacancyid, array $negotiation): int {
        global $DB;

        $resume = $negotiation['resume'] ?? [];
        $firstname = trim((string) ($resume['first_name'] ?? ''));
        $lastname = trim((string) ($resume['last_name'] ?? ''));
        $fullname = trim($firstname . ' ' . $lastname);
        if ($fullname === '') {
            $fullname = 'hh.ru candidate #' . ($negotiation['id'] ?? '');
        }
        $email = trim((string) ($negotiation['resume']['email'] ?? $negotiation['email'] ?? ''));
        $phone = trim((string) ($resume['phone'] ?? ''));

        $userid = $email !== '' ? $this->get_or_create_user($firstname, $lastname, $email) : null;

        $now = time();
        $record = (object) [
            'hh_negotiation_id' => (string) $negotiation['id'],
            'hh_resume_id'      => (string) ($resume['id'] ?? ''),
            'vacancy_id'        => $vacancyid,
            'moodle_userid'     => $userid,
            'fullname'          => $fullname,
            'email'             => $email,
            'phone'             => $phone,
            'stage'             => 'sourced',
            'timecreated'       => $now,
            'timemodified'      => $now,
        ];

        return $DB->insert_record('local_hhrecruitment_cand', $record);
    }

    /**
     * Find an existing Moodle user by email, or create a new manual-auth
     * account for the candidate.
     *
     * @param string $firstname
     * @param string $lastname
     * @param string $email
     * @return int Moodle user id
     */
    private function get_or_create_user(string $firstname, string $lastname, string $email): int {
        global $CFG, $DB;

        $existing = $DB->get_record('user', ['email' => $email, 'deleted' => 0], 'id');
        if ($existing) {
            return (int) $existing->id;
        }

        require_once($CFG->dirroot . '/lib/moodlelib.php');

        $user = new \stdClass();
        $user->auth = 'manual';
        $user->confirmed = 1;
        $user->mnethostid = $CFG->mnet_localhost_id;
        $user->username = $this->generate_unique_username($firstname, $lastname, $email);
        $user->firstname = $firstname !== '' ? $firstname : 'Candidate';
        $user->lastname = $lastname !== '' ? $lastname : $email;
        $user->email = $email;
        $user->password = generate_password(12);
        $user->lang = 'ru';

        return (int) user_create_user($user, false, false);
    }

    /**
     * Build a unique Moodle username for a new candidate account.
     */
    private function generate_unique_username(string $firstname, string $lastname, string $email): string {
        global $DB;

        $base = \core_text::strtolower(preg_replace('/[^a-z0-9]+/i', '.', $firstname . '.' . $lastname));
        $base = trim($base, '.');
        if ($base === '') {
            $base = \core_text::strtolower(preg_replace('/[^a-z0-9]+/i', '.', strstr($email, '@', true) ?: $email));
        }

        $username = $base;
        $suffix = 1;
        while ($DB->record_exists('user', ['username' => $username, 'mnethostid' => 1])) {
            $username = $base . $suffix;
            $suffix++;
        }
        return $username;
    }

    /**
     * Advance a candidate to a new pipeline stage: updates the local record,
     * enrols into the onboarding/adaptation course when relevant, and
     * (optionally) pushes the change back to hh.ru.
     *
     * @param int $candidateid
     * @param string $newstage one of local_hhrecruitment_get_stages() keys
     */
    public function advance_stage(int $candidateid, string $newstage): void {
        global $DB;

        $stages = \local_hhrecruitment_get_stages();
        if (!array_key_exists($newstage, $stages)) {
            throw new \coding_exception('Unknown pipeline stage: ' . $newstage);
        }

        $candidate = $DB->get_record('local_hhrecruitment_cand', ['id' => $candidateid], '*', MUST_EXIST);

        $DB->update_record('local_hhrecruitment_cand', (object) [
            'id'           => $candidateid,
            'stage'        => $newstage,
            'timemodified' => time(),
        ]);

        if ($candidate->moodle_userid) {
            if ($newstage === 'hired') {
                $this->enrol_candidate((int) $candidate->moodle_userid, 'onboarding_courseid');
            } else if ($newstage === 'adaptation') {
                $this->enrol_candidate((int) $candidate->moodle_userid, 'adaptation_courseid');
            }
        }

        if ($candidate->hh_negotiation_id && get_config('local_hhrecruitment', 'sync_stage_to_hh')) {
            $this->push_stage_to_hh($candidate->hh_negotiation_id, $newstage);
        }
    }

    /**
     * Enrol a user into the course configured under the given setting name,
     * using the site's default student role.
     *
     * @param int $userid
     * @param string $courseidsetting 'onboarding_courseid' or 'adaptation_courseid'
     */
    private function enrol_candidate(int $userid, string $courseidsetting): void {
        $courseid = (int) get_config('local_hhrecruitment', $courseidsetting);
        if ($courseid <= 0) {
            return;
        }

        $studentroleid = 5; // Standard Moodle "student" archetype role id.
        enrol_try_internal_enrol($courseid, $userid, $studentroleid);
    }

    /**
     * Look up the configured hh.ru hiring-status id for a stage and push it,
     * silently skipping stages with no configured mapping.
     *
     * @param string $negotiationid
     * @param string $stage
     */
    private function push_stage_to_hh(string $negotiationid, string $stage): void {
        $map = json_decode((string) get_config('local_hhrecruitment', 'hh_stage_status_map'), true);
        if (!is_array($map) || empty($map[$stage])) {
            return;
        }
        $this->client->update_negotiation_state($negotiationid, (string) $map[$stage]);
    }
}
