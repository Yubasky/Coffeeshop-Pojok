<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Models\LogAktivitasModel;
use App\Models\PenggunaModel;
use App\Models\RingkasanShiftModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\UiHelper;

class PenggunaController extends BaseController
{
    public function index()
    {
        $search = trim((string) $this->request->getGet('q'));
        $role   = (string) ($this->request->getGet('role') ?? 'Semua');
        $tabRaw = (string) ($this->request->getGet('tab') ?? 'staf');
        $tab    = $tabRaw === 'shift' ? 'shift' : 'staf';
        $page   = max(1, (int) ($this->request->getGet('page') ?? 1));

        if (DbHelper::isReady()) {
            $staff        = [];
            $riwayatShift = [];

            if ($tab === 'shift') {
                $shiftModel = new RingkasanShiftModel();
                $totalShift = (int) $shiftModel->countAllResults();
                $pagination = UiHelper::buildPaginationMeta($totalShift, $page, 10);
                $shiftRows  = (new RingkasanShiftModel())
                    ->orderBy('shift_id', 'DESC')
                    ->findAll($pagination['perPage'], $pagination['offset']);

                $riwayatShift = array_map(static function (array $rs): array {
                    $jamBuka  = $rs['waktu_buka'] ? date('H.i', strtotime((string) $rs['waktu_buka'])) : '-';
                    $jamTutup = $rs['waktu_tutup'] ? date('H.i', strtotime((string) $rs['waktu_tutup'])) : 'Aktif';
                    return [
                        'tanggal'      => date('d M Y', strtotime((string) $rs['tanggal'])),
                        'staf'         => ($rs['nama_kasir_pembuka'] ?? '-') . ' / ' . ucfirst(strtolower((string) $rs['jenis_shift'])),
                        'masuk_keluar' => $jamBuka . '–' . $jamTutup,
                        'jam_toko'     => ($rs['status'] ?? '') === 'AKTIF' ? '● Aktif' : '✓ Tertutup',
                        'opname_tutup' => 'Rp ' . number_format((int) ($rs['total_penjualan'] ?? 0), 0, ',', '.')
                            . ' (' . (int) ($rs['jumlah_transaksi_lunas'] ?? 0) . ' trx)',
                    ];
                }, $shiftRows);
            } else {
                $staffRows = (new PenggunaModel())->getStaff($search, $role);
                $allStaff  = array_map(static function (array $s): array {
                    return [
                        'id'       => (int) $s['pengguna_id'],
                        'nama'     => $s['nama'],
                        'username' => $s['username'],
                        'role'     => ucfirst(strtolower($s['peran'])),
                        'peran'    => $s['peran'],
                        'shift'    => $s['peran'],
                        'aktif'    => true,
                    ];
                }, $staffRows);

                $paginated  = UiHelper::paginateArray($allStaff, $page, 10);
                $staff      = $paginated['items'];
                $pagination = $paginated['pagination'];
            }

            return view('owner/pengguna', [
                'title'        => 'Staf & Riwayat Shift — Owner Pojok UKM',
                'activeNav'    => 'pengguna',
                'staff'        => $staff,
                'riwayatShift' => $riwayatShift,
                'pagination'   => $pagination,
                'search'       => $search,
                'role'         => $role,
                'tab'          => $tab,
            ]);
        }

        MockDataService::initSession();

        if ($tab === 'shift') {
            $paginated    = UiHelper::paginateArray(MockDataService::getRiwayatShift(), $page, 10);
            $staff        = [];
            $riwayatShift = $paginated['items'];
            $pagination   = $paginated['pagination'];
        } else {
            $filteredStaff = array_values(array_filter(MockDataService::getStaff(), static function ($s) use ($search, $role) {
                if ($role !== 'Semua' && strcasecmp($s['role'], $role) !== 0) {
                    return false;
                }
                if ($search !== '' && stripos($s['nama'] . ' ' . $s['username'], $search) === false) {
                    return false;
                }
                return true;
            }));
            $paginated    = UiHelper::paginateArray($filteredStaff, $page, 10);
            $staff        = $paginated['items'];
            $riwayatShift = [];
            $pagination   = $paginated['pagination'];
        }

        return view('owner/pengguna', [
            'title'        => 'Staf & Riwayat Shift — Owner Pojok UKM',
            'activeNav'    => 'pengguna',
            'staff'        => $staff,
            'riwayatShift' => $riwayatShift,
            'pagination'   => $pagination,
            'search'       => $search,
            'role'         => $role,
            'tab'          => $tab,
        ]);
    }

