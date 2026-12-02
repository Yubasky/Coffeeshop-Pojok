<?php

namespace App\Controllers;

use App\Models\LogAktivitasModel;
use App\Models\PenggunaModel;
use App\Services\DbHelper;
use App\Services\MockDataService;

class AuthController extends BaseController
{
    public function login()
    {
        if (! DbHelper::isReady()) {
            MockDataService::initSession();
        }

        if (session()->has('user')) {
            return $this->redirectByRole(session()->get('user')['role']);
        }

        return view('auth/login', [
            'title'       => 'Masuk — Pojok UKM Tanjung Gading',
            'topbarRight' => 'Akun pelanggan',
            'activeTab'   => 'akun',
            'mode'        => 'login',
            'usingDb'     => DbHelper::isReady(),
        ]);
    }

    public function register()
    {
        if (! DbHelper::isReady()) {
            MockDataService::initSession();
        }

        return view('auth/register', [
            'title'       => 'Daftar Pelanggan — Pojok UKM Tanjung Gading',
            'topbarRight' => 'Pelanggan baru',
            'activeTab'   => 'akun',
            'mode'        => 'register',
            'usingDb'     => DbHelper::isReady(),
        ]);
    }

    public function attemptLogin()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if (DbHelper::isReady()) {
            if ($username === '' || $password === '') {
                return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
            }

            $penggunaModel = new PenggunaModel();
            $logModel      = new LogAktivitasModel();
            $userRow       = $penggunaModel->findByUsernameInsensitive($username);

            if (! $userRow || ! password_verify($password, (string) $userRow['password_hash'])) {
                $logModel->catat(
                    $userRow ? (int) $userRow['pengguna_id'] : null,
                    'LOGIN_GAGAL',
                    'pengguna',
                    $userRow ? (int) $userRow['pengguna_id'] : null,
                    ['username_dicoba' => $username, 'ip' => $this->request->getIPAddress()],
                    'Percobaan login gagal untuk username: ' . $username
                );

                return redirect()->back()->withInput()->with('error', 'Username atau password salah.');
            }

            $sessionUser = [
                'id'       => (int) $userRow['pengguna_id'],
                'nama'     => $userRow['nama'],
                'username' => $userRow['username'],
                'role'     => $userRow['peran'],
            ];

            session()->set('user', $sessionUser);
            session()->set('last_activity', time());

            $logModel->catat(
                $sessionUser['id'],
                'LOGIN_BERHASIL',
                'pengguna',
                $sessionUser['id'],
                ['ip' => $this->request->getIPAddress(), 'peran' => $sessionUser['role']],
                'Login berhasil sebagai ' . $sessionUser['role']
            );

            $welcome = $sessionUser['role'] === 'PELANGGAN'
                ? 'Halo, ' . $sessionUser['nama'] . '! Selamat datang kembali.'
                : 'Selamat datang, ' . $sessionUser['nama'] . ' (' . $sessionUser['role'] . ').';

            return $this->redirectByRole($sessionUser['role'])
                ->with('success', $welcome);
        }

        // Fallback Mode Mock Session (jika DB PostgreSQL belum dikonfigurasi)
        MockDataService::initSession();
        $roleInput    = strtolower((string) $this->request->getPost('role'));
        $users        = MockDataService::getUsers();
        $selectedUser = $users[$roleInput] ?? $users['pelanggan'];

        if ($username !== '') {
            foreach ($users as $u) {
                if (strcasecmp($u['username'], $username) === 0) {
                    $selectedUser = $u;
                    break;
                }
            }
        }

        session()->set('user', $selectedUser);
        session()->set('last_activity', time());

        MockDataService::addAudit(
            $selectedUser['nama'] . ' / ' . $selectedUser['role'],
            'Login Berhasil',
            $selectedUser['username']
        );

        $welcome = $selectedUser['role'] === 'PELANGGAN'
            ? 'Halo, ' . $selectedUser['nama'] . '! Selamat datang kembali.'
            : 'Selamat datang, ' . $selectedUser['nama'] . ' (' . $selectedUser['role'] . ').';

