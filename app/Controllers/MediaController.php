<?php

namespace App\Controllers;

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
     * Sajikan gambar menu yang tersimpan di folder ROOTPATH/Gambar_Menu.
     */
    public function gambarMenu(string $filename): ResponseInterface
    {
        $safeName = basename($filename);
        if ($safeName === '' || $safeName !== $filename || str_contains($safeName, '..')) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = rtrim(ROOTPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'Gambar_Menu' . DIRECTORY_SEPARATOR . $safeName;
        if (! is_file($path) || ! is_readable($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($path);
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) strlen($contents))
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setBody($contents);
    }
}
