<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Velox\Controllers\AuthController;
use Velox\Controllers\ChargeController;
use Velox\Controllers\CompanyController;
use Velox\Controllers\DashboardController;
use Velox\Controllers\DirectorController;
use Velox\Controllers\ExcelController;
use Velox\Controllers\HomeController;
use Velox\Controllers\ReportController;
use Velox\Controllers\SetupController;
use Velox\Controllers\ShareholderController;
use Velox\Router;

$router = new Router();

$router->get('/', [new HomeController(), 'index']);

$router->get('/login', [new AuthController(), 'showLogin']);
$router->post('/login', [new AuthController(), 'login']);
$router->post('/logout', [new AuthController(), 'logout']);
$router->get('/logout', [new AuthController(), 'logout']);

$router->get('/dashboard', [new DashboardController(), 'index']);

$company = new CompanyController();
$router->get('/companies', [$company, 'index']);
$router->get('/companies/create', [$company, 'create']);
$router->post('/companies', [$company, 'store']);
$router->get('/companies/{id}/edit', [$company, 'edit']);
$router->post('/companies/{id}', [$company, 'update']);
$router->post('/companies/{id}/delete', [$company, 'destroy']);
$router->post('/companies/{id}/content-report', [$company, 'saveContextReport']);
$router->post('/companies/{id}/context-report', [$company, 'saveContextReport']);
$router->get('/companies/{id}', [$company, 'show']);

$director = new DirectorController();
$router->get('/directors', [$director, 'index']);
$router->get('/directors/create', [$director, 'create']);
$router->post('/directors', [$director, 'store']);
$router->get('/directors/{id}/edit', [$director, 'edit']);
$router->post('/directors/{id}', [$director, 'update']);
$router->post('/directors/{id}/delete', [$director, 'destroy']);
$router->get('/directors/{id}', [$director, 'show']);
$charge = new ChargeController();
$router->get('/charges', [$charge, 'index']);
$router->get('/charges/create', [$charge, 'create']);
$router->post('/charges', [$charge, 'store']);
$router->get('/charges/{id}/edit', [$charge, 'edit']);
$router->post('/charges/{id}', [$charge, 'update']);
$router->post('/charges/{id}/delete', [$charge, 'destroy']);
$router->get('/charges/{id}', [$charge, 'show']);
$shareholder = new ShareholderController();
$router->get('/shareholders', [$shareholder, 'index']);
$router->get('/shareholders/create', [$shareholder, 'create']);
$router->post('/shareholders', [$shareholder, 'store']);
$router->get('/shareholders/{id}/edit', [$shareholder, 'edit']);
$router->post('/shareholders/{id}', [$shareholder, 'update']);
$router->post('/shareholders/{id}/delete', [$shareholder, 'destroy']);
$router->get('/shareholders/{id}', [$shareholder, 'show']);
$report = new ReportController();
$router->get('/reports', [$report, 'index']);
$router->get('/reports/{id}/pdf/file', [$report, 'pdf']);
$router->get('/reports/{id}/date-wise/file', [$report, 'dateWisePdf']);
$router->get('/reports/{id}/bank-wise/file', [$report, 'bankWisePdf']);
$router->get('/reports/{id}/pdf', [$report, 'pdfPreview']);
$router->get('/reports/{id}', [$report, 'show']);

$excel = new ExcelController();
$router->get('/excel', [$excel, 'index']);
$router->get('/excel/template', [$excel, 'template']);
$router->post('/excel/upload', [$excel, 'upload']);

$setup = new SetupController();
$router->get('/setup', [$setup, 'index']);
$router->get('/setup/users', [$setup, 'users']);
$router->get('/setup/users/create', [$setup, 'createUser']);
$router->post('/setup/users', [$setup, 'storeUser']);
$router->get('/setup/users/{id}/edit', [$setup, 'editUser']);
$router->post('/setup/users/{id}/delete', [$setup, 'destroyUser']);
$router->post('/setup/users/{id}', [$setup, 'updateUser']);
$router->get('/setup/configs', [$setup, 'configs']);
$router->post('/setup/configs', [$setup, 'saveConfigs']);
$router->post('/setup/configs/contents', [$setup, 'storeContent']);
$router->post('/setup/configs/contents/{id}/delete', [$setup, 'destroyContent']);
$router->get('/setup/password', [$setup, 'password']);
$router->post('/setup/password', [$setup, 'updatePassword']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
