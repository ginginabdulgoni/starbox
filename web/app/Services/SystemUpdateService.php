<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Symfony\Component\Process\Process;

class SystemUpdateService
{
    private const REMOTE = 'origin';

    public function information(): array
    {
        $this->ensureRepository();

        return [
            'branch' => $this->run(['rev-parse', '--abbrev-ref', 'HEAD']),
            'remote' => $this->run(['remote', 'get-url', self::REMOTE]),
            'currentCommit' => $this->run(['rev-parse', '--short', 'HEAD']),
            'hasLocalChanges' => $this->run(['status', '--porcelain']) !== '',
            'commits' => $this->commits(),
        ];
    }

    public function pull(): string
    {
        return Cache::lock('system-update-git-pull', 180)->block(5, function () {
            $this->ensureRepository();

            if ($this->run(['status', '--porcelain']) !== '') {
                throw new RuntimeException(
                    'Update dibatalkan karena terdapat perubahan lokal yang belum di-commit.'
                );
            }

            $branch = $this->run(['rev-parse', '--abbrev-ref', 'HEAD']);

            if ($branch === 'HEAD' || ! preg_match('/\A[a-zA-Z0-9._\/-]+\z/', $branch)) {
                throw new RuntimeException('Branch Git aktif tidak valid atau sedang dalam detached HEAD.');
            }

            return $this->run(
                ['pull', '--ff-only', self::REMOTE, $branch],
                timeout: 120
            );
        });
    }

    private function commits(): array
    {
        $output = $this->run([
            'log',
            '-10',
            '--date=iso-strict',
            '--pretty=format:%H%x1f%h%x1f%an%x1f%aI%x1f%s%x1e',
        ]);

        return collect(explode("\x1e", $output))
            ->map(fn (string $row) => trim($row))
            ->filter()
            ->map(function (string $row) {
                $parts = explode("\x1f", $row, 5);

                return [
                    'hash' => $parts[0] ?? '',
                    'shortHash' => $parts[1] ?? '',
                    'author' => $parts[2] ?? '',
                    'date' => $parts[3] ?? '',
                    'subject' => $parts[4] ?? '',
                ];
            })
            ->values()
            ->all();
    }

    private function ensureRepository(): void
    {
        if ($this->run(['rev-parse', '--is-inside-work-tree']) !== 'true') {
            throw new RuntimeException('Folder aplikasi bukan repository Git yang valid.');
        }
    }

    private function run(array $arguments, int $timeout = 15): string
    {
        $process = new Process(
            ['git', '-C', base_path(), ...$arguments],
            base_path(),
            ['GIT_TERMINAL_PROMPT' => '0']
        );
        $process->setTimeout($timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            $message = trim($process->getErrorOutput()) ?: trim($process->getOutput());

            throw new RuntimeException($message ?: 'Perintah Git gagal dijalankan.');
        }

        return trim($process->getOutput());
    }
}
