<?php

use App\Services\JamOperasionalService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class OwnerTokoStatusTest extends CIUnitTestCase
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

    protected function setUp(): void
    {
        parent::setUp();
        JamOperasionalService::setManualStatus(null);
    }

    protected function tearDown(): void
    {
        JamOperasionalService::setManualStatus(null);
        parent::tearDown();
    }

    public function testOwnerCanOpenAndCloseShopManually(): void
    {
        $session                  = $this->ownerSession;
        $session['last_activity'] = time();

        // 1. Owner menutup toko secara manual
        $closeRes = $this->withSession($session)->post('owner/toko/status', [
            'status'      => 'TUTUP',
            'redirect_to' => '/owner/dashboard',
        ]);
        $closeRes->assertRedirectTo(site_url('owner/dashboard'));

        $statusClosed = JamOperasionalService::getStatus();
        $this->assertFalse($statusClosed['buka']);
        $this->assertSame('MANUAL_TUTUP', $statusClosed['mode']);
        $this->assertTrue($statusClosed['manual_override']);

        // Dashboard Owner menampilkan tombol Buka Toko
        $dashClosed = $this->withSession($session)->get('owner/dashboard');
        $dashClosed->assertOK();
        $dashClosed->assertSee('Buka Toko');
        $this->assertStringContainsString('id="owner-toko-status-modal"', $dashClosed->getBody());

        // 2. Owner membuka toko secara manual
        $openRes = $this->withSession($session)->post('owner/toko/status', [
            'status'      => 'BUKA',
            'redirect_to' => '/owner/dashboard',
        ]);
        $openRes->assertRedirectTo(site_url('owner/dashboard'));

        $statusOpen = JamOperasionalService::getStatus();
        $this->assertTrue($statusOpen['buka']);
        $this->assertSame('MANUAL_BUKA', $statusOpen['mode']);
        $this->assertTrue($statusOpen['manual_override']);

        // Dashboard Owner menampilkan tombol Tutup Toko
        $dashOpen = $this->withSession($session)->get('owner/dashboard');
        $dashOpen->assertOK();
        $dashOpen->assertSee('Tutup Toko');

        // 3. Kembalikan ke jadwal otomatis
        $autoRes = $this->withSession($session)->post('owner/toko/status', [
            'status'      => 'OTOMATIS',
            'redirect_to' => '/owner/dashboard',
        ]);
        $autoRes->assertRedirectTo(site_url('owner/dashboard'));
        $this->assertNull(JamOperasionalService::getManualStatus());
    }

    public function testNonOwnerCannotChangeShopStatus(): void
    {
        $session                  = $this->kasirSession;
        $session['last_activity'] = time();

        $res = $this->withSession($session)->post('owner/toko/status', [
            'status' => 'TUTUP',
        ]);
        $res->assertStatus(403);
        $this->assertNull(JamOperasionalService::getManualStatus());
    }
}
