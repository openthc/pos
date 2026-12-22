<?php
/**
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\POS\Controller\CRM;

class Message extends \OpenTHC\Controller\Base
{
	function __invoke($REQ, $RES, $ARG)
	{
		$data = array(
			'Page' => array('title' => 'CRM :: Messaging'),
		);

		$RES->getBody()->write( $this->render('crm/message.php', $data) );
		return $RES;

	}

	function email($REQ, $RES, $ARG)
	{
		$data = array(
			'Page' => array('title' => 'CRM :: Messaging :: Compose Email'),
		);

		$RES->getBody()->write( $this->render('crm/message-compose-email.php', $data) );
		return $RES;

	}

	function sms($REQ, $RES, $ARG)
	{
		$data = array(
			'Page' => array('title' => 'CRM :: Messaging :: Compose SMS'),
		);

		$RES->getBody()->write( $this->render('crm/message-compose-sms.php', $data) );
		return $RES;

	}


}
