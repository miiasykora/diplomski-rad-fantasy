<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

if (PHP_MAJOR_VERSION < 8) {
    http_response_code(500);
    echo json_encode(['greska' => 'Potreban PHP 8.0 ili noviji. Trenutna verzija: ' . PHP_VERSION]);
    exit;
}

header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

spl_autoload_register(function ($class) {
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) require_once $file;
});

require_once __DIR__ . '/src/config/Database.php';
require_once __DIR__ . '/src/middleware/AuthMiddleware.php';
require_once __DIR__ . '/src/Router.php';

$router = new Router();

$router->post('/api/auth/register',  'AuthController@register');
$router->post('/api/auth/login',     'AuthController@login');
$router->post('/api/auth/logout',    'AuthController@logout', true);

$router->get('/api/igraci',          'IgraciController@index');
$router->get('/api/igraci/{id}',     'IgraciController@show');

$router->get('/api/momcad',          'MomcadController@get',       true);
$router->post('/api/momcad/dodaj',   'MomcadController@dodajIgraca', true);
$router->post('/api/momcad/ukloni',  'MomcadController@ukloniIgraca', true);
$router->post('/api/momcad/kapetan', 'MomcadController@postaviKapetana', true);
$router->post('/api/momcad/formacija','MomcadController@promijeniFormaciju', true);
$router->post('/api/momcad/auto',    'MomcadController@autoPopuni', true);

$router->post('/api/transfer',       'TransferController@transfer', true);

$router->get('/api/liga',            'LigaController@index',        true);
$router->post('/api/liga/kreiraj',   'LigaController@kreiraj',      true);
$router->post('/api/liga/pridruzise','LigaController@pridruzise',   true);

$router->get('/api/dashboard',       'DashboardController@index',   true);

$router->get('/api/admin/korisnici',                  'AdminController@korisnici',       true, 'admin');
$router->get('/api/admin/klubovi',                    'AdminController@klubovi',         true, 'admin');
$router->get('/api/admin/igraci',                     'AdminController@igraci',          true, 'admin');
$router->post('/api/admin/igraci',                    'AdminController@dodajIgraca',     true, 'admin');
$router->put('/api/admin/igraci/{id}',                'AdminController@urediIgraca',     true, 'admin');
$router->delete('/api/admin/igraci/{id}',             'AdminController@obrisiIgraca',    true, 'admin');
$router->get('/api/admin/kola',                       'AdminController@kola',            true, 'admin');
$router->post('/api/admin/kola',                      'AdminController@kreirajKolo',     true, 'admin');
$router->put('/api/admin/kola/{id}/aktiviraj',        'AdminController@aktivirajKolo',   true, 'admin');
$router->get('/api/admin/utakmice',                   'AdminController@utakmice',        true, 'admin');
$router->get('/api/admin/utakmice/kolo/{kolo_id}',    'AdminController@utakmice',        true, 'admin');
$router->post('/api/admin/utakmice',                  'AdminController@kreirajUtakmicu', true, 'admin');
$router->post('/api/admin/utakmice/{id}/rezultat',    'AdminController@unesRezultat',    true, 'admin');
$router->get('/api/admin/nastupi/{id}',               'AdminController@nastupiUtakmice', true, 'admin');
$router->post('/api/admin/nastupi',                   'AdminController@spremiNastup',    true, 'admin');
$router->post('/api/admin/bodovanje',                 'AdminController@pokreniBodovanje',true, 'admin');
$router->post('/api/admin/wikipedia-sync',            'AdminController@wikipediaSync',   true, 'admin');
$router->post('/api/admin/uvoz-csv',                  'AdminController@uvozCsv',         true, 'admin');

$router->dispatch();
