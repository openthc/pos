<?php
/**
 * Main Controller
 *
 * This file is part of OpenTHC POS
 *
 * OpenTHC POS is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License version 3 as
 * published by the Free Software Foundation.
 *
 * OpenTHC POS is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with OpenTHC POS.  If not, see <https://www.gnu.org/licenses/>.
 *
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

require_once(dirname(dirname(__FILE__)) . '/boot.php');

// Slim Application
// $cfg = [];
// $cfg['debug'] = true;
// $app = new \OpenTHC\App($cfg);
$app = \OpenTHC\App::factory();

// Container
$con = $app->getContainer();
$con['DB'] = function($c) {

	$dbc = null;

	if (!empty($_SESSION['dsn'])) {
		$dbc = _dbc($_SESSION['dsn']);
	}

	return $dbc;

};


// Redis Connection
$con['Redis'] = function($c) {
	$x = \OpenTHC\Config::get('redis/hostname');
	$r = new \Redis();
	$r->connect($x);
	return $r;
};


// Get Current Company Object
$con['Company'] = function($c0) {

	static $C;

	if (empty($C)) {

		$dbc = $c0->DB;
		$C = new \OpenTHC\Company($dbc, $_SESSION['Company']);

	}

	return $C;

};


// API
$app->group('/api/v2018', function() {

	$this->get('', 'OpenTHC\POS\Controller\API\Main');

	$this->get('/print/queue', 'OpenTHC\POS\Controller\API\PrintQueue');

	// Create Sale
	$this->post('/b2c', 'OpenTHC\POS\Controller\API\B2C');

	$this->get('/b2c/receipt/preview', 'OpenTHC\POS\Controller\API\B2C\Receipt:preview');
	$this->post('/b2c/receipt/preview', 'OpenTHC\POS\Controller\API\B2C\Receipt:preview');

	$this->get('/b2c/{id}', 'OpenTHC\POS\Controller\API\B2C\Single');

	$this->post('/b2c/{id}', 'OpenTHC\POS\Controller\API\B2C\Single:post');
	$this->post('/b2c/{id}/item', 'OpenTHC\POS\Controller\API\B2C\Item');

	$this->post('/b2c/{id}/verify', 'OpenTHC\POS\Controller\API\B2C\Single:verify');
	// $a->post('/b2c/{id}/payment', 'OpenTHC\POS\Controller\API\B2C\Single:post');
	$this->post('/b2c/{id}/commit', 'OpenTHC\POS\Controller\API\B2C\Single:commit');
});


// Main Page
$app->get('/dashboard', 'OpenTHC\POS\Controller\Dashboard\Main')
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');

// Configuration
$app->get('/config', 'OpenTHC\POS\Controller\Config')
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');
$app->post('/config', 'OpenTHC\POS\Controller\Config:post')
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');

// POS / Register
$app->group('/pos', 'OpenTHC\POS\Module\POS')
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');


// CRM / Loyalty
$app->group('/crm', 'OpenTHC\POS\Module\CRM')
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');


// B2B Operations
$app->group('/report', 'OpenTHC\POS\Module\Report')
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');


// Onsite & Online menus
$app->group('/menu', 'OpenTHC\POS\Module\Menu')
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');


// External Shop
$app->group('/shop', 'OpenTHC\POS\Module\Shop')
	->add('OpenTHC\Middleware\Session');


// CRM / Loyalty
$app->get('/contact/ajax', 'OpenTHC\POS\Controller\Contact')
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');

$app->get('/test/peripheral', 'OpenTHC\POS\Controller\Test:peripheral');

// Vendor
// $app->group('/vendor', 'OpenTHC\POS\Module\Vendor')
// 	->add('OpenTHC\POS\Middleware\Auth')
// 	->add('OpenTHC\Middleware\Session');


// Authentication
$app->group('/auth', function() {
	$this->get('', 'OpenTHC\POS\Controller\Auth\oAuth2\Open');
	$this->get('/open', 'OpenTHC\POS\Controller\Auth\oAuth2\Open');
	$this->get('/back', 'OpenTHC\POS\Controller\Auth\oAuth2\Back');
	$this->get('/init', 'OpenTHC\POS\Controller\Auth\Init');
	$this->get('/pick/license', 'OpenTHC\POS\Controller\Auth\Pick:license');
	$this->post('/pick/license', 'OpenTHC\POS\Controller\Auth\Pick:license_post');
	$this->get('/ping', 'OpenTHC\Controller\Auth\Ping');
	$this->get('/shut', 'OpenTHC\POS\Controller\Auth\Shut');
})
	->add('OpenTHC\Middleware\Session');


// Intent
$app->map(['GET','POST'], '/intent', 'OpenTHC\POS\Controller\Intent')
	->add('OpenTHC\Middleware\Session');


// Webhooks
$app->group('/webhook', 'OpenTHC\POS\Module\Webhook');


// Execute
$app->run();

exit(0);
