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
 * SPDX-License-Identifier: GPL-3.0-only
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
$con->set('DB', function() {

	$dbc = null;

	if (!empty($_SESSION['dsn'])) {
		$dbc = _dbc($_SESSION['dsn']);
	}

	return $dbc;

});


// Redis Connection
$con->set('Redis', function() {
	$x = \OpenTHC\Config::get('redis/hostname');
	$r = new \Redis();
	$r->connect($x);
	return $r;
});


// Get Current Company Object
$con->set('Company', function() {

	static $C;

	if (empty($C)) {

		$dbc = $this->get('DB');
		$C = new \OpenTHC\Company($dbc, $_SESSION['Company']);

	}

	return $C;

});


// API
$app->group('/api/v2018', function($g) {

	$g->get('', 'OpenTHC\POS\Controller\API\Main');

	$g->get('/print/queue', 'OpenTHC\POS\Controller\API\PrintQueue');

	// Create Sale
	$g->post('/b2c', 'OpenTHC\POS\Controller\API\B2C');

	$g->get('/b2c/receipt/preview', 'OpenTHC\POS\Controller\API\B2C\Receipt:preview');
	$g->post('/b2c/receipt/preview', 'OpenTHC\POS\Controller\API\B2C\Receipt:preview');

	$g->get('/b2c/{id}', 'OpenTHC\POS\Controller\API\B2C\Single');

	$g->post('/b2c/{id}', 'OpenTHC\POS\Controller\API\B2C\Single:post');
	$g->post('/b2c/{id}/item', 'OpenTHC\POS\Controller\API\B2C\Item');

	$g->post('/b2c/{id}/verify', 'OpenTHC\POS\Controller\API\B2C\Single:verify');
	// $a->post('/b2c/{id}/payment', 'OpenTHC\POS\Controller\API\B2C\Single:post');
	$g->post('/b2c/{id}/commit', 'OpenTHC\POS\Controller\API\B2C\Single:commit');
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
$app->group('/pos', function($g) {
	$g->get('', 'OpenTHC\POS\Controller\POS\Main');
	$g->post('', 'OpenTHC\POS\Controller\POS\Main:post');

	$g->get('/fast', 'OpenTHC\POS\Controller\POS\Fast');
	$g->get('/open', function($REQ, $RES, $gRG) {
		// unset($_SESSION['pos-terminal-contact']);
		unset($_SESSION['Cart']);
		return $RES->withRedirect('/pos');
	});

	$g->map([ 'GET', 'POST', 'DELETE' ], '/ajax', 'OpenTHC\POS\Controller\POS\Ajax');

	$g->get('/cart/open', 'OpenTHC\POS\Controller\POS\Cart\Open');
	$g->post('/cart/ajax', 'OpenTHC\POS\Controller\POS\Cart\Ajax');
	$g->post('/cart/drop', 'OpenTHC\POS\Controller\POS\Cart\Drop');
	$g->post('/cart/save', 'OpenTHC\POS\Controller\POS\Cart\Save');
	$g->post('/cart/print-pick-ticket', 'OpenTHC\POS\Controller\POS\Cart\PickTicket');

	$g->post('/checkout/commit', 'OpenTHC\POS\Controller\POS\Checkout\Commit');
	$g->get('/checkout/done', 'OpenTHC\POS\Controller\POS\Checkout\Done');

	$g->get('/checkout/open', 'OpenTHC\POS\Controller\POS\Checkout\Open');
	$g->post('/checkout/open', 'OpenTHC\POS\Controller\POS\Checkout\Open:post');

	$g->map([ 'GET', 'POST' ], '/checkout/receipt', 'OpenTHC\POS\Controller\POS\Checkout\Receipt');


	$g->get('/delivery', 'OpenTHC\POS\Controller\POS\Delivery');
	$g->map([ 'GET', 'POST' ], '/delivery/ajax', 'OpenTHC\POS\Controller\POS\Delivery:ajax');

	$g->get('/online', 'OpenTHC\POS\Controller\POS\Online');

	$g->get('/shut', 'OpenTHC\POS\Controller\POS\Shut');
})
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');


// CRM / Loyalty
$app->group('/crm', function($g) {
	$g->get('', 'OpenTHC\POS\Controller\CRM\Main');
	$g->get('/contact', 'OpenTHC\POS\Controller\CRM\Contact');
	$g->post('/contact', 'OpenTHC\POS\Controller\CRM\Contact:save');
	$g->get('/message', 'OpenTHC\POS\Controller\CRM\Message');
	$g->get('/message/sms', 'OpenTHC\POS\Controller\CRM\Message:sms');
	$g->get('/message/email', 'OpenTHC\POS\Controller\CRM\Message:email');
	$g->get('/ajax', 'OpenTHC\POS\Controller\CRM\Ajax');

})
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');


// B2B Operations
$app->group('/report', function($g) {
	$g->get('', 'OpenTHC\POS\Controller\Report\Main');
	$g->get('/b2c/recent', 'OpenTHC\POS\Controller\Report\Main:recent');
	// , function($REQ, $RES, $ARG) {
	// 	return $this->view->render($RES, 'page/report/b2c/recent.html', []);
	// });
	$g->map(['GET', 'POST'], '/ajax', 'OpenTHC\POS\Controller\Report\Ajax');
	$g->get('/ajax/revenue-daily', function($REQ, $RES, $ARG) {
		require_once(APP_ROOT . '/lib/Controller/Report/Ajax.php');
	});
	$g->get('/ajax/revenue-product-type', function($REQ, $RES, $ARG) {
		require_once(APP_ROOT . '/lib/Controller/Report/revenue-product-type.php');
	});

})
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');


// Onsite & Online menus
$app->group('/menu', function($g) {
	$g->get('', 'OpenTHC\POS\Controller\Menu\Main');
	$g->get('/online', 'OpenTHC\POS\Controller\Menu\Online');
	$g->get('/onsite', 'OpenTHC\POS\Controller\Menu\Onsite');
})
	->add('OpenTHC\POS\Middleware\Auth')
	->add('OpenTHC\Middleware\Session');


// External Shop
$app->group('/shop', function($g) {
	$g->get('', 'OpenTHC\POS\Controller\Shop\Main');

	$g->get('/cart', 'OpenTHC\POS\Controller\Shop\Cart');
	$g->post('/cart', 'OpenTHC\POS\Controller\Shop\Cart:post');

	$g->get('/checkout', 'OpenTHC\POS\Controller\Shop\Checkout');
	$g->post('/checkout', 'OpenTHC\POS\Controller\Shop\Checkout:post');

	$g->get('/checkout/done', 'OpenTHC\POS\Controller\Shop\Checkout:done');

	$g->get('/example', 'OpenTHC\POS\Controller\Shop\Example');

})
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
$app->group('/auth', function($g) {
	$g->get('', 'OpenTHC\POS\Controller\Auth\oAuth2\Open');
	$g->get('/open', 'OpenTHC\POS\Controller\Auth\oAuth2\Open');
	$g->get('/back', 'OpenTHC\POS\Controller\Auth\oAuth2\Back');
	$g->get('/init', 'OpenTHC\POS\Controller\Auth\Init');
	$g->get('/pick/license', 'OpenTHC\POS\Controller\Auth\Pick:license');
	$g->post('/pick/license', 'OpenTHC\POS\Controller\Auth\Pick:license_post');
	$g->get('/ping', 'OpenTHC\Controller\Auth\Ping');
	$g->get('/shut', 'OpenTHC\POS\Controller\Auth\Shut');
})
	->add('OpenTHC\Middleware\Session');


// Intent
$app->map(['GET','POST'], '/intent', 'OpenTHC\POS\Controller\Intent')
	->add('OpenTHC\Middleware\Session');


// Webhooks
$app->group('/webhook', function($g) {
	$g->get('', 'OpenTHC\POS\Controller\Webhook\Main');

	$g->post('/weedmaps/order', function($REQ, $RES, $ARG) {

		$file = sprintf('%s/var/weedmaps-order-%s.txt', APP_ROOT, ULID::create());
		$json = file_get_contents('php://input');
		file_put_contents($file, json_encode([
			'_GET' => $_GET,
			'_POST' => $_POST,
			'_ENV' => $_ENV,
			'_BODY' => $json
		]));

		$data = json_decode($json, true);
		switch ($data['status']) {
		case 'DRAFT':
			__exit_json($data);
			break;
		case 'PENDING':
			__exit_json($data);
			break;
		}

		__exit_json([
			'data' => null,
			'meta' => [ 'note' => 'Request Not Handled' ]
		], 400);

	});

});


// Execute
$app->run();

exit(0);
