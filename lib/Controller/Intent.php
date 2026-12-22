<?php
/**
 * Incoming Intent
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\POS\Controller;

class Intent extends \OpenTHC\Controller\Base
{
	/**
	 *
	 */
	function __invoke($REQ, $RES, $ARG)
	{
		$data = [
			'Page' => [ 'title' => 'POS / Intent' ],
		];

		switch ($_GET['a']) {
			case 'delivery-auth':
				return $this->delivery_auth($RES);
				break;
			case 'vendor-view':
				$RES->getBody()->write( $this->render('intent/vendor-view.php', $data) );
				return $RES;
				break;
		}

		$RES->getBody()->write( $this->render('intent/main.php', $data) );
		return $RES;

	}

	/**
	 *
	 */
	function delivery_auth($RES)
	{
		$data = $this->data;

		// $sso_link = sprintf('/auth/open?r=/')

		// if (empty($_POST['contact-email'])) {
		// 	$RES->getBody()->write( $this->render('intent/delivery-auth-contact.php', $data) );
		//	return $RES;
		// }

		if ('auth-code' == $_POST['a']) {

			// \CSRF::verify($_POST['CSRF']);

			// Company Database
			$dbc_auth = _dbc('auth');
			$dsn = $dbc_auth->fetchOne('SELECT dsn FROM auth_company WHERE id = :c0', [ ':c0' => $_GET['c'] ]);
			if (empty($dsn)) {
				_exit_html_warn('<h1>Invalid Request [LCI-025]</h1>', 400);
			}

			// Contact Search by PIN
			$dbc = _dbc($dsn);
			$hash = md5(preg_replace('/[^\d]+/', '', $_POST['code']));
			$chk = $dbc->fetchRow('SELECT id, username FROM auth_contact WHERE username = :c1 AND passcode = :p1', [
				':c1' => $_SESSION['intent-delivery-username'],
				':p1' => $hash,
			]);
			if (empty($chk['id'])) {
				_exit_html_warn('<h1>Invalid Request [LCI-035]</h1>', 400);
			}
			// We should have a cookie, with encrypted stuff?
			// Some kind of ID because we need to have unique passcode Too

			// Long-Term Marking as Delivery Auth OK?
			if ($_COOKIE['pos-contact']) {
				// Do Something Smart?
			}

			$_SESSION['Company'] = [];
			$_SESSION['Contact'] = [];
			$_SESSION['License'] = [];

			$_SESSION['Company']['id'] = $_GET['c'];
			$_SESSION['License']['id'] = $_GET['l'];
			$_SESSION['Contact']['id'] = $chk['id'];

			// $tok = $dbc_auth->insert('auth_context_ticket', [
			// 	'id' => _random_hash(),
			// 	'meta' => json_encode([
			// 		'intent' => 'auth-open-delivery',
			// 		'company' => $_GET['c'],
			// 		'contact' => $chk['id'],
			// 	])
			// ]);

			return $RES->withRedirect(sprintf('/auth/init?_=%s&r=/delivery/live', $tok));

		}

		$RES->getBody()->write( $this->render('intent/delivery-auth.php', $data) );
		return $RES;

	}
}
