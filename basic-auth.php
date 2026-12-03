<?php

/** Protect Adminer with HTTP Basic authentication (browser username/password prompt)
* @license https://www.apache.org/licenses/LICENSE-2.0 Apache License, Version 2.0
*/
class AdminerBasicAuth extends Adminer\Plugin {

	/**
	* @param string $username
	* @param string $password
	* @param string $realm text shown in the browser prompt
	*/
	function __construct($username, $password, $realm = 'Adminer') {
		$user = $_SERVER['PHP_AUTH_USER'] ?? null;
		$pass = $_SERVER['PHP_AUTH_PW'] ?? null;
		// PHP-FPM/CGI does not fill PHP_AUTH_* unless the server forwards the Authorization header
		$header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
		if ($user === null && stripos($header, 'Basic ') === 0) {
			list($user, $pass) = explode(':', (string) base64_decode(substr($header, 6)), 2) + array(null, null);
		}
		if (!hash_equals($username, (string) $user) | !hash_equals($password, (string) $pass)) {
			header('WWW-Authenticate: Basic realm="' . addcslashes($realm, '"\\') . '", charset="UTF-8"');
			http_response_code(401);
			exit('Authentication required.');
		}
	}
}
