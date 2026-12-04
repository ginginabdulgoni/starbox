<?php

namespace App\Console\Commands;

use App\Models\AppRelease;
use Illuminate\Console\Command;

/**
 * Hapus file installer rilis lama agar storage tidak penuh. Per channel,
 * N rilis terbaru tetap utuh; rilis yang lebih lama hanya kehilangan file
 * unduhannya (path & checksum dikosongkan), sedangkan versi dan changelog
 * tetap ada untuk halaman Changelog aplikasi dan arsip rilis.
 */
class PruneAppReleases extends Command
{
    protected $signature = 'app-releases:prune
        {--keep=5 : Jumlah rilis terbaru per channel yang file-nya disimpan}
        {--dry-run : Tampilkan yang akan dihapus tanpa menghapus}';

    protected $description = 'Hapus file installer rilis lama, sisakan N versi terakhir per channel';

    public function handle(): int
    {
        $keep = max(1, (int) $this->option('keep'));
        $dryRun = (bool) $this->option('dry-run');

        $releasesByChannel = AppRelease::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy('channel');

        $pruned = 0;
        $deletedFiles = 0;

        foreach ($releasesByChannel as $channel => $releases) {
            $kept = $releases->take($keep);
            $old = $releases->slice($keep)->filter(fn (AppRelease $release) => $release->hasDownloadFiles());

            // File yang masih dipakai rilis yang disimpan tidak boleh ikut terhapus.
            $keepPaths = AppRelease::query()
                ->whereIn('id', $kept->pluck('id'))
                ->get()
                ->flatMap(fn (AppRelease $release) => collect(AppRelease::FILE_COLUMNS)
                    ->map(fn ($column) => AppRelease::publicDiskPath($release->$column)))
                ->filter()
                ->values()
                ->all();

            foreach ($old as $release) {
                $this->line(($dryRun ? '[dry-run] ' : '')."{$channel} v{$release->version} (#{$release->id})");
                if ($dryRun) {
                    $pruned++;

                    continue;
                }

                $deletedFiles += count($release->deleteStoredFiles($keepPaths));
                foreach (AppRelease::FILE_COLUMNS as $column) {
                    $release->$column = null;
                    $release->{str_replace('_path', '_checksum', $column)} = null;
                }
                $release->save();
                $pruned++;
            }
        }

        $this->info($dryRun
            ? "{$pruned} rilis akan dibersihkan (menyisakan {$keep} terbaru per channel)."
            : "{$pruned} rilis dibersihkan, {$deletedFiles} file dihapus (menyisakan {$keep} terbaru per channel).");

        return self::SUCCESS;
    }
}
