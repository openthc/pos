<?php
/**
 * CRM Contact Views
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\POS\Controller\CRM;

use Edoceo\Radix\ULID;

class Contact extends \OpenTHC\Controller\Base
{
	function __invoke($REQ, $RES, $ARG)
	{
		$data = array(
			'Page' => array('title' => 'CRM :: Contact List'),
		);

		$dbc = $this->_container->DB;
		$sql = 'SELECT * FROM contact WHERE email IS NOT NULL OR phone IS NOT NULL ORDER BY id LIMIT 50';
		$data['contact_list'] = $dbc->fetchAll($sql);

		$RES->getBody()->write( $this->render('crm/contact.php', $data) );
		return $RES;

	}

	function save($REQ, $RES, $ARG)
	{

		$dbc = $this->_container->DB;

		$rec = [
			'id' => ULID::create(),
			'fullname' => trim($_POST['contact-name']),
			'email' => trim(strtolower($_POST['contact-email'])),
			'phone' => trim($_POST['contact-phone']),
			'hash' => '-',
			// 'tags' =>
		];
		$rec['guid'] = $rec['id'];

		$dbc->insert('contact', $rec);

		return $RES->withRedirect('/crm/contact');
	}

}
