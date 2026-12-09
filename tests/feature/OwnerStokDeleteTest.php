<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class OwnerStokDeleteTest extends CIUnitTestCase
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

    private array $kasirSession = [
        'user' => [
            'id'       => 2,
            'nama'     => 'Siti Aminah',
            'username' => 'siti.kasir',
            'role'     => 'KASIR',
        ],
    ];

    public function testOwnerStokPageShowsDeleteWarningModalAndButton(): void
    {
        $session                  = $this->ownerSession;
        $session['last_activity'] = time();

        $result = $this->withSession($session)->get('stok');
        $result->assertOK();
        $result->assertSee('Peringatan Hapus Bahan Baku');
        $result->assertSee('Ya, Hapus Permanen');
        $body = $result->getBody();
        $this->assertStringContainsString('id="stok-delete-modal"', $body);
        $this->assertStringContainsString('openDeleteStokModal(', $body);
    }

    public function testKasirDoesNotSeeDeleteModalAndCannotDeleteBahan(): void
    {
        $session                  = $this->kasirSession;
        $session['last_activity'] = time();

        $result = $this->withSession($session)->get('stok');
        $result->assertOK();
        $this->assertStringNotContainsString('id="stok-delete-modal"', $result->getBody());

        $delRes = $this->withSession($session)->post('stok/hapus/1');
        $delRes->assertStatus(403);
    }

    public function testOwnerCanAddAndDeleteBahanBakuInMockMode(): void
    {
        $session                  = $this->ownerSession;
        $session['last_activity'] = time();

        $addRes = $this->withSession($session)->post('stok/tambah', [
            'nama'   => 'Pipet Uji Hapus',
            'stok'   => 250,
            'satuan' => 'pcs',
        ]);
        $addRes->assertRedirectTo(site_url('stok'));

        $bahanList = session()->get('mock_bahan') ?? [];
        $added     = null;
        foreach ($bahanList as $b) {
            if (($b['nama'] ?? '') === 'Pipet Uji Hapus') {
                $added = $b;
                break;
            }
        }
        $this->assertNotNull($added);

        $savedSession                  = $_SESSION;
        $savedSession['last_activity'] = time();

        $delRes = $this->withSession($savedSession)->post('stok/hapus/' . $added['id']);
        $delRes->assertRedirectTo(site_url('stok'));

        $bahanAfter = session()->get('mock_bahan') ?? [];
        $stillThere = array_filter($bahanAfter, static fn($b) => (int) ($b['id'] ?? 0) === (int) $added['id']);
        $this->assertEmpty($stillThere);
    }
}
