<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'AuthController::login');

// Autentikasi (FR-01 - FR-03)
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::attemptRegister');
$routes->get('lupa-password', 'AuthController::forgotPassword');
$routes->post('lupa-password', 'AuthController::attemptForgotPassword');
$routes->get('logout', 'AuthController::logout');

// Media gambar menu (disajikan langsung dari database PostgreSQL)
$routes->get('menu/gambar/(:num)', 'MediaController::menuGambar/$1');

// Pelanggan (FR-05 - FR-07)
$routes->group('pelanggan', ['filter' => ['auth', 'role:PELANGGAN']], static function ($routes) {
    $routes->get('katalog', 'Pelanggan\KatalogController::index');
    $routes->get('menu/(:num)', 'Pelanggan\KatalogController::detail/$1');
    $routes->post('keranjang/tambah', 'Pelanggan\KatalogController::addToCart');
    $routes->post('keranjang/update', 'Pelanggan\KatalogController::updateCart');
    $routes->get('checkout', 'Pelanggan\PesananController::checkout');
    $routes->post('checkout', 'Pelanggan\PesananController::store');
    $routes->get('status', 'Pelanggan\PesananController::status');
    $routes->get('status/(:segment)', 'Pelanggan\PesananController::status/$1');
    $routes->post('status/(:segment)/batal', 'Pelanggan\PesananController::batal/$1');
    $routes->get('akun', 'Pelanggan\PesananController::akun');
    $routes->post('akun/password', 'Pelanggan\PesananController::ubahPassword');
});

// Workspace Staf Terpadu Double Job: Kasir + Barista (FR-08 - FR-13, FR-19)
$routes->group('kasir', ['filter' => ['auth', 'role:KASIR,BARISTA']], static function ($routes) {
    $routes->get('pos', 'Kasir\PosController::index');
    $routes->post('pos/offline', 'Kasir\PosController::storeOffline');
    $routes->get('pembayaran/(:num)', 'Kasir\PembayaranController::detail/$1');
    $routes->get('pembayaran/(:num)/struk', 'Kasir\PembayaranController::struk/$1');
    $routes->post('pembayaran/(:num)/bayar', 'Kasir\PembayaranController::bayar/$1');
    $routes->post('pembayaran/(:num)/item', 'Kasir\PembayaranController::updateItem/$1');
    $routes->post('pembayaran/(:num)/kirim-barista', 'Kasir\PembayaranController::kirimBarista/$1');
    $routes->post('pembayaran/(:num)/update-pelanggan', 'Kasir\PembayaranController::updatePelanggan/$1');
    $routes->post('pembayaran/(:num)/batal', 'Kasir\PembayaranController::batal/$1');
    $routes->get('shift', 'Kasir\ShiftController::index');
    $routes->post('shift/toggle', 'Kasir\ShiftController::toggle');
});

$routes->group('barista', ['filter' => ['auth', 'role:KASIR,BARISTA']], static function ($routes) {
    $routes->get('antrean', 'Barista\AntreanController::index');
    $routes->post('antrean/(:num)/mulai', 'Barista\AntreanController::mulai/$1');
    $routes->post('antrean/(:num)/selesai', 'Barista\AntreanController::selesai/$1');
});

// Stok Bahan Baku (Owner & Petugas Shift Double Job: FR-16 - FR-18)
$routes->group('stok', ['filter' => ['auth', 'role:OWNER,KASIR,BARISTA']], static function ($routes) {
    $routes->get('/', 'StokController::index');
    $routes->get('riwayat', 'StokController::riwayat');
    $routes->post('tambah', 'StokController::store');
    $routes->post('koreksi/(:num)', 'StokController::koreksi/$1');
    $routes->post('opname-fisik/(:num)', 'StokController::opnameFisik/$1');
    $routes->post('lapor-menipis/(:num)', 'StokController::laporMenipis/$1');
    $routes->post('nonaktifkan-menu/(:num)', 'StokController::nonaktifkanMenuTerkait/$1');
    $routes->post('opname-shift', 'StokController::opnameShift');
});
$routes->post('stok/hapus/(:num)', 'StokController::hapus/$1', ['filter' => ['auth', 'role:OWNER']]);

// Owner (FR-04, FR-14, FR-15, FR-20 - FR-22)
$routes->group('owner', ['filter' => ['auth', 'role:OWNER']], static function ($routes) {
    $routes->get('dashboard', 'Owner\LaporanController::index');
    $routes->post('toko/status', 'Owner\TokoController::updateStatus');
    $routes->get('menu', 'Owner\MenuController::index');
    $routes->post('menu/tambah', 'Owner\MenuController::store');
    $routes->post('menu/(:num)/update', 'Owner\MenuController::update/$1');
    $routes->post('menu/(:num)/hapus', 'Owner\MenuController::delete/$1');
    $routes->post('menu/(:num)/toggle', 'Owner\MenuController::toggleStatus/$1');
    $routes->post('menu/(:num)/resep/tambah', 'Owner\MenuController::tambahResep/$1');
    $routes->post('menu/(:num)/resep/(:num)/update', 'Owner\MenuController::updateResep/$1/$2');
    $routes->post('menu/(:num)/resep/(:num)/hapus', 'Owner\MenuController::hapusResep/$1/$2');
    $routes->get('pengguna', 'Owner\PenggunaController::index');
    $routes->post('pengguna/tambah', 'Owner\PenggunaController::store');
    $routes->post('pengguna/(:num)/update', 'Owner\PenggunaController::update/$1');
    $routes->post('pengguna/(:num)/toggle', 'Owner\PenggunaController::toggleStatus/$1');
    $routes->post('pengguna/(:num)/reset-password', 'Owner\PenggunaController::resetPassword/$1');
    $routes->get('audit', 'Owner\AuditController::index');
});
