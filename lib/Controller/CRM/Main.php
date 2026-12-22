<?php
/**
 * CRM Main
 *
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace OpenTHC\POS\Controller\CRM;

class Main extends \OpenTHC\Controller\Base
{
	function __invoke($REQ, $RES, $ARG)
	{
		$data = array(
			'Page' => array('title' => 'CRM'),
		);

		$RES->getBody()->write( $this->render('crm/main.php', $data) );
		return $RES;

	}

}
