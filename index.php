<?php
declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Qflow\Controllers\ActivationController;
use Qflow\Controllers\AdminApiController;
use Qflow\Controllers\AuthController;
use Qflow\Controllers\PageController;
use Qflow\Controllers\QueueApiController;
use Qflow\Database\Connection;
use Qflow\Database\SchemaSeeder;
use Qflow\Middleware\ActivationMiddleware;
use Qflow\Middleware\AuthMiddleware;
use Qflow\Security\DeviceIdService;
use Qflow\Security\LicenseService;
use Qflow\Services\QueueService;
use Qflow\Services\ReportService;
use Qflow\Support\AudioMapper;
use Qflow\Support\View;
use Slim\Factory\AppFactory;
use Slim\Routing\RouteCollectorProxy;

require __DIR__ . '/vendor/autoload.php';

$config = require __DIR__ . '/config/app.php';
date_default_timezone_set($config['timezone']);

foreach ([$config['storage_dir'], $config['ads_dir'], $config['corporate_dir']] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

$pdo = Connection::get($config['db_path']);
$seeder = new SchemaSeeder($pdo, $config);
$seeder->ensureSchemaAndSeed();

$deviceIdService = new DeviceIdService($config['storage_dir']);
$licenseService = new LicenseService($pdo, $deviceIdService, $config['public_key_path']);
$audioMapper = new AudioMapper($config['audio_dir']);
$queueService = new QueueService($pdo, $audioMapper);
$reportService = new ReportService($pdo);
$view = new View($config['templates_dir'], $basePath);

$activationCtrl = new ActivationController($licenseService, $view);
$authCtrl = new AuthController($pdo, $queueService, $view);
$pageCtrl = new PageController($queueService, $licenseService, $audioMapper, $view, $config, $reportService);
$queueApiCtrl = new QueueApiController($queueService);
$adminApiCtrl = new AdminApiController($pdo, $queueService, $seeder, $audioMapper, $config, $reportService);

$app = AppFactory::create();
if ($basePath !== '') {
    $app->setBasePath($basePath);
}

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

$app->add(new ActivationMiddleware($licenseService, $view, $basePath));

$errorMiddleware = $app->addErrorMiddleware(false, true, true);

$app->get('/activate', [$activationCtrl, 'showPage']);
$app->post('/api/activate', [$activationCtrl, 'activate']);
$app->get('/api/activate/status', [$activationCtrl, 'status']);

$app->get('/', function (Request $request, Response $response) use ($view): Response {
    return $response->withStatus(302)->withHeader('Location', $view->url('/dashboard'));
});

$app->get('/login', [$authCtrl, 'showLogin']);
$app->post('/api/login', [$authCtrl, 'login']);
$app->get('/logout', [$authCtrl, 'logout']);
$app->post('/logout', [$authCtrl, 'logout']);

$app->get('/kiosk', [$pageCtrl, 'kiosk']);

$app->get('/display', [$pageCtrl, 'display']);

$app->get('/dashboard', [$pageCtrl, 'dashboard'])
    ->add(new AuthMiddleware($pdo, $basePath, false));

$app->get('/reports/print', [$pageCtrl, 'printReport'])
    ->add(new AuthMiddleware($pdo, $basePath, true));

$app->get('/api/kiosk/services', [$queueApiCtrl, 'kioskServices']);
$app->post('/api/kiosk/ticket', [$queueApiCtrl, 'takeTicket']);
$app->get('/api/display/state', [$queueApiCtrl, 'displayState']);

$app->group('/api/staff', function (RouteCollectorProxy $group) use ($queueApiCtrl): void {
    $group->get('/state', [$queueApiCtrl, 'staffState']);
    $group->post('/call', [$queueApiCtrl, 'callNext']);
    $group->post('/recall', [$queueApiCtrl, 'recall']);
    $group->post('/transfer', [$queueApiCtrl, 'transfer']);
})->add(new AuthMiddleware($pdo, $basePath, false));

$app->group('/api/admin', function (RouteCollectorProxy $group) use ($adminApiCtrl): void {
    $group->get('/overview', [$adminApiCtrl, 'overview']);
    $group->get('/reports/preview', [$adminApiCtrl, 'reportPreview']);

    $group->get('/caller/state', [$adminApiCtrl, 'callerState']);
    $group->post('/caller/call', [$adminApiCtrl, 'callerCall']);
    $group->post('/caller/recall', [$adminApiCtrl, 'callerRecall']);
    $group->post('/caller/transfer', [$adminApiCtrl, 'callerTransfer']);

    $group->get('/services', [$adminApiCtrl, 'listServices']);
    $group->post('/services', [$adminApiCtrl, 'saveService']);
    $group->delete('/services/{id}', [$adminApiCtrl, 'deleteService']);

    $group->get('/users', [$adminApiCtrl, 'listUsers']);
    $group->post('/users', [$adminApiCtrl, 'saveUser']);
    $group->delete('/users/{id}', [$adminApiCtrl, 'deleteUser']);

    $group->get('/settings', [$adminApiCtrl, 'getSettings']);
    $group->post('/settings', [$adminApiCtrl, 'saveSettings']);
    $group->post('/settings/logo', [$adminApiCtrl, 'uploadCorporateLogo']);
    $group->delete('/settings/logo', [$adminApiCtrl, 'deleteCorporateLogo']);

    $group->get('/ads', [$adminApiCtrl, 'listAds']);
    $group->post('/ads', [$adminApiCtrl, 'uploadAd']);
    $group->delete('/ads/{id}', [$adminApiCtrl, 'deleteAd']);

    $group->get('/queue/storage-info', [$adminApiCtrl, 'queueStorageInfo']);
    $group->post('/queue/purge-all', [$adminApiCtrl, 'purgeAllQueueHistory']);
    $group->post('/queue/reset-today', [$adminApiCtrl, 'resetTodayQueue']);
    $group->post('/factory-reset', [$adminApiCtrl, 'resetFactory']);
})->add(new AuthMiddleware($pdo, $basePath, true));

$app->run();
