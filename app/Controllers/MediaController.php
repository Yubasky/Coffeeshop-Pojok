<?php

namespace App\Controllers;

use App\Models\MenuModel;
use App\Services\DbHelper;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

class MediaController extends BaseController
{
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    /**
     * Sajikan gambar menu yang tersimpan di kolom foto_data (base64) pada tabel menu.
     */
    public function menuGambar(int $menuId): ResponseInterface
    {
        if (! DbHelper::isReady()) {
            throw PageNotFoundException::forPageNotFound();
        }

        $row = (new MenuModel())
            ->select('foto_mime, foto_data')
            ->find($menuId);

        if (! $row || empty($row['foto_data'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mime = (string) ($row['foto_mime'] ?? '');
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $bytes = base64_decode((string) $row['foto_data'], true);
        if ($bytes === false || $bytes === '') {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) strlen($bytes))
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setBody($bytes);
    }
}