        return $this->redirectByRole($selectedUser['role'])
            ->with('success', $welcome);
    }

    public function attemptRegister()
    {
        $nama     = trim((string) $this->request->getPost('nama_lengkap'));
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($nama === '' || $username === '' || strlen($password) < 8) {
            return redirect()->back()->withInput()
                ->with('error', 'Nama lengkap, username, dan password (minimal 8 karakter) wajib diisi.');
        }

        if (DbHelper::isReady()) {
            $penggunaModel = new PenggunaModel();
            $logModel      = new LogAktivitasModel();

            if ($penggunaModel->findByUsernameInsensitive($username) !== null) {
                return redirect()->back()->withInput()
                    ->with('error', 'Username "' . $username . '" sudah digunakan. Silakan pilih username lain.');
            }

            $now        = date('Y-m-d H:i:sP');
            $penggunaId = (int) $penggunaModel->insert([
                'nama'             => $nama,
                'username'         => strtolower($username),
                'password_hash'    => password_hash($password, PASSWORD_BCRYPT),
                'peran'            => 'PELANGGAN',
                'waktu_dibuat'     => $now,
                'waktu_diperbarui' => $now,
            ], true);

            $newUser = [
                'id'       => $penggunaId,
                'nama'     => $nama,
                'username' => strtolower($username),
                'role'     => 'PELANGGAN',
            ];

            session()->set('user', $newUser);
            session()->set('last_activity', time());

            $logModel->catat(
                $penggunaId,
                'REGISTRASI_PELANGGAN',
                'pengguna',
                $penggunaId,
                ['username' => $newUser['username']],
                'Registrasi akun pelanggan baru: ' . $nama
            );

            return redirect()->to('/pelanggan/katalog')
                ->with('success', 'Pendaftaran berhasil! Selamat datang, ' . $newUser['nama'] . '.');
        }

        // Fallback Mode Mock Session
        MockDataService::initSession();
        $newUser = [
            'id'       => rand(100, 999),
            'nama'     => $nama,
            'username' => strtolower($username),
            'role'     => 'PELANGGAN',
        ];

        session()->set('user', $newUser);
        session()->set('last_activity', time());

        MockDataService::addAudit(
            $newUser['nama'] . ' / PELANGGAN',
            'Registrasi Pelanggan Baru',
            $newUser['username']
        );

        return redirect()->to('/pelanggan/katalog')
            ->with('success', 'Pendaftaran berhasil! Selamat datang, ' . $newUser['nama'] . '.');
    }

    public function forgotPassword()
    {
        if (! DbHelper::isReady()) {
            MockDataService::initSession();
        }

        if (session()->has('user')) {
            return $this->redirectByRole(session()->get('user')['role']);
        }

        if ($this->request->getGet('ulang') === '1') {
            session()->remove('forgot_verified_user');
            return redirect()->to('/lupa-password');
        }

        $verifiedUser = session()->get('forgot_verified_user');

        return view('auth/forgot_password', [
            'title'        => 'Lupa Password — Pojok UKM Tanjung Gading',
            'topbarRight'  => 'Kembali ke Masuk',
            'usingDb'      => DbHelper::isReady(),
            'verifiedUser' => is_array($verifiedUser) ? $verifiedUser : null,
        ]);
    }

    public function attemptForgotPassword()
    {
        $step = (string) $this->request->getPost('step');

        // Tahap 1: Verifikasi username terlebih dahulu
        if ($step !== 'reset') {
            $username = trim((string) $this->request->getPost('username'));
            if ($username === '') {
                return redirect()->back()->withInput()
                    ->with('error', 'Username wajib diisi.');
            }

            if (DbHelper::isReady()) {
                $penggunaModel = new PenggunaModel();
                $logModel      = new LogAktivitasModel();
                $userRow       = $penggunaModel->findByUsernameInsensitive($username);

                if (! $userRow) {
                    return redirect()->back()->withInput()
                        ->with('error', 'Username "' . $username . '" tidak ditemukan.');
                }

                if ($userRow['peran'] !== 'PELANGGAN') {
                    $logModel->catat(
                        (int) $userRow['pengguna_id'],
                        'PERMINTAAN_RESET_PASSWORD',
                        'pengguna',
                        (int) $userRow['pengguna_id'],
                        ['username' => $userRow['username'], 'peran' => $userRow['peran']],
                        'Permintaan reset password akun staf oleh ' . $userRow['username']
                    );

                    return redirect()->back()->withInput()
                        ->with('error', 'Akun staf/owner hanya dapat direset oleh Owner melalui menu Kelola Pengguna.');
                }

                session()->set('forgot_verified_user', [
                    'id'       => (int) $userRow['pengguna_id'],
                    'username' => $userRow['username'],
                    'nama'     => $userRow['nama'],
                ]);

                return redirect()->to('/lupa-password')
                    ->with('success', 'Username terverifikasi. Silakan masukkan password baru.');
            }

            MockDataService::initSession();
            session()->set('forgot_verified_user', [
                'id'       => 0,
                'username' => strtolower($username),
                'nama'     => $username,
            ]);

            return redirect()->to('/lupa-password')
                ->with('success', 'Username terverifikasi. Silakan masukkan password baru.');
        }

        // Tahap 2: Simpan password baru setelah username terverifikasi
        $verifiedUser = session()->get('forgot_verified_user');
        if (! is_array($verifiedUser) || empty($verifiedUser['username'])) {
            return redirect()->to('/lupa-password')
                ->with('error', 'Silakan verifikasi username terlebih dahulu.');
        }

        $password   = (string) $this->request->getPost('password_baru');
        $konfirmasi = (string) $this->request->getPost('konfirmasi_password');

        if (strlen($password) < 8) {
            return redirect()->to('/lupa-password')
                ->with('error', 'Password baru minimal 8 karakter.');
        }

        if ($password !== $konfirmasi) {
            return redirect()->to('/lupa-password')
                ->with('error', 'Konfirmasi password baru tidak cocok.');
        }

        if (DbHelper::isReady()) {
            $penggunaModel = new PenggunaModel();
            $logModel      = new LogAktivitasModel();
            $userId        = (int) ($verifiedUser['id'] ?? 0);

            $penggunaModel->update($userId, [
                'password_hash'    => password_hash($password, PASSWORD_BCRYPT),
                'waktu_diperbarui' => date('Y-m-d H:i:sP'),
            ]);

            $logModel->catat(
                $userId,
                'RESET_PASSWORD_MANDIRI',
                'pengguna',
                $userId,
                ['username' => $verifiedUser['username']],
                'Pelanggan mereset password secara mandiri'
            );
        } else {
            MockDataService::initSession();
            MockDataService::addAudit(
                ($verifiedUser['nama'] ?? 'Pelanggan') . ' / PELANGGAN',
                'Reset Password Mandiri',
                $verifiedUser['username']
            );
        }

        session()->remove('forgot_verified_user');

        return redirect()->to('/login')
            ->with('success', 'Password berhasil diperbarui. Silakan masuk dengan password baru.');
    }

    public function logout()
    {
        $user = session()->get('user');

        session()->remove('user');
        session()->remove('last_activity');

        if ($user) {
            if (DbHelper::isReady()) {
                try {
                    (new LogAktivitasModel())->catat(
                        isset($user['id']) ? (int) $user['id'] : null,
                        'LOGOUT',
                        'pengguna',
                        isset($user['id']) ? (int) $user['id'] : null,
                        ['username' => $user['username'] ?? null],
                        'Logout pengguna ' . ($user['username'] ?? '')
                    );
                } catch (\Throwable $e) {
                    log_message('warning', 'Gagal mencatat log logout: ' . $e->getMessage());
                }
            } else {
                MockDataService::addAudit(
                    $user['nama'] . ' / ' . $user['role'],
                    'Logout',
                    $user['username']
                );
            }
        }

        return redirect()->to('/login')->with('success', 'Anda telah keluar dari akun.');
    }

    private function redirectByRole(string $role)
    {
        return match ($role) {
            'OWNER'   => redirect()->to('/owner/dashboard'),
            'KASIR'   => redirect()->to('/kasir/pos'),
            'BARISTA' => redirect()->to('/barista/antrean'),
            default   => redirect()->to('/pelanggan/katalog'),
        };
    }
}
