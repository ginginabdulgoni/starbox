<?php

namespace App\Http\Controllers;

use App\Models\Integration;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->all();
        $message = $payload['message'] ?? $payload['edited_message'] ?? null;

        if (! $message || empty($message['text'])) {
            return response()->json(['status' => 'ignored']);
        }

        $chatId = (string) ($message['chat']['id'] ?? '');
        $text = trim((string) $message['text']);

        $integration = Integration::query()
            ->with('settings')
            ->where('slug', 'telegram-bot')
            ->first();

        if (! $integration) {
            return response()->json(['status' => 'integration_missing']);
        }

        $settings = $integration->settings->pluck('value', 'key');
        $botToken = $settings['bot_token'] ?? null;
        $status = $settings['status'] ?? 'inactive';
        $allowedChatIds = $this->parseAllowedChatIds($settings['allowed_chat_ids'] ?? '');

        if (! $botToken) {
            return response()->json(['status' => 'bot_token_missing']);
        }

        $command = strtolower(ltrim(Str::before($text, ' '), '/'));
        $parts = preg_split('/\s+/', $text);

        // Allow chatid/help/ping regardless of allow-list; require active for others.
        if (! in_array($command, ['chatid', 'help', 'start', 'ping'], true)) {
            if ($status !== 'active') {
                $this->sendMessage($botToken, $chatId, 'Bot tidak aktif. Hubungi admin.');

                return response()->json(['status' => 'bot_inactive']);
            }

            if ($allowedChatIds->isNotEmpty() && ! $allowedChatIds->contains((string) $chatId)) {
                $this->sendMessage($botToken, $chatId, 'Chat ID tidak diizinkan untuk perintah ini.');

                return response()->json(['status' => 'chat_not_allowed']);
            }
        }

        return match ($command) {
            'chatid' => $this->respondChatId($botToken, $chatId),
            'ping' => $this->sendMessage($botToken, $chatId, 'pong 🟢'),
            'help', 'start' => $this->sendHelp($botToken, $chatId, $allowedChatIds),
            'topup' => $this->handleTopup($botToken, $chatId, $parts),
            'devices' => $this->handleDevices($botToken, $chatId),
            'wallet' => $this->handleWallet($botToken, $chatId, $parts),
            'users' => $this->handleUsers($botToken, $chatId),
            'resetpassword' => $this->handleResetPassword($botToken, $chatId, $parts),
            default => $this->sendHelp($botToken, $chatId, $allowedChatIds),
        };
    }

    private function respondChatId(string $botToken, string $chatId): JsonResponse
    {
        $this->sendMessage($botToken, $chatId, "Chat ID Anda: {$chatId}");

        return response()->json(['status' => 'ok']);
    }

    private function sendHelp(string $botToken, string $chatId, Collection $allowedChatIds): JsonResponse
    {
        $allowHint = $allowedChatIds->isNotEmpty()
            ? "\nHanya chat ID berikut yang diizinkan: ".$allowedChatIds->implode(', ')
            : '';

        $text = "Perintah tersedia:\n"
            ."• chatid — lihat chat ID Anda\n"
            ."• ping — cek status bot\n"
            ."• devices — total device aktif 1 jam terakhir\n"
            ."• wallet <email|user_id> — cek saldo dan poin wallet user\n"
            ."• users — total user & admin terdaftar\n"
            ."• topup <email|user_id> <amount> — topup saldo user\n"
            ."• resetpassword <email> <passwordbaru> — reset password user{$allowHint}";

        $this->sendMessage($botToken, $chatId, $text);

        return response()->json(['status' => 'ok']);
    }

    private function handleTopup(string $botToken, string $chatId, array $parts): JsonResponse
    {
        if (count($parts) < 3) {
            $this->sendMessage($botToken, $chatId, 'Format: topup <email|user_id> <amount>');

            return response()->json(['status' => 'invalid_format']);
        }

        [$command, $identifier, $amountRaw] = [$parts[0], $parts[1], $parts[2]];
        $amount = (int) $amountRaw;

        if ($amount <= 0) {
            $this->sendMessage($botToken, $chatId, 'Amount harus lebih dari 0.');

            return response()->json(['status' => 'invalid_amount']);
        }

        $user = is_numeric($identifier)
            ? User::find($identifier)
            : User::where('email', $identifier)->first();

        if (! $user) {
            $this->sendMessage($botToken, $chatId, "User {$identifier} tidak ditemukan.");

            return response()->json(['status' => 'user_not_found']);
        }

        $balanceAfter = null;

        DB::transaction(function () use ($user, $amount, $chatId, &$balanceAfter) {
            $lockedWallet = Wallet::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedWallet) {
                $lockedWallet = Wallet::create([
                    'user_id' => $user->id,
                    'balance' => 0,
                    'points' => 0,
                ]);

                $lockedWallet = Wallet::query()->whereKey($lockedWallet->id)->lockForUpdate()->first();
            }

            $lockedWallet->forceFill([
                'balance' => max(0, ($lockedWallet->balance ?? 0) + $amount),
            ])->save();

            $lockedWallet->histories()->create([
                'user_id' => $lockedWallet->user_id,
                'type' => 'topup',
                'amount' => $amount,
                'description' => 'Topup via Telegram bot',
                'remark' => "Chat ID: {$chatId}",
                'executed_by_id' => null,
            ]);

            $balanceAfter = $lockedWallet->balance;
        });

        $this->sendMessage(
            $botToken,
            $chatId,
            "Topup berhasil.\nUser: {$user->email} (ID {$user->id})\nJumlah: {$amount}\nSaldo sekarang: {$balanceAfter}"
        );

        return response()->json(['status' => 'ok']);
    }

    private function handleDevices(string $botToken, string $chatId): JsonResponse
    {
        $timezone = get_setting('timezone', config('app.timezone'));
        $windowStart = now($timezone)->subHour()->setTimezone('UTC');

        $recentDevicesQuery = Device::query()
            ->where(function ($query) use ($windowStart) {
                $query->where('reported_at', '>=', $windowStart)
                    ->orWhere('updated_at', '>=', $windowStart);
            });

        $total = (clone $recentDevicesQuery)->count();

        $platformGroups = (clone $recentDevicesQuery)
            ->selectRaw("LOWER(COALESCE(platform, 'unknown')) as platform_norm, COUNT(*) as total")
            ->groupBy('platform_norm')
            ->get();

        $platformTotals = [
            'linux' => $this->sumPlatform($platformGroups, ['linux']),
            'windows' => $this->sumPlatform($platformGroups, ['windows', 'win', 'win32', 'win64']),
            'darwin' => $this->sumPlatform($platformGroups, ['darwin', 'mac', 'macos', 'osx']),
        ];

        $payloadStats = $this->webDeviceStatsFromPayload((clone $recentDevicesQuery)->get(['devices_payload']));

        $this->sendMessage(
            $botToken,
            $chatId,
            "Devices aktif 1 jam terakhir:\n"
            ."Total: {$total}\n"
            ."Linux: {$platformTotals['linux']}\n"
            ."Windows: {$platformTotals['windows']}\n"
            ."Mac: {$platformTotals['darwin']}\n"
            ."Web payload - Active: {$payloadStats['active']}, Stopped: {$payloadStats['stopped']}, Emulator: {$payloadStats['emulator']}"
        );

        return response()->json([
            'status' => 'ok',
            'devices_last_hour' => $total,
            'platforms' => $platformTotals,
            'web_payload' => $payloadStats,
        ]);
    }

    private function handleWallet(string $botToken, string $chatId, array $parts): JsonResponse
    {
        if (count($parts) < 2) {
            $this->sendMessage($botToken, $chatId, 'Format: wallet <email|user_id>');

            return response()->json(['status' => 'invalid_format']);
        }

        $identifier = $parts[1];

        $user = is_numeric($identifier)
            ? User::find($identifier)
            : User::where('email', $identifier)->first();

        if (! $user) {
            $this->sendMessage($botToken, $chatId, "User {$identifier} tidak ditemukan.");

            return response()->json(['status' => 'user_not_found']);
        }

        $wallet = $user->wallet()->first();
        $balance = $wallet?->balance ?? 0;
        $points = $wallet?->points ?? 0;

        $this->sendMessage(
            $botToken,
            $chatId,
            "Wallet user {$user->email} (ID {$user->id})\nSaldo: Rp".number_format($balance, 0, ',', '.')."\nPoin: ".number_format($points)
        );

        return response()->json(['status' => 'ok', 'wallet' => ['balance' => $balance, 'points' => $points]]);
    }

    private function handleUsers(string $botToken, string $chatId): JsonResponse
    {
        $totalUsers = User::count();
        $totalAdmins = User::where('role', 'admin')->count();

        $this->sendMessage(
            $botToken,
            $chatId,
            "Statistik user:\nTotal user: {$totalUsers}\nAdmin: {$totalAdmins}\nPengguna biasa: ".max($totalUsers - $totalAdmins, 0)
        );

        return response()->json([
            'status' => 'ok',
            'users' => [
                'total' => $totalUsers,
                'admins' => $totalAdmins,
            ],
        ]);
    }

    private function handleResetPassword(string $botToken, string $chatId, array $parts): JsonResponse
    {
        if (count($parts) < 3) {
            $this->sendMessage($botToken, $chatId, 'Format: resetpassword <email> <passwordbaru>');

            return response()->json(['status' => 'invalid_format']);
        }

        [, $email, $newPassword] = $parts;

        if (strlen($newPassword) < 8) {
            $this->sendMessage($botToken, $chatId, 'Password minimal 8 karakter.');

            return response()->json(['status' => 'invalid_password']);
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->sendMessage($botToken, $chatId, "User dengan email {$email} tidak ditemukan.");

            return response()->json(['status' => 'user_not_found']);
        }

        $user->update(['password' => $newPassword]);

        $this->sendMessage(
            $botToken,
            $chatId,
            "Password berhasil direset.\nUser: {$user->name} ({$user->email})"
        );

        return response()->json(['status' => 'ok']);
    }

    private function parseAllowedChatIds(string $raw): Collection
    {
        return collect(preg_split('/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($id) => (string) trim($id))
            ->filter();
    }

    private function sendMessage(string $botToken, string $chatId, string $text): JsonResponse
    {
        Http::asForm()->post(sprintf('https://api.telegram.org/bot%s/sendMessage', $botToken), [
            'chat_id' => $chatId,
            'text' => $text,
        ]);

        return response()->json(['status' => 'sent']);
    }

    private function sumPlatform(Collection $platformGroups, array $needles): int
    {
        return $platformGroups
            ->filter(function ($row) use ($needles) {
                $platform = strtolower($row->platform_norm ?? '');

                foreach ($needles as $needle) {
                    if (str_contains($platform, strtolower($needle))) {
                        return true;
                    }
                }

                return false;
            })
            ->sum('total');
    }

    private function countEmulatorsFromPayload(Collection $rows): int
    {
        $stats = $this->webDeviceStatsFromPayload($rows);

        return $stats['emulator'] ?? 0;
    }

    private function webDeviceStatsFromPayload(Collection $rows): array
    {
        $emulator = 0;
        $active = 0;
        $stopped = 0;

        foreach ($rows as $row) {
            $devicesPayload = $row->devices_payload['devices'] ?? [];

            foreach ($devicesPayload as $device) {
                $isEmulator = false;

                if (isset($device['is_emulator'])) {
                    $isEmulator = (bool) $device['is_emulator'];
                } elseif (isset($device['emulator'])) {
                    $isEmulator = (bool) $device['emulator'];
                } elseif (isset($device['type'])) {
                    $isEmulator = str_contains(strtolower((string) $device['type']), 'emulator');
                }

                if ($isEmulator) {
                    $emulator++;
                }

                $status = strtolower((string) ($device['status'] ?? ''));
                if (str_contains($status, 'active')) {
                    $active++;
                } elseif (str_contains($status, 'stop')) {
                    $stopped++;
                }
            }
        }

        return [
            'emulator' => $emulator,
            'active' => $active,
            'stopped' => $stopped,
        ];
    }
}
