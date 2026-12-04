<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
