<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Auth Routes
$routes->get('/', 'AuthController::login');
$routes->get('login', 'AuthController::login');
$routes->get('login/admin', 'AuthController::loginAdmin');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::attemptRegister');
$routes->get('logout', 'AuthController::logout');

// Protected Routes (Wajib Login - Anggota Umum)
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('beranda', static fn () => view('beranda'));
    $routes->get('layanan', static fn () => view('layanan'));
    $routes->get('books', 'BookController::index'); 
    $routes->get('loans', 'LoanController::index');
    $routes->post('loans/store', 'LoanController::store');
    $routes->post('loans/extend/(:num)', 'LoanController::extend/$1');
    $routes->get('fines', 'FineController::index');
    $routes->post('fines/pay/(:num)', 'FineController::pay/$1');

    // CRUD Categories (Anggota / Umum jika diperlukan)
    $routes->get('categories', 'CategoryController::index');
    $routes->get('categories/create', 'CategoryController::create');
    $routes->post('categories/store', 'CategoryController::store');
    $routes->get('categories/edit/(:num)', 'CategoryController::edit/$1');
    $routes->post('categories/update/(:num)', 'CategoryController::update/$1');
    $routes->post('categories/delete/(:num)', 'CategoryController::delete/$1');
});

// Notifikasi server-to-server Midtrans; status pembayaran diverifikasi dengan signature.
$routes->post('midtrans/notification', 'FineController::notification');

// Route Khusus Admin (Dilindungi Filter AdminAuth)
$routes->group('admin', ['filter' => 'adminAuth'], static function ($routes) {
    // 1. Dashboard Admin (disesuaikan dengan DashboardController)
    $routes->get('dashboard', 'Admin\DashboardController::index');

    // 2. Kelola Data Buku
    $routes->get('books', 'Admin\BookController::index');
    $routes->get('books/create', 'Admin\BookController::create');
    $routes->post('books/store', 'Admin\BookController::store');
    $routes->get('books/edit/(:num)', 'Admin\BookController::edit/$1');
    $routes->post('books/update/(:num)', 'Admin\BookController::update/$1');
    $routes->post('books/delete/(:num)', 'Admin\BookController::delete/$1');

    // 3. Kelola Kategori Buku
    $routes->get('categories', 'Admin\CategoryController::index');
    $routes->get('categories/create', 'Admin\CategoryController::create');
    $routes->post('categories/store', 'Admin\CategoryController::store');
    $routes->get('categories/edit/(:num)', 'Admin\CategoryController::edit/$1');
    $routes->post('categories/update/(:num)', 'Admin\CategoryController::update/$1');
    $routes->post('categories/delete/(:num)', 'Admin\CategoryController::delete/$1');

    // 4. Transaksi Peminjaman & Tombol Accept/Approve
    $routes->get('transactions', 'Admin\LoanController::index');
    $routes->post('transactions/accept/(:num)', 'LoanController::approve/$1');
    $routes->post('transactions/reject/(:num)', 'LoanController::reject/$1');
    $routes->post('transactions/return/(:num)', 'LoanController::returnBook/$1');

    // 5. Manajemen Denda (Otomatis & Highlight Merah)
    $routes->get('fines', 'Admin\FineController::index');

    // 6. Kelola Pengguna & Hak Akses
    $routes->get('users', 'Admin\UserController::index');
    $routes->get('users/create', 'Admin\UserController::create');
    $routes->post('users/store', 'Admin\UserController::store');
    $routes->get('users/edit/(:num)', 'Admin\UserController::edit/$1');
    $routes->post('users/update/(:num)', 'Admin\UserController::update/$1');
    $routes->post('users/delete/(:num)', 'Admin\UserController::delete/$1');
});