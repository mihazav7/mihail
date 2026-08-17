<?php
namespace local_hhrecruitment;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/filelib.php');

/**
 * Thin client for the parts of the hh.ru API this plugin needs:
 * OAuth2 authorization-code flow, reading employer responses (negotiations)
 * for a vacancy, and (best-effort) pushing stage changes back to hh.ru.
 *
 * Endpoint paths for OAuth and for reading negotiations follow the publicly
 * documented, stable hh.ru API (https://github.com/hhru/api,
 * https://api.hh.ru/openapi/redoc). The single endpoint used to push a
 * hiring-funnel status back to hh.ru ({@see update_negotiation_state()}) is
 * marked explicitly: hh.ru has changed employer hiring-stage endpoints over
 * time, so verify it against the current OpenAPI spec before relying on it
 * in production.
 *
 * @package local_hhrecruitment
 */
class hh_client {

    /** @var string OAuth authorize endpoint. */
    const AUTHORIZE_URL = 'https://hh.ru/oauth/authorize';

    /** @var string OAuth token endpoint (also used for refresh). */
    const TOKEN_URL = 'https://hh.ru/oauth/token';

    /** @var string API base URL. */
    const API_BASE = 'https://api.hh.ru';

    /**
     * Build the URL the site admin must open in a browser to authorize
     * this application against their hh.ru employer account.
     *
     * @return string
     */
    public function get_authorize_url(): string {
        $params = [
            'response_type' => 'code',
            'client_id'     => get_config('local_hhrecruitment', 'hh_client_id'),
            'redirect_uri'  => get_config('local_hhrecruitment', 'hh_redirect_uri'),
        ];
        return self::AUTHORIZE_URL . '?' . http_build_query($params);
    }

    /**
     * Exchange an OAuth authorization code for an access/refresh token pair
     * and persist it in plugin config.
     *
     * @param string $code
     * @throws \moodle_exception
     */
    public function exchange_code_for_token(string $code): void {
        $params = [
            'grant_type'    => 'authorization_code',
            'client_id'     => get_config('local_hhrecruitment', 'hh_client_id'),
            'client_secret' => get_config('local_hhrecruitment', 'hh_client_secret'),
            'code'          => $code,
            'redirect_uri'  => get_config('local_hhrecruitment', 'hh_redirect_uri'),
        ];
        $token = $this->post_token_request($params);
        $this->store_token($token);
    }

    /**
     * Refresh the stored access token using the stored refresh token.
     *
     * @throws \moodle_exception
     */
    public function refresh_token(): void {
        $refreshtoken = get_config('local_hhrecruitment', 'hh_refresh_token');
        if (empty($refreshtoken)) {
            throw new \moodle_exception('error_notconfigured', 'local_hhrecruitment');
        }
        $params = [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $refreshtoken,
        ];
        $token = $this->post_token_request($params);
        $this->store_token($token);
    }

    /**
     * List employer negotiations (candidate responses/invitations) for a vacancy.
     *
     * @param string $vacancyid hh.ru vacancy id
     * @return array decoded "items" from the negotiations collection
     */
    public function get_negotiations(string $vacancyid): array {
        $result = $this->api_get('/negotiations', ['vacancy_id' => $vacancyid, 'order_by' => 'created_at']);
        return $result['items'] ?? [];
    }

    /**
     * Fetch a single resume by id, as attached to a candidate response.
     *
     * @param string $resumeid
     * @return array
     */
    public function get_resume(string $resumeid): array {
        return $this->api_get('/resumes/' . rawurlencode($resumeid));
    }

