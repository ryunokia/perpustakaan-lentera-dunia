<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Auth
$routes->get('/', 'AuthController::login');
$routes->get('login', 'AuthController::login');
$routes->get('login/admin', 'AuthController::loginAdmin');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::attemptRegister');
$routes->get('logout', 'AuthController::logout');

// Halaman publik (OPAC terbuka untuk pengunjung)
$routes->get('beranda', 'HomeController::index');
$routes->get('layanan', static fn () => view('layanan'));
$routes->get('books', 'BookController::index');

// Anggota (wajib login)
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('loans', 'LoanController::index');
    $routes->post('loans/store', 'LoanController::store');
    $routes->post('loans/extend/(:num)', 'LoanController::extend/$1');
    $routes->post('loans/cancel/(:num)', 'LoanController::cancel/$1');
    $routes->get('fines', 'FineController::index');
    $routes->post('fines/pay/(:num)', 'FineController::pay/$1');
});

// Notifikasi Midtrans (server-to-server)
$routes->post('midtrans/notification', 'FineController::notification');

// Admin
$routes->group('admin', ['filter' => 'adminAuth'], static function ($routes) {
    $routes->get('dashboard', 'Admin\DashboardController::index');

    $routes->get('books', 'admin\BookController::index');
    $routes->get('books/create', 'admin\BookController::create');
    $routes->post('books/store', 'admin\BookController::store');
    $routes->get('books/edit/(:num)', 'admin\BookController::edit/$1');
    $routes->post('books/update/(:num)', 'admin\BookController::update/$1');
    $routes->post('books/delete/(:num)', 'admin\BookController::delete/$1');

    $routes->get('categories', 'admin\CategoryController::index');
    $routes->get('categories/create', 'admin\CategoryController::create');
    $routes->post('categories/store', 'admin\CategoryController::store');
    $routes->get('categories/edit/(:num)', 'admin\CategoryController::edit/$1');
    $routes->post('categories/update/(:num)', 'admin\CategoryController::update/$1');
    $routes->post('categories/delete/(:num)', 'admin\CategoryController::delete/$1');

    $routes->get('transactions', 'admin\LoanController::index');
    $routes->post('transactions/accept/(:num)', 'admin\LoanController::approve/$1');
    $routes->post('transactions/reject/(:num)', 'admin\LoanController::reject/$1');
    $routes->post('transactions/return/(:num)', 'admin\LoanController::returnBook/$1');
    $routes->post('transactions/cancel/(:num)', 'admin\LoanController::cancel/$1');

    $routes->get('fines', 'admin\FineController::index');

    $routes->get('users', 'admin\UserController::index');
    $routes->get('users/create', 'admin\UserController::create');
    $routes->post('users/store', 'admin\UserController::store');
    $routes->get('users/edit/(:num)', 'admin\UserController::edit/$1');
    $routes->post('users/update/(:num)', 'admin\UserController::update/$1');
    $routes->post('users/delete/(:num)', 'admin\UserController::delete/$1');
});