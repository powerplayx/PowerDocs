<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\AdminController;
use App\Controllers\CompanyController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\DocumentController;
use App\Controllers\HomeController;
use App\Controllers\PreferencesController;
use App\Controllers\ShareController;
use App\Core\Router;

/** @var Router $router */

$router->get('/', [HomeController::class, 'index']);

$router->get('/signup', [AuthController::class, 'showSignup']);
$router->post('/signup', [AuthController::class, 'signup']);
$router->get('/verify', [AuthController::class, 'showVerify']);
$router->post('/verify', [AuthController::class, 'verify']);
$router->post('/verify/resend', [AuthController::class, 'resend']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->post('/preferences/language', [PreferencesController::class, 'language']);
$router->post('/preferences/theme', [PreferencesController::class, 'theme']);

$router->get('/dashboard', [DashboardController::class, 'index']);

$router->get('/admin/documents', [AdminController::class, 'index']);
$router->get('/admin/documents/{id}', [AdminController::class, 'show']);
$router->get('/admin/documents/{id}/print', [AdminController::class, 'printView']);

$router->get('/companies/create', [CompanyController::class, 'create']);
$router->post('/companies', [CompanyController::class, 'store']);
$router->post('/companies/switch', [CompanyController::class, 'switch']);
$router->get('/company', [CompanyController::class, 'settings']);
$router->post('/company', [CompanyController::class, 'update']);
$router->post('/company/logo', [CompanyController::class, 'updateLogo']);
$router->post('/company/logo/remove', [CompanyController::class, 'removeLogo']);
$router->post('/company/team', [CompanyController::class, 'addMember']);
$router->post('/company/team/{id}/remove', [CompanyController::class, 'removeMember']);

$router->get('/customers', [CustomerController::class, 'index']);
$router->get('/customers/create', [CustomerController::class, 'create']);
$router->post('/customers', [CustomerController::class, 'store']);
$router->get('/customers/{id}/edit', [CustomerController::class, 'edit']);
$router->post('/customers/{id}', [CustomerController::class, 'update']);
$router->post('/customers/{id}/delete', [CustomerController::class, 'destroy']);

$router->get('/documents', [DocumentController::class, 'index']);
$router->get('/documents/create', [DocumentController::class, 'create']);
$router->post('/documents', [DocumentController::class, 'store']);
$router->get('/documents/{id}', [DocumentController::class, 'show']);
$router->get('/documents/{id}/edit', [DocumentController::class, 'edit']);
$router->post('/documents/{id}', [DocumentController::class, 'update']);
$router->post('/documents/{id}/delete', [DocumentController::class, 'destroy']);
$router->post('/documents/{id}/convert', [DocumentController::class, 'convertToInvoice']);
$router->post('/documents/{id}/payment', [DocumentController::class, 'recordPayment']);
$router->get('/documents/{id}/print', [DocumentController::class, 'printView']);
$router->post('/documents/{id}/share', [DocumentController::class, 'share']);
$router->post('/documents/{id}/share/revoke', [DocumentController::class, 'revokeShare']);

$router->get('/share/{token}', [ShareController::class, 'show']);
