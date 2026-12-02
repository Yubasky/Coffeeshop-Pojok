<?php

use App\Services\JamOperasionalService;
use CodeIgniter\Test\CIUnitTestCase;

final class JamOperasionalServiceTest extends CIUnitTestCase
{
    private function wibTimestamp(string $hhmm): int
    {
        $dt = new DateTimeImmutable('2026-12-03 ' . $hhmm . ':00', new DateTimeZone('Asia/Jakarta'));
        return $dt->getTimestamp();
    }

    public function testTokoHanyaBukaDiDalamJamOperasional(): void
    {
        $this->assertFalse(JamOperasionalService::isTokoBuka($this->wibTimestamp('06:30'), '08:00', '22:00'));
        $this->assertFalse(JamOperasionalService::isTokoBuka($this->wibTimestamp('07:59'), '08:00', '22:00'));
        $this->assertTrue(JamOperasionalService::isTokoBuka($this->wibTimestamp('08:00'), '08:00', '22:00'));
        $this->assertTrue(JamOperasionalService::isTokoBuka($this->wibTimestamp('15:00'), '08:00', '22:00'));
        $this->assertTrue(JamOperasionalService::isTokoBuka($this->wibTimestamp('21:59'), '08:00', '22:00'));
        $this->assertFalse(JamOperasionalService::isTokoBuka($this->wibTimestamp('22:00'), '08:00', '22:00'));
        $this->assertFalse(JamOperasionalService::isTokoBuka($this->wibTimestamp('23:45'), '08:00', '22:00'));
    }

    public function testStatusPayloadDanPesanSaatTutup(): void
    {
        $statusTutup = JamOperasionalService::getStatus($this->wibTimestamp('06:30'), '08:00', '22:00');
        $this->assertFalse($statusTutup['buka']);
        $this->assertSame('Toko Tutup', $statusTutup['label_status']);
        $this->assertSame('08.00–22.00 WIB', $statusTutup['label_jam']);
        $this->assertStringContainsString('Toko sedang tutup', $statusTutup['pesan']);

        $statusBuka = JamOperasionalService::getStatus($this->wibTimestamp('10:15'), '08:00', '22:00');
        $this->assertTrue($statusBuka['buka']);
        $this->assertSame('Toko Buka', $statusBuka['label_status']);
    }
}