    public function store()
    {
        $nama     = trim((string) $this->request->getPost('nama'));
        $username = trim((string) $this->request->getPost('username'));
        $role     = strtoupper((string) ($this->request->getPost('role') ?? 'KASIR'));
        $peran    = in_array($role, ['KASIR', 'BARISTA', 'OWNER'], true) ? $role : 'KASIR';

        if ($nama === '' || $username === '') {
            return redirect()->back()->with('error', 'Nama dan username staf wajib diisi.');
        }

        if (DbHelper::isReady()) {
            $penggunaModel = new PenggunaModel();
            if ($penggunaModel->findByUsernameInsensitive($username) !== null) {
                return redirect()->back()->with('error', 'Username "' . $username . '" sudah digunakan.');
            }

            $now    = date('Y-m-d H:i:sP');
            $stafId = (int) $penggunaModel->insert([
                'nama'             => $nama,
                'username'         => strtolower($username),
                'password_hash'    => password_hash('Pojok123!', PASSWORD_BCRYPT),
                'peran'            => $peran,
                'waktu_dibuat'     => $now,
                'waktu_diperbarui' => $now,
            ], true);

            $user = session()->get('user');
            (new LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'TAMBAH_STAF',
                'pengguna',
                $stafId,
                ['username' => strtolower($username), 'peran' => $peran],
                'Menambah akun staf ' . $nama . ' (' . $peran . ')'
            );

            return redirect()->to('/owner/pengguna')->with('success', 'Akun staf "' . $nama . '" berhasil dibuat (password awal: Pojok123!).');
        }

        MockDataService::initSession();
        $staff   = MockDataService::getStaff();
        $staff[] = [
            'id'       => count($staff) + 1,
            'nama'     => $nama,
            'username' => strtolower($username),
            'role'     => ucfirst(strtolower($peran)),
            'shift'    => 'Shift Pagi',
            'aktif'    => true,
        ];
        session()->set('mock_staff', $staff);

        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Tambah Akun Staf', $username . ' / Role ' . $peran);

        return redirect()->to('/owner/pengguna')->with('success', 'Akun staf "' . $nama . '" berhasil dibuat.');
    }

    public function update(int $id)
    {
        if (! DbHelper::isReady()) {
            return redirect()->back()->with('error', 'Edit akun staf saat ini belum tersedia.');
        }

        $nama     = trim((string) $this->request->getPost('nama'));
        $username = strtolower(trim((string) $this->request->getPost('username')));
        $role     = strtoupper((string) ($this->request->getPost('role') ?? 'KASIR'));
        $peran    = in_array($role, ['KASIR', 'BARISTA', 'OWNER'], true) ? $role : 'KASIR';

        if ($nama === '' || $username === '') {
            return redirect()->back()->with('error', 'Nama dan username tidak boleh kosong.');
        }

        $penggunaModel = new PenggunaModel();
        $staf          = $penggunaModel->find($id);
        if (! $staf) {
            return redirect()->back()->with('error', 'Akun staf tidak ditemukan.');
        }

        $duplikat = $penggunaModel->findByUsernameInsensitive($username);
        if ($duplikat !== null && (int) $duplikat['pengguna_id'] !== $id) {
            return redirect()->back()->with('error', 'Username "' . $username . '" sudah digunakan akun lain.');
        }

        $penggunaModel->update($id, [
            'nama'             => $nama,
            'username'         => $username,
            'peran'            => $peran,
            'waktu_diperbarui' => date('Y-m-d H:i:sP'),
        ]);

        $user = session()->get('user');
        (new LogAktivitasModel())->catat(
            isset($user['id']) ? (int) $user['id'] : null,
            'UBAH_AKUN_STAF',
            'pengguna',
            $id,
            ['nama' => $nama, 'username' => $username, 'peran' => $peran],
            'Mengubah data akun staf ' . $username . ' (' . $peran . ')'
        );

        return redirect()->to('/owner/pengguna')->with('success', 'Data akun "' . $nama . '" berhasil diperbarui.');
    }

    public function toggleStatus(int $id)
    {
        if (DbHelper::isReady()) {
            return redirect()->to('/owner/pengguna')
                ->with('success', 'Gunakan tombol Ubah untuk memperbarui nama, username, atau peran akun.');
        }

        MockDataService::initSession();
        $staff      = MockDataService::getStaff();
        $uname      = '';
        $statusText = '';

        foreach ($staff as &$s) {
            if ($s['id'] === $id) {
                $s['aktif'] = ! $s['aktif'];
                $uname      = $s['username'];
                $statusText = $s['aktif'] ? 'Aktif' : 'Nonaktif';
                break;
            }
        }
        unset($s);

        session()->set('mock_staff', $staff);
        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Ubah Status Staf', $uname . ' → ' . $statusText);

        return redirect()->to('/owner/pengguna')->with('success', 'Status akun ' . $uname . ' diubah menjadi ' . $statusText . '.');
    }

    public function resetPassword(int $id)
    {
        if (DbHelper::isReady()) {
            $penggunaModel = new PenggunaModel();
            $staf          = $penggunaModel->find($id);
            if (! $staf) {
                return redirect()->back()->with('error', 'Akun staf tidak ditemukan.');
            }

            $penggunaModel->update($id, [
                'password_hash'    => password_hash('Pojok123!', PASSWORD_BCRYPT),
                'waktu_diperbarui' => date('Y-m-d H:i:sP'),
            ]);

            $user = session()->get('user');
            (new LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'RESET_PASSWORD_STAF',
                'pengguna',
                $id,
                ['username' => $staf['username']],
                'Reset password staf ' . $staf['username'] . ' ke default'
            );

            return redirect()->to('/owner/pengguna')
                ->with('success', 'Password untuk ' . $staf['username'] . ' berhasil direset ke "Pojok123!".');
        }

        MockDataService::initSession();
        $uname = 'staf#' . $id;
        foreach (MockDataService::getStaff() as $s) {
            if ($s['id'] === $id) {
                $uname = $s['username'];
                break;
            }
        }

        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Reset Password Staf', $uname);

        return redirect()->to('/owner/pengguna')->with('success', 'Password untuk ' . $uname . ' berhasil direset ke default.');
    }
}
