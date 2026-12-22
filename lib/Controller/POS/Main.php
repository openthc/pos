<?php
/**
 * POS Main
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\POS\Controller\POS;

use Edoceo\Radix\Session;
use Edoceo\Radix\ULID;

use OpenTHC\Contact;

class Main extends \OpenTHC\Controller\Base
{
	/**
	 *
	 */
	function __invoke($REQ, $RES, $ARG)
	{
		$dbc = $this->_container->DB;

		$sql = <<<SQL
		SELECT count(id)
		FROM inventory_full
		WHERE license_id = :l0
			AND stat = 200
			AND qty > 0
			AND sell IS NOT NULL
			AND sell > 0
		SQL;
		$arg = [
			':l0' => $_SESSION['License']['id']
		];
		$chk = $dbc->fetchOne($sql, $arg);
		if (empty($chk)) {
			_exit_html_fail('<h1>Inventory Lots need to be present and priced for the POS to operate [CPH-020]</h1>', 501);
		}

		if (empty($_SESSION['pos-terminal-id'])) {
			$_SESSION['pos-terminal-id'] = ULID::create();
		}

		if (empty($_SESSION['pos-terminal-contact'])) {
			$data = [];
			$data['Page'] = [ 'title' => 'POS / Terminal Authentication'];

			$contact_select_list = [];
			$sql = <<<SQL
			SELECT id, fullname
			FROM contact
			WHERE type IN ('root', 'EMPLOYEE')
			AND stat = 200
			-- AND ...
			ORDER BY fullname
			SQL;
			$data['seller_contact_list'] = $dbc->fetchAll($sql);

			$RES->getBody()->write( $this->render('pos/open.php', $data) );
			return $RES;

		}

		// Page Data
		$data = [];
		$data['Page'] = [];
		$data['Page']['title'] = sprintf('POS / %s <code>%s</code>', $_SESSION['License']['name'], $_SESSION['License']['code']);

		$Cart = new \OpenTHC\POS\Cart($this->_container->Redis, $_GET['cart']);

		$data['cart'] = $Cart;

		if (empty($Cart->Contact)) {
			$RES->getBody()->write( $this->render('pos/contact-select.php', $data) );
			return $RES;
		}

		if ($Cart->Contact->stat != Contact::STAT_LIVE) {
			$RES->getBody()->write( $this->render('pos/contact-verify.php', $data) );
			return $RES;
		}

		$RES->getBody()->write( $this->render('pos/terminal/main.php', $data) );
		return $RES;

	}

	/**
	 * POST Handler
	 */
	function post($REQ, $RES, $ARG)
	{
		switch ($_POST['a']) {
		case 'auth-code':

			if (empty($_POST['seller-contact-id'])) {
				throw new \Exception('Invalid Request [CPM-095]', 500);
			}

			// Lookup Contact by this Auth Code
			$dbc = $this->_container->DB;

			$sql = <<<SQL
			SELECT id, meta
			FROM auth_contact
			WHERE id = :c0
			SQL;
			$Contact = $dbc->fetch_row($sql, [
				':c0' => $_POST['seller-contact-id'],
				// ':a0' => $_POST['code'],
			]);
			if (empty($Contact['id'])) {
				Session::flash('fail', 'Invalid Contact');
				return $RES->withRedirect('/pos');
			}
			if (empty($Contact['meta'])) {
				Session::flash('fail', 'Invalid Contact');
				return $RES->withRedirect('/pos');
			}
			$m = json_decode($Contact['meta'], true);
			if (empty($m['auth_code'])) {
				Session::flash('fail', 'Invalid Contact');
				return $RES->withRedirect('/pos');
			}
			if ($_POST['code'] != $m['auth_code']) {
				Session::flash('fail', 'Invalid Contact');
				return $RES->withRedirect('/pos');
			}
			// Assign to Register Session
			// Set Expiration in T minutes?
			// $R = $this->_container->Redis;
			// $k = sprintf('/%s/pos-terminal', $_SESSION['Contact']['id']);
			// $v = $_SESSION['Contact']['id'];
			// $R->set($k, $v, [ 'ex' => 600 ]);

			$_SESSION['pos-terminal-contact'] = $_SESSION['Contact']['id'];

			return $RES->withRedirect('/pos');

			break;

		}

	}

	private function openCart()
	{
	}

}
