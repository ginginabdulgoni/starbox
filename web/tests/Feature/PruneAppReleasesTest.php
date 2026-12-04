<?php

namespace Tests\Feature;

use App\Models\AppRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PruneAppReleasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function release(string $version, string $date, string $channel = 'stable', ?string $windowsFile = null): AppRelease
    {
        $paths = [
            'windows_path' => 'app_releases/'.($windowsFile ?? "StarBox Setup {$version}.exe"),
            'mac_path' => "app_releases/StarBox-{$version}-universal-mac.zip",
            'linux_path' => "app_releases/StarBox-{$version}.AppImage",
        ];
        foreach ($paths as $path) {
            Storage::disk('public')->put($path, 'installer');
        }

        $release = AppRelease::create([
            'version' => $version,
            'channel' => $channel,
            'changelog' => "Perubahan {$version}",
            ...$paths,
            'windows_checksum' => 'abc',
        ]);
        $release->forceFill(['created_at' => $date])->save();

        return $release;
    }

    public function test_keeps_newest_releases_and_removes_older_files_only(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->release("2.1.26010{$i}", "2026-01-0{$i} 10:00:00");
        }

        $this->artisan('app-releases:prune', ['--keep' => 5])->assertSuccessful();

        foreach (['2.1.260101', '2.1.260102'] as $version) {
            $release = AppRelease::where('version', $version)->first();
            $this->assertNotNull($release, 'riwayat rilis lama tetap ada');
            $this->assertSame("Perubahan {$version}", $release->changelog);
            $this->assertFalse($release->hasDownloadFiles());
            $this->assertNull($release->windows_checksum);
            Storage::disk('public')->assertMissing("app_releases/StarBox Setup {$version}.exe");
        }

        foreach (range(3, 7) as $i) {
            $release = AppRelease::where('version', "2.1.26010{$i}")->first();
            $this->assertTrue($release->hasDownloadFiles());
            Storage::disk('public')->assertExists("app_releases/StarBox Setup 2.1.26010{$i}.exe");
        }
    }

    public function test_files_shared_with_kept_releases_are_not_deleted(): void
    {
        $this->release('1.0.0', '2026-01-01 10:00:00', 'stable', 'StarBox Setup shared.exe');
        $this->release('1.0.1', '2026-02-01 10:00:00', 'stable', 'StarBox Setup shared.exe');

        $this->artisan('app-releases:prune', ['--keep' => 1])->assertSuccessful();

        Storage::disk('public')->assertExists('app_releases/StarBox Setup shared.exe');
        Storage::disk('public')->assertMissing('app_releases/StarBox-1.0.0-universal-mac.zip');
    }

    public function test_channels_are_pruned_separately(): void
    {
        $this->release('2.0.0', '2026-01-01 10:00:00', 'stable');
        $this->release('2.1.0-beta', '2026-01-02 10:00:00', 'beta');
        $this->release('2.1.0', '2026-01-03 10:00:00', 'stable');

        $this->artisan('app-releases:prune', ['--keep' => 1])->assertSuccessful();

        $this->assertFalse(AppRelease::where('version', '2.0.0')->first()->hasDownloadFiles());
        $this->assertTrue(AppRelease::where('version', '2.1.0-beta')->first()->hasDownloadFiles());
        $this->assertTrue(AppRelease::where('version', '2.1.0')->first()->hasDownloadFiles());
    }

    public function test_dry_run_changes_nothing(): void
    {
        $this->release('1.0.0', '2026-01-01 10:00:00');
        $this->release('1.0.1', '2026-02-01 10:00:00');

        $this->artisan('app-releases:prune', ['--keep' => 1, '--dry-run' => true])->assertSuccessful();

        $this->assertTrue(AppRelease::where('version', '1.0.0')->first()->hasDownloadFiles());
        Storage::disk('public')->assertExists('app_releases/StarBox Setup 1.0.0.exe');
    }
}
