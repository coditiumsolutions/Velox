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
$router->get('/companies/{id}', [$company, 'show']);

$router->get('/directors', [new DirectorController(), 'index']);
$router->get('/charges', [new ChargeController(), 'index']);
$router->get('/reports', [new ReportController(), 'index']);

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
$router->get('/setup/password', [$setup, 'password']);
$router->post('/setup/password', [$setup, 'updatePassword']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
