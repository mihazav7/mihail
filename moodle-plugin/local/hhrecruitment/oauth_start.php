<?php
/**
 * Starts the hh.ru OAuth authorization flow: redirects the admin's browser
 * to hh.ru's consent screen. On approval, hh.ru redirects back to
 * oauth_callback.php with an authorization code.
 *
 * @package local_hhrecruitment
 */

require(__DIR__ . '/../../config.php');

require_login();
require_capability('local/hhrecruitment:manage', context_system::instance());

$client = new \local_hhrecruitment\hh_client();
redirect($client->get_authorize_url());
