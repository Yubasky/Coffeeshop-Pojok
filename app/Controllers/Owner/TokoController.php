<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Models\LogAktivitasModel;
use App\Services\DbHelper;
use App\Services\JamOperasionalService;
use App\Services\MockDataService;
use Throwable;

class TokoController extends BaseController
{
    public function updateStatus()
    {
        $statusInput = strtoupper(trim((string) $this->request->getPost('status')));
        if (! in_array($statusInput, ['BUKA', 'TUTUP', 'OTOMATIS'], true)) {
            return redirect()->back()->with('error', 'Pilihan status toko tidak valid.');
        }

        $user     = session()->get('user');
        $namaUser = (string) ($user['nama'] ?? 'Owner');

        try {
            JamOperasionalService::setManualStatus(
                $statusInput === 'OTOMATIS' ? null : $statusInput,
                $namaUser
            );
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $aksiMap = [
            'BUKA'     => ['BUKA_TOKO', 'Owner membuka toko secara manual', 'Toko sekarang BUKA. Pelanggan dan kasir dapat melakukan transaksi.'],
            'TUTUP'    => ['TUTUP_TOKO', 'Owner menutup toko secara manual', 'Toko sekarang TUTUP. Pemesanan baru dinonaktifkan sementara.'],
            'OTOMATIS' => ['TOKO_OTOMATIS', 'Owner mengembalikan status toko ke jadwal otomatis', 'Status toko dikembalikan ke jadwal operasional otomatis (' . JamOperasionalService::getLabelJamOperasional() . ').'],
        ];
        [$jenisAksi, $ketAudit, $flashMsg] = $aksiMap[$statusInput];

        if (DbHelper::isReady()) {
            (new LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                $jenisAksi,
                'toko',
                null,
                ['status' => $statusInput],
                $ketAudit
            );
        } else {
            MockDataService::initSession();
            MockDataService::addAudit($namaUser . ' / OWNER', $jenisAksi, $ketAudit);
        }

        $redirectTo = trim((string) $this->request->getPost('redirect_to'));
        if ($redirectTo !== '' && str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//')) {
            return redirect()->to($redirectTo)->with('success', $flashMsg);
        }

        return redirect()->back()->with('success', $flashMsg);
    }
}
