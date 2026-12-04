<?php

namespace Tests\Feature;

use App\Models\AppRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppReleaseHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function makeRelease(string $version, string $channel, string $createdAt): AppRelease
    {
        $release = AppRelease::create([
            'version' => $version,
            'channel' => $channel,
            'changelog' => "Perubahan {$version}",
            'windows_path' => "https://example.test/starbox-{$version}.exe",
        ]);
        $release->forceFill(['created_at' => $createdAt])->save();

        return $release;
    }

    public function test_releases_are_listed_newest_first_and_filtered_by_channel(): void
    {
        $this->makeRelease('2.1.260801', 'stable', '2026-08-01 10:00:00');
        $this->makeRelease('2.1.261204', 'stable', '2026-12-04 10:00:00');
        $this->makeRelease('2.2.0-beta', 'beta', '2026-12-05 10:00:00');

        $response = $this->getJson('/api/releases?channel=stable');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.version', '2.1.261204')
            ->assertJsonPath('data.0.changelog', 'Perubahan 2.1.261204')
            ->assertJsonPath('data.0.downloads.windows.url', 'https://example.test/starbox-2.1.261204.exe')
            ->assertJsonPath('data.1.version', '2.1.260801');
    }

    public function test_limit_is_respected(): void
    {
        $this->makeRelease('1.0.0', 'stable', '2026-01-01 10:00:00');
        $this->makeRelease('1.0.1', 'stable', '2026-02-01 10:00:00');

        $this->getJson('/api/releases?limit=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.version', '1.0.1');
    }

    public function test_changelog_is_split_into_paragraphs_and_bullets(): void
    {
        $release = new AppRelease([
            'changelog' => "Auto Sender\n- Tombol Lewati\n• Nomor gagal\n\nLainnya\n* Halaman Changelog",
        ]);

        $this->assertSame([
            ['type' => 'paragraph', 'text' => 'Auto Sender'],
            ['type' => 'list', 'items' => ['Tombol Lewati', 'Nomor gagal']],
            ['type' => 'paragraph', 'text' => 'Lainnya'],
            ['type' => 'list', 'items' => ['Halaman Changelog']],
        ], $release->changelogBlocks());
    }

    public function test_public_pages_render_changelog_as_escaped_bullets(): void
    {
        // Halaman publik memakai @vite; jangan bergantung pada hasil build aset.
        $this->withoutVite();
        $release = $this->makeRelease('2.1.261204', 'stable', '2026-12-04 10:00:00');
        $release->update(['changelog' => "Auto Sender\n- Tombol <b>Lewati</b>"]);

        foreach (['/releases/archive', '/'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<li>Tombol &lt;b&gt;Lewati&lt;/b&gt;</li>', false)
                ->assertDontSee('<b>Lewati</b>', false);
        }
    }

    public function test_latest_version_endpoint_keeps_its_payload(): void
    {
        $this->makeRelease('2.1.261204', 'stable', '2026-12-04 10:00:00');

        $this->getJson('/api/version?channel=stable')
            ->assertOk()
            ->assertJsonPath('data.version', '2.1.261204')
            ->assertJsonPath('data.downloads.windows.url', 'https://example.test/starbox-2.1.261204.exe')
            ->assertJsonPath('data.downloads.mac', null);
    }
}