    /**
     * Best-effort push of a pipeline stage change back to hh.ru as an
     * employer hiring-funnel status update.
     *
     * NOTE: verify this endpoint against https://api.hh.ru/openapi/redoc
     * for your account/API version before relying on it — hh.ru's employer
     * hiring-stage endpoints have changed over time and this plugin does not
     * assume a specific one is guaranteed stable.
     *
     * @param string $negotiationid
     * @param string $hiringstatusid hh.ru-side status identifier
     * @return bool true on success, false if the request failed (logged, not thrown)
     */
    public function update_negotiation_state(string $negotiationid, string $hiringstatusid): bool {
        try {
            $this->api_request(
                'PUT',
                '/negotiations/' . rawurlencode($negotiationid) . '/hiring_status',
                ['hiring_status_id' => $hiringstatusid]
            );
            return true;
        } catch (\moodle_exception $e) {
            debugging('local_hhrecruitment: failed to sync stage to hh.ru: ' . $e->getMessage(), DEBUG_NORMAL);
            return false;
        }
    }

    /**
     * Perform an authenticated GET against the hh.ru API.
     *
     * @param string $path
     * @param array $query
     * @return array decoded JSON body
     */
    private function api_get(string $path, array $query = []): array {
        return $this->api_request('GET', $path, $query);
    }

    /**
     * Perform an authenticated request against the hh.ru API, retrying once
     * after a token refresh on a 403 (expired token).
     *
     * @param string $method GET|POST|PUT
     * @param string $path
     * @param array $params query params for GET, body for POST/PUT
     * @param bool $retried internal flag to prevent infinite retry loops
     * @return array decoded JSON body
     * @throws \moodle_exception
     */
    private function api_request(string $method, string $path, array $params = [], bool $retried = false): array {
        $accesstoken = get_config('local_hhrecruitment', 'hh_access_token');
        if (empty($accesstoken)) {
            throw new \moodle_exception('error_notconfigured', 'local_hhrecruitment');
        }

        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . $accesstoken,
            'User-Agent: recruitment-training-platform/0.1 (local_hhrecruitment Moodle plugin)',
        ]);

        $url = self::API_BASE . $path;
        if ($method === 'GET' && !empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        switch ($method) {
            case 'GET':
                $response = $curl->get($url);
                break;
            case 'PUT':
                $curl->setHeader('Content-Type: application/json');
                $response = $curl->put($url, json_encode($params));
                break;
            case 'POST':
                $curl->setHeader('Content-Type: application/json');
                $response = $curl->post($url, json_encode($params));
                break;
            default:
                throw new \coding_exception('Unsupported HTTP method: ' . $method);
        }

        $httpcode = $curl->get_info()['http_code'] ?? 0;

        if ($httpcode === 403 && !$retried) {
            // Access token likely expired; refresh once and retry.
            $this->refresh_token();
            return $this->api_request($method, $path, $params, true);
        }

        if ($httpcode < 200 || $httpcode >= 300) {
            throw new \moodle_exception('error_apirequest', 'local_hhrecruitment', '', "$method $path -> HTTP $httpcode: $response");
        }

        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * POST to the OAuth token endpoint (used for both code exchange and refresh).
     *
     * @param array $params
     * @return array decoded token response (access_token, refresh_token, expires_in)
     * @throws \moodle_exception
     */
    private function post_token_request(array $params): array {
        $curl = new \curl();
        $response = $curl->post(self::TOKEN_URL, $params);
        $httpcode = $curl->get_info()['http_code'] ?? 0;

        if ($httpcode < 200 || $httpcode >= 300) {
            throw new \moodle_exception('error_apirequest', 'local_hhrecruitment', '', "oauth/token -> HTTP $httpcode: $response");
        }

        $decoded = json_decode($response, true);
        if (empty($decoded['access_token'])) {
            throw new \moodle_exception('error_apirequest', 'local_hhrecruitment', '', 'oauth/token response missing access_token');
        }
        return $decoded;
    }

    /**
     * Persist a token response into plugin config.
     *
     * @param array $token
     */
    private function store_token(array $token): void {
        set_config('hh_access_token', $token['access_token'], 'local_hhrecruitment');
        if (!empty($token['refresh_token'])) {
            set_config('hh_refresh_token', $token['refresh_token'], 'local_hhrecruitment');
        }
        if (!empty($token['expires_in'])) {
            set_config('hh_token_expires', time() + (int) $token['expires_in'], 'local_hhrecruitment');
        }
    }
}
