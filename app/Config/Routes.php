<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Auth
$routes->get('/', 'HomeController::landing'); // One-page website (beranda + OPAC + area anggota)
$routes->get('login', 'AuthController::login');
$routes->get('login/admin', 'AuthController::loginAdmin');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::attemptRegister');
$routes->get('logout', 'AuthController::logout');

// Beranda & Layanan kini bagian dari one-page "/" (URL lama tetap hidup lewat redirect)
$routes->get('beranda', static fn () => redirect()->to(rtrim(base_url(), '/') . '/#beranda'));
$routes->get('layanan', static fn () => redirect()->to(rtrim(base_url(), '/') . '/#layanan'));

// OPAC kini bagian dari one-page "/" (#koleksi). URL lama tetap hidup lewat redirect,
// filter (q, kategori_id, status, page) ikut terbawa.
$routes->get('books', static function () {
    $query = service('request')->getGet();
    $url   = rtrim(base_url(), '/') . '/' . ($query ? '?' . http_build_query($query) : '') . '#koleksi';
    return redirect()->to($url);
});
$routes->get('books/detail/(:num)', 'HomeController::bookDetail/$1');

// Anggota (wajib login)
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', static fn () => redirect()->to(rtrim(base_url(), '/') . '/#anggota'));
    $routes->get('password', 'AuthController::ubahSandi');
    $routes->post('password', 'AuthController::updatePassword');
    $routes->get('loans', 'LoanController::index');
    $routes->post('loans/store', 'LoanController::store');
    $routes->post('loans/extend/(:num)', 'LoanController::extend/$1');
    $routes->post('loans/cancel/(:num)', 'LoanController::cancel/$1');
    $routes->get('fines', 'FineController::index');
    $routes->get('fines/return', 'FineController::returned');          // kembali dari halaman pembayaran
    $routes->get('fines/pay/(:num)', 'FineController::checkout/$1');   // halaman pembayaran QRIS
    $routes->post('fines/pay/(:num)', 'FineController::pay/$1');       // buat kode & arahkan ke QRIS
    $routes->post('fines/confirm/(:num)', 'FineController::confirm/$1'); // unggah bukti pembayaran QRIS
    $routes->get('fines/proof/(:num)', 'FineController::proof/$1');    // lihat bukti pembayaran (pemilik/admin)
    $routes->post('fines/sync/(:num)', 'FineController::sync/$1');     // periksa status pembayaran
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
    $routes->post('fines/approve/(:num)', 'Admin\FineController::approve/$1');
    $routes->post('fines/reject/(:num)', 'Admin\FineController::reject/$1');
    $routes->get('fines/proof/(:num)', '\App\Controllers\FineController::proof/$1');

    $routes->get('reports', 'Admin\ReportController::index');
    $routes->get('reports/export/(:segment)', 'Admin\ReportController::export/$1');

    $routes->get('users', 'Admin\UserController::index');
    $routes->get('users/create', 'Admin\UserController::create');
    $routes->post('users/store', 'Admin\UserController::store');
    $routes->get('users/edit/(:num)', 'Admin\UserController::edit/$1');
    $routes->post('users/update/(:num)', 'Admin\UserController::update/$1');
    $routes->post('users/delete/(:num)', 'Admin\UserController::delete/$1');

    // SEMENTARA: diagnosa Midtrans. HAPUS setelah masalah selesai.
if (ENVIRONMENT === 'development') {
    $routes->get('debug/midtrans', static function () {
        $cfg = config('Midtrans');
        $key = $cfg->serverKey;

        $out = [
            'file_env_ada'        => is_file(ROOTPATH . '.env'),
            'server_key_terisi'   => $key !== '',
            'server_key_awalan'   => $key !== '' ? substr($key, 0, 14) : null, // harus "SB-Mid-server-"
            'panjang_key'         => strlen($key),
            'mode_production'     => $cfg->production,
            'url_snap'            => $cfg->snapUrl(),
        ];

        try {
            $res = service('curlrequest', ['timeout' => 15, 'connect_timeout' => 5])->post($cfg->snapUrl(), [
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode($key . ':'),
                    'Accept'        => 'application/json',
                    'Content-Type'  => 'application/json',
                ],
                'json' => [
                    'transaction_details' => ['order_id' => 'TEST-' . time(), 'gross_amount' => 5000],
                ],
                'http_errors' => false,
            ]);

            $out['http_status'] = $res->getStatusCode();
            $out['balasan']     = json_decode($res->getBody(), true) ?? $res->getBody();
        } catch (\Throwable $e) {
            $out['exception'] = get_class($e) . ': ' . $e->getMessage();
        }

        return service('response')->setJSON($out);
    });
}
});