<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Velox\Controllers\AuthController;
use Velox\Controllers\CompanyController;
use Velox\Controllers\DashboardController;
use Velox\Controllers\HomeController;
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

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
