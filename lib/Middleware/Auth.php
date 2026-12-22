<?php
/**
 * Make Sure We're Authenticated
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\POS\Middleware;

class Auth
{
	function __invoke($REQ, $RES, $NMW)
	{
		// Session Good?
		if (empty($_SESSION['Company']['id']) || empty($_SESSION['Contact']['id'])) {
			// Authenticate
			return $RES->withRedirect('/auth/open');
		}

		$RES = $NMW($REQ, $RES);

		return $RES;
	}

}
