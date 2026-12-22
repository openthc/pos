<?php
/**
 * Checkout Done
 *
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace OpenTHC\POS\Controller\POS\Checkout;

class Done extends \OpenTHC\Controller\Base
{
	function __invoke($REQ, $RES, $ARG)
	{
		$data = array(
			'Page' => array('title' => 'POS / Checkout / Done')
		);

		$RES->getBody()->write( $this->render('pos/checkout/done.php', $data) );
		return $RES;
	}
}
