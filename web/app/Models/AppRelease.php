<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AppRelease extends Model
{
    use HasFactory;

    protected $fillable = [
        'version',
        'channel',
        'changelog',
        'metadata',
        'mac_path',
        'linux_path',
        'windows_path',
        'mac_checksum',
        'linux_checksum',
        'windows_checksum',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    /** Kolom path installer per platform (relatif ke disk "public"). */
    public const FILE_COLUMNS = ['mac_path', 'linux_path', 'windows_path'];

    /** Path relatif disk "public" untuk nilai kolom *_path, atau null bila URL luar/kosong. */
    public static function publicDiskPath(?string $path): ?string
    {
        if (! $path || Str::startsWith($path, ['http://', 'https://'])) {
            return null;
        }

        $path = ltrim($path, '/');

        return Str::startsWith($path, 'storage/') ? Str::after($path, 'storage/') : $path;
    }

    /**
     * Hapus file installer rilis ini dari disk "public". Path di $keepPaths
     * (dipakai rilis lain) tidak dihapus. Mengembalikan path yang dihapus.
     *
     * @param  array<int, string>  $keepPaths
     * @return array<int, string>
     */
    public function deleteStoredFiles(array $keepPaths = []): array
    {
        $deleted = [];
        foreach (self::FILE_COLUMNS as $column) {
            $path = self::publicDiskPath($this->$column);
            if ($path && ! in_array($path, $keepPaths, true) && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
                $deleted[] = $path;
            }
        }

        return $deleted;
    }

    public function hasDownloadFiles(): bool
    {
        foreach (self::FILE_COLUMNS as $column) {
            if ($this->$column) {
                return true;
            }
        }

        return false;
    }

    /**
     * Changelog sebagai blok paragraf/daftar poin, dengan aturan yang sama
     * seperti halaman Changelog di aplikasi StarBox: baris berawalan "-", "*"
     * atau "•" menjadi poin, baris lain menjadi paragraf, baris kosong
     * memisahkan daftar.
     *
     * @return array<int, array{type: string, text?: string, items?: array<int, string>}>
     */
    public function changelogBlocks(): array
    {
        $blocks = [];
        $items = [];
        $flush = function () use (&$blocks, &$items) {
            if ($items !== []) {
                $blocks[] = ['type' => 'list', 'items' => $items];
                $items = [];
            }
        };

        foreach (preg_split('/\r?\n/', (string) $this->changelog) as $line) {
            $line = trim($line);
            if ($line === '') {
                $flush();
                continue;
            }
            if (preg_match('/^[-*•]\s+(.*)$/u', $line, $match)) {
                $items[] = $match[1];
                continue;
            }
            $flush();
            $blocks[] = ['type' => 'paragraph', 'text' => $line];
        }
        $flush();

        return $blocks;
    }
}
