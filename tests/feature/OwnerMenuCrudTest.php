<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class OwnerMenuCrudTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $ownerSession = [
        'user' => [
            'id'       => 4,
            'nama'     => 'Maya',
            'username' => 'maya.owner',
            'role'     => 'OWNER',
        ],
    ];

    public function testOwnerMenuPageShowsEditDeleteAndUploadControls(): void
    {
        $session                  = $this->ownerSession;
        $session['last_activity'] = time();

        $result = $this->withSession($session)->get('owner/menu');

        $result->assertOK();
        $result->assertSee('Tambah Menu Baru');
        $result->assertSee('Detail Menu');
        $result->assertSee('Komposisi Resep');
        $result->assertSee('Hapus Menu');
        $result->assertSee('Simpan Perubahan');
        $result->assertDontSee('Tersimpan di database');
        $result->assertDontSee('resep_menu');
        $body = $result->getBody();
        $this->assertStringContainsString('enctype="multipart/form-data"', $body);
        $this->assertStringContainsString('id="menu-add-modal"', $body);
        $this->assertStringContainsString('class="switch-slider"', $body);
        $this->assertStringContainsString('openEditMenuModal(', $body);
        $this->assertStringNotContainsString('Kelola Resep (', $body);
        $this->assertStringNotContainsString('resep-editor-', $body);
    }

    public function testOwnerCanAddEditAndDeleteMenuInMockMode(): void
    {

        $session                  = $this->ownerSession;
        $session['last_activity'] = time();

        // 1. Tambah menu baru
        $addRes = $this->withSession($session)->post('owner/menu/tambah', [
            'nama'      => 'Kopi Uji Spesial',
            'kategori'  => 'KOPI',
            'harga'     => 25000,
            'deskripsi' => 'Racikan uji otomatis',
        ]);
        $addRes->assertRedirectTo(site_url('owner/menu'));

        $menus = session()->get('mock_menus') ?? [];
        $added = null;
        foreach ($menus as $m) {
            if (($m['nama'] ?? '') === 'Kopi Uji Spesial') {
                $added = $m;
                break;
            }
        }
        $this->assertNotNull($added);
        $savedSession = $_SESSION;

        // 2. Edit menu (nama, kategori, harga, deskripsi)
        $savedSession['last_activity'] = time();
        $editRes                       = $this->withSession($savedSession)->post('owner/menu/' . $added['id'] . '/update', [
            'nama'      => 'Kopi Uji Diedit',
            'kategori'  => 'NON_KOPI',
            'harga'     => 27500,
            'deskripsi' => 'Deskripsi terbaru',
        ]);
        $editRes->assertRedirectTo(site_url('owner/menu'));

        $menusAfterEdit = session()->get('mock_menus') ?? [];
        $edited         = null;
        foreach ($menusAfterEdit as $m) {
            if ((int) ($m['id'] ?? 0) === (int) $added['id']) {
                $edited = $m;
                break;
            }
        }

        $this->assertNotNull($edited);
        $this->assertSame('Kopi Uji Diedit', $edited['nama']);
        $this->assertSame('NON_KOPI', $edited['kategori']);
        $this->assertSame(27500, $edited['harga']);
        $this->assertSame('Deskripsi terbaru', $edited['deskripsi']);

        // 3. Hapus menu
        $savedSession                  = $_SESSION;
        $savedSession['last_activity'] = time();
        $delRes                        = $this->withSession($savedSession)->post('owner/menu/' . $added['id'] . '/hapus');
        $delRes->assertRedirectTo(site_url('owner/menu'));

        $menusAfterDelete = session()->get('mock_menus') ?? [];
        $stillExists      = array_filter($menusAfterDelete, static fn($m) => (int) ($m['id'] ?? 0) === (int) $added['id']);
        $this->assertEmpty($stillExists);
    }

    public function testUiHelperSupportsDatabaseAndDataUriImages(): void
    {
        $dbUrl = \App\Services\UiHelper::menuImageUrl('menu/gambar/12?v=123');
        $this->assertNotNull($dbUrl);
        $this->assertStringContainsString('menu/gambar/12', $dbUrl);

        $dataUri = 'data:image/png;base64,iVBORw0KGgo=';
        $this->assertSame($dataUri, \App\Services\UiHelper::menuImageUrl($dataUri));
        $this->assertNull(\App\Services\UiHelper::menuImageUrl('/uploads/menu/tidak-ada.jpg'));
    }
}
