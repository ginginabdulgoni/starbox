<?php

namespace Tests\Feature;

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CommunityStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        // Bandung: dua pengguna di grid yang sama, satu online 24 jam terakhir.
        $this->device('m1', -6.9147, 107.6098, true, now()->subHours(2), 5);
        $this->device('m2', -6.9012, 107.6501, true, now()->subDays(3), 2);
        // Lokasi diizinkan tetapi tidak aktif > 30 hari: tidak dihitung aktif / di peta.
        $this->device('m3', -6.2, 106.8, true, now()->subDays(45), 9);
        // Aktif tetapi lokasi disembunyikan: dihitung aktif, tidak tampil di peta.
        $this->device('m4', -7.25, 112.75, false, now()->subHours(5), 1);
        // Aktif tanpa lokasi.
        $this->device('m5', null, null, true, now()->subDays(10), null);
    }

    private function device(string $machineId, ?float $lat, ?float $lng, bool $visible, $reportedAt, ?int $devicesTotal): void
    {
        Device::forceCreate([
            'machine_id' => $machineId,
            'latitude' => $lat,
            'longitude' => $lng,
            'location_visible' => $visible,
            'reported_at' => $reportedAt,
            'devices_total' => $devicesTotal,
        ]);
    }

    public function test_stats_count_installations_and_aggregate_visible_locations(): void
    {
        $response = $this->getJson('/api/community/stats')->assertOk();

        $response->assertJsonPath('totals.installations', 5)
            ->assertJsonPath('totals.active_30d', 4)
            ->assertJsonPath('totals.online_24h', 2)
            ->assertJsonPath('totals.managed_devices', 8)
            ->assertJsonPath('totals.regions', 1)
            ->assertJsonCount(1, 'clusters')
            ->assertJsonPath('clusters.0.count', 2)
            ->assertJsonPath('clusters.0.online', 1)
            ->assertJsonPath('clusters.0.lat', -6.875)
            ->assertJsonPath('clusters.0.lng', 107.625);
    }

    public function test_public_stats_do_not_expose_exact_locations_or_ids(): void
    {
        $body = $this->getJson('/api/community/stats')->getContent();

        $this->assertStringNotContainsString('6.9147', $body);
        $this->assertStringNotContainsString('107.6098', $body);
        $this->assertStringNotContainsString('112.75', $body);
        $this->assertStringNotContainsString('machine_id', $body);
        $this->assertStringNotContainsString('"id"', $body);
    }

    public function test_landing_page_shows_community_section_and_map(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertOk()
            ->assertSee('Komunitas StarBox')
            ->assertSee('id="communityMap"', false)
            ->assertSee('5 Instalasi')
            ->assertSee('4 aktif 30 hari terakhir')
            ->assertDontSee('320+ Device')
            ->assertDontSee('107.6098');
    }
}
