<?php
/**
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\POS\Controller\Dashboard;

class Main extends \OpenTHC\Controller\Base
{
	/**
	 *
	 */
	function __invoke($REQ, $RES, $ARG)
	{
		$data = array(
			'Page' => array('title' => 'POS / Dashboard'),
		);

		if (empty($_SESSION['License']['id'])) {
			return $RES->withRedirect('/auth/pick/license');
		}

		$RES->getBody()->write( $this->render('dashboard.php', $data) );
		return $RES;

	}

}
