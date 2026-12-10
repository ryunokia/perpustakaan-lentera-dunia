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

    $routes->get('books', 'Admin\BookController::index');
    $routes->get('books/create', 'Admin\BookController::create');
    $routes->post('books/store', 'Admin\BookController::store');
    $routes->get('books/edit/(:num)', 'Admin\BookController::edit/$1');
    $routes->post('books/update/(:num)', 'Admin\BookController::update/$1');
    $routes->post('books/delete/(:num)', 'Admin\BookController::delete/$1');

    $routes->get('categories', 'Admin\CategoryController::index');
    $routes->get('categories/create', 'Admin\CategoryController::create');
    $routes->post('categories/store', 'Admin\CategoryController::store');
    $routes->get('categories/edit/(:num)', 'Admin\CategoryController::edit/$1');
    $routes->post('categories/update/(:num)', 'Admin\CategoryController::update/$1');
    $routes->post('categories/delete/(:num)', 'Admin\CategoryController::delete/$1');

    // Daftar transaksi ada di Admin\LoanController, aksinya di LoanController
    $routes->get('transactions', 'Admin\LoanController::index');
    $routes->post('transactions/accept/(:num)', '\App\Controllers\LoanController::approve/$1');
    $routes->post('transactions/reject/(:num)', '\App\Controllers\LoanController::reject/$1');
    $routes->post('transactions/return/(:num)', '\App\Controllers\LoanController::returnBook/$1');
    $routes->post('transactions/cancel/(:num)', '\App\Controllers\LoanController::cancel/$1');

    $routes->get('fines', 'Admin\FineController::index');

    $routes->get('users', 'Admin\UserController::index');
    $routes->get('users/create', 'Admin\UserController::create');
    $routes->post('users/store', 'Admin\UserController::store');
    $routes->get('users/edit/(:num)', 'Admin\UserController::edit/$1');
    $routes->post('users/update/(:num)', 'Admin\UserController::update/$1');
    $routes->post('users/delete/(:num)', 'Admin\UserController::delete/$1');
});