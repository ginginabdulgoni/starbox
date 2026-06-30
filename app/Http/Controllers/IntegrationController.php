<?php

namespace App\Http\Controllers;

use App\Models\Integration;
use App\Models\IntegrationSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class IntegrationController extends Controller
{
    public function index(Request $request): View
    {
        $integrations = Integration::query()
            ->with('settings')
            ->orderBy('name')
            ->get();

        $activeIntegrationSlug = $request->string('integration')->toString() ?: $integrations->first()?->slug;
        $settingsByIntegration = $integrations->mapWithKeys(function (Integration $integration) {
            return [$integration->slug => $integration->settings->pluck('value', 'key')];
        });

        return view('integrations.index', [
            'integrations' => $integrations,
            'settingsByIntegration' => $settingsByIntegration,
            'activeIntegrationSlug' => $activeIntegrationSlug,
        ]);
    }

    public function update(Request $request, Integration $integration): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['array'],
            'settings.*' => ['nullable', 'string'],
        ]);

        foreach ($validated['settings'] ?? [] as $key => $value) {
            IntegrationSetting::updateOrCreate(
                ['integration_id' => $integration->id, 'key' => $key],
                ['value' => $value]
            );
        }

        return redirect()
            ->route('integrations.index', ['integration' => $integration->slug])
            ->with('status', 'Pengaturan disimpan.');
    }

    public function enableTelegramWebhook(Request $request): RedirectResponse
    {
        $integration = Integration::where('slug', 'telegram-bot')->firstOrFail();

        $validated = $request->validateWithBag('webhook', [
            'bot_token' => ['required', 'string'],
            'webhook_url' => ['required', 'url'],
        ]);

        $endpoint = sprintf('https://api.telegram.org/bot%s/setWebhook', $validated['bot_token']);
        $response = Http::asForm()->post($endpoint, [
            'url' => $validated['webhook_url'],
        ]);

        $wasSuccessful = $response->ok() && ($response->json('ok') === true);

        if (! $wasSuccessful) {
            $description = $response->json('description') ?? $response->body();

            return back()
                ->withErrors(['webhook' => 'Gagal mengaktifkan webhook: '.($description ?: 'unknown error')], 'webhook')
                ->withInput();
        }

        IntegrationSetting::updateOrCreate(
            ['integration_id' => $integration->id, 'key' => 'bot_token'],
            ['value' => $validated['bot_token']]
        );

        IntegrationSetting::updateOrCreate(
            ['integration_id' => $integration->id, 'key' => 'webhook_url'],
            ['value' => $validated['webhook_url']]
        );

        return redirect()
            ->route('integrations.index', ['integration' => $integration->slug])
            ->with('status', 'Webhook Telegram berhasil diaktifkan.');
    }

    public function sendTelegramTest(Request $request): RedirectResponse
    {
        $integration = Integration::where('slug', 'telegram-bot')->firstOrFail();

        $validated = $request->validateWithBag('telegramTest', [
            'bot_token' => ['required', 'string'],
            'chat_id' => ['required', 'string'],
            'message' => ['required', 'string'],
        ]);

        $endpoint = sprintf('https://api.telegram.org/bot%s/sendMessage', $validated['bot_token']);
        $response = Http::asForm()->post($endpoint, [
            'chat_id' => $validated['chat_id'],
            'text' => $validated['message'],
        ]);

        if (! ($response->ok() && $response->json('ok') === true)) {
            $description = $response->json('description') ?? $response->body();

            return back()
                ->withErrors(['message' => 'Gagal mengirim pesan: '.($description ?: 'unknown error')], 'telegramTest')
                ->withInput();
        }

        return redirect()
            ->route('integrations.index', ['integration' => $integration->slug])
            ->with('telegram_test_status', 'Pesan uji berhasil dikirim.');
    }
}
