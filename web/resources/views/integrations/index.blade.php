@extends('layouts.app')

@php
    /** @var \Illuminate\Support\Collection|\App\Models\Integration[] $integrations */
    $activeIntegration = $integrations->firstWhere('slug', $activeIntegrationSlug) ?? $integrations->first();
    $values = $activeIntegration ? ($settingsByIntegration[$activeIntegration->slug] ?? collect()) : collect();
    $statusOptions = [
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
    ];
    $telegramCommands = [
        'chatid' => 'Balas dengan chat ID Anda.',
        'topup <email|user_id> <amount>' => 'Topup saldo berdasarkan email atau user id.',
        'wallet <email|user_id>' => 'Cek saldo dan poin wallet user.',
        'users' => 'Statistik total user & admin.',
        'ad <nama> | <url> | <gambar> | <harga>' => 'Tambah item ads sederhana.',
        'help' => 'Tampilkan bantuan perintah.',
        'ping' => 'Cek status bot.',
        'devices' => 'Total device aktif 1 jam terakhir.',
    ];
@endphp

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h1 class="h4 mb-0">Integrations</h1>
                        <small class="text-muted">Kelola integrasi eksternal seperti bot, chat, atau pembayaran.</small>
                    </div>
                    @if ($activeIntegration)
                        <div class="text-muted small text-end">
                            <div>Dibuat: {{ $activeIntegration->created_at?->format('Y-m-d') ?? '—' }}</div>
                            <div>Update: {{ $activeIntegration->updated_at?->diffForHumans() ?? '—' }}</div>
                        </div>
                    @endif
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                <ul class="nav nav-tabs mb-4">
                    @foreach ($integrations as $integration)
                        <li class="nav-item">
                            <a
                                class="nav-link {{ $activeIntegration?->slug === $integration->slug ? 'active' : '' }}"
                                href="{{ route('integrations.index', ['integration' => $integration->slug]) }}"
                            >
                                {{ $integration->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($activeIntegration)
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h2 class="h5 mb-1">{{ $activeIntegration->name }}</h2>
                                    <p class="mb-1 text-muted">{{ $activeIntegration->description }}</p>
                                </div>
                                <span class="badge text-bg-secondary text-uppercase">{{ $activeIntegration->slug }}</span>
                            </div>

                            <div class="row">
                                <div class="col-lg-7">
                                    <form method="POST" action="{{ route('integrations.update', $activeIntegration) }}">
                                        @csrf
                                        @method('PUT')

                                        @if ($errors->any())
                                            <div class="alert alert-danger">
                                                {{ __('Please fix the errors below.') }}
                                            </div>
                                        @endif

                                        @if ($activeIntegration->slug === 'telegram-bot')
                                            <div class="mb-3">
                                                <label for="status" class="form-label">Aktifkan Bot</label>
                                                <select id="status" name="settings[status]" class="form-select">
                                                    @foreach ($statusOptions as $optionValue => $optionLabel)
                                                        <option value="{{ $optionValue }}" @selected(old('settings.status', $values['status'] ?? 'inactive') === $optionValue)>
                                                            {{ $optionLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label for="allowed_chat_ids" class="form-label">Chat ID diizinkan (Topup)</label>
                                                <textarea
                                                    id="allowed_chat_ids"
                                                    name="settings[allowed_chat_ids]"
                                                    rows="3"
                                                    class="form-control"
                                                    placeholder="123456, 987654"
                                                >{{ old('settings.allowed_chat_ids', $values['allowed_chat_ids'] ?? '') }}</textarea>
                                                <div class="form-text">Pisahkan dengan koma/spasi. Hanya chat ID ini yang boleh menambah saldo via bot.</div>
                                            </div>

                                            <div class="mb-3">
                                                <label for="bot_token" class="form-label">Bot Token</label>
                                                <input
                                                    type="text"
                                                    id="bot_token"
                                                    name="settings[bot_token]"
                                                    class="form-control"
                                                    value="{{ old('settings.bot_token', $values['bot_token'] ?? '') }}"
                                                    placeholder="5734059061:AAF8v5frwVuULI96OCcOKwrEa2fU1yk--7A"
                                                >
                                            </div>

                                            <div class="mb-4">
                                                <label for="webhook_url" class="form-label">Webhook URL</label>
                                                <input
                                                    type="text"
                                                    id="webhook_url"
                                                    name="settings[webhook_url]"
                                                    class="form-control"
                                                    value="{{ old('settings.webhook_url', $values['webhook_url'] ?? '') }}"
                                                    placeholder="https://example.com/webhook/telegram"
                                                >
                                            </div>

                                            <div class="d-flex justify-content-end">
                                                <button type="submit" class="btn btn-primary">Simpan</button>
                                            </div>
                                        @elseif($activeIntegration->slug === 'whatsapp')
                                            <div class="mb-3">
                                                <label for="status" class="form-label">Status Integrasi</label>
                                                <select id="status" name="settings[status]" class="form-select">
                                                    @foreach ($statusOptions as $optionValue => $optionLabel)
                                                        <option value="{{ $optionValue }}" @selected(old('settings.status', $values['status'] ?? 'inactive') === $optionValue)>
                                                            {{ $optionLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label for="whatsapp_number" class="form-label">Nomor WhatsApp</label>
                                                <input
                                                    type="text"
                                                    id="whatsapp_number"
                                                    name="settings[whatsapp_number]"
                                                    class="form-control"
                                                    value="{{ old('settings.whatsapp_number', $values['whatsapp_number'] ?? '') }}"
                                                    placeholder="+62xxxxxxxxx"
                                                >
                                            </div>

                                            <div class="mb-3">
                                                <label for="whatsapp_api_key" class="form-label">API Key / Token</label>
                                                <input
                                                    type="text"
                                                    id="whatsapp_api_key"
                                                    name="settings[whatsapp_api_key]"
                                                    class="form-control"
                                                    value="{{ old('settings.whatsapp_api_key', $values['whatsapp_api_key'] ?? '') }}"
                                                    placeholder="API key dari penyedia gateway WA"
                                                >
                                            </div>

                                            <div class="mb-4">
                                                <label for="whatsapp_webhook_url" class="form-label">Webhook URL</label>
                                                <input
                                                    type="text"
                                                    id="whatsapp_webhook_url"
                                                    name="settings[whatsapp_webhook_url]"
                                                    class="form-control"
                                                    value="{{ old('settings.whatsapp_webhook_url', $values['whatsapp_webhook_url'] ?? '') }}"
                                                    placeholder="https://example.com/webhook/whatsapp"
                                                >
                                            </div>
                                            <div class="d-flex justify-content-end">
                                                <button type="submit" class="btn btn-primary">Simpan</button>
                                            </div>
                                        @else
                                            <div class="mb-3">
                                                <label for="status" class="form-label">Status Integrasi</label>
                                                <select id="status" name="settings[status]" class="form-select">
                                                    @foreach ($statusOptions as $optionValue => $optionLabel)
                                                        <option value="{{ $optionValue }}" @selected(old('settings.status', $values['status'] ?? 'inactive') === $optionValue)>
                                                            {{ $optionLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label for="provider" class="form-label">Provider</label>
                                                <input
                                                    type="text"
                                                    id="provider"
                                                    name="settings[provider]"
                                                    class="form-control"
                                                    value="{{ old('settings.provider', $values['provider'] ?? '') }}"
                                                    placeholder="Midtrans / Xendit / Tripay"
                                                >
                                            </div>

                                            <div class="mb-3">
                                                <label for="public_key" class="form-label">Public/Client Key</label>
                                                <input
                                                    type="text"
                                                    id="public_key"
                                                    name="settings[public_key]"
                                                    class="form-control"
                                                    value="{{ old('settings.public_key', $values['public_key'] ?? '') }}"
                                                    placeholder="Public key"
                                                >
                                            </div>

                                            <div class="mb-4">
                                                <label for="secret_key" class="form-label">Secret Key</label>
                                                <input
                                                    type="text"
                                                    id="secret_key"
                                                    name="settings[secret_key]"
                                                    class="form-control"
                                                    value="{{ old('settings.secret_key', $values['secret_key'] ?? '') }}"
                                                    placeholder="Secret key"
                                                >
                                            </div>

                                            <div class="mb-4">
                                                <label for="callback_url" class="form-label">Callback/Return URL</label>
                                                <input
                                                    type="text"
                                                    id="callback_url"
                                                    name="settings[callback_url]"
                                                    class="form-control"
                                                    value="{{ old('settings.callback_url', $values['callback_url'] ?? '') }}"
                                                    placeholder="https://example.com/payment/callback"
                                                >
                                            </div>
                                            <div class="d-flex justify-content-end">
                                                <button type="submit" class="btn btn-primary">Simpan</button>
                                            </div>
                                        @endif
                                    </form>
                                    @if ($activeIntegration && $activeIntegration->slug === 'telegram-bot')
                                        <div class="mt-4 p-3 border rounded bg-white">
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <h3 class="h6 mb-0">Webhook Telegram</h3>
                                                <span class="badge text-bg-light">Set Enable Webhook</span>
                                            </div>
                                            <form method="POST" action="{{ route('integrations.telegram.webhook') }}">
                                                @csrf

                                                <div class="mb-3">
                                                    <label for="webhook_bot_token" class="form-label">Bot Token</label>
                                                    <input
                                                        type="text"
                                                        id="webhook_bot_token"
                                                        name="bot_token"
                                                        class="form-control @error('bot_token', 'webhook') is-invalid @enderror"
                                                        value="{{ old('bot_token', old('settings.bot_token', $values['bot_token'] ?? '')) }}"
                                                        placeholder="5734059061:AAF8v5frwVuULI96OCcOKwrEa2fU1yk--7A"
                                                    >
                                                    @error('bot_token', 'webhook')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>

                                                <div class="mb-3">
                                                    <label for="webhook_url_setup" class="form-label">Webhook URL</label>
                                                    <input
                                                        type="text"
                                                        id="webhook_url_setup"
                                                        name="webhook_url"
                                                        class="form-control @error('webhook_url', 'webhook') is-invalid @enderror"
                                                        value="{{ old('webhook_url', old('settings.webhook_url', $values['webhook_url'] ?? '')) }}"
                                                        placeholder="https://example.com/webhook/telegram"
                                                    >
                                                    @error('webhook_url', 'webhook')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>

                                                @if ($errors->webhook->any())
                                                    <div class="alert alert-danger">
                                                        {{ $errors->webhook->first() }}
                                                    </div>
                                                @endif

                                                <button type="submit" class="btn btn-outline-primary w-100">Enable Webhook</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                                <div class="col-lg-5">
                                    <div class="card shadow-sm mb-3">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <h3 class="h6 mb-0">Test Kirim Pesan</h3>
                                                <span class="badge text-bg-light">Telegram</span>
                                            </div>
                                            @if ($errors->telegramTest->any())
                                                <div class="alert alert-danger">
                                                    {{ $errors->telegramTest->first() }}
                                                </div>
                                            @endif
                                            @if (session('telegram_test_status'))
                                                <div class="alert alert-success">
                                                    {{ session('telegram_test_status') }}
                                                </div>
                                            @endif
                                            <form method="POST" action="{{ route('integrations.telegram.test') }}">
                                                @csrf
                                                <div class="mb-3">
                                                    <label for="test_bot_token" class="form-label">Bot Token</label>
                                                    <input
                                                        type="text"
                                                        id="test_bot_token"
                                                        name="bot_token"
                                                        class="form-control @error('bot_token', 'telegramTest') is-invalid @enderror"
                                                        value="{{ old('bot_token', $values['bot_token'] ?? '') }}"
                                                        placeholder="5734059061:AAF8v5frwVuULI96OCcOKwrEa2fU1yk--7A"
                                                    >
                                                    @error('bot_token', 'telegramTest')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <div class="mb-3">
                                                    <label for="test_chat_id" class="form-label">Chat ID</label>
                                                    <input
                                                        type="text"
                                                        id="test_chat_id"
                                                        name="chat_id"
                                                        class="form-control @error('chat_id', 'telegramTest') is-invalid @enderror"
                                                        value="{{ old('chat_id') }}"
                                                        placeholder="123456789"
                                                    >
                                                    @error('chat_id', 'telegramTest')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <div class="mb-3">
                                                    <label for="test_message" class="form-label">Pesan</label>
                                                    <textarea
                                                        id="test_message"
                                                        name="message"
                                                        rows="3"
                                                        class="form-control @error('message', 'telegramTest') is-invalid @enderror"
                                                        placeholder="Teks pesan"
                                                    >{{ old('message') }}</textarea>
                                                    @error('message', 'telegramTest')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <button type="submit" class="btn btn-success w-100">Kirim Pesan</button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="card bg-light border-0">
                                        <div class="card-body">
                                            <h3 class="h6">Catatan</h3>
                                            @if ($activeIntegration->slug === 'telegram-bot')
                                                <p class="small mb-3">URL webhook untuk Telegram: <code>{{ route('webhook.telegram') }}</code></p>
                                                <ul class="small text-muted mb-3">
                                                    <li>Pastikan bot token benar dan webhook URL bisa diakses publik.</li>
                                                    <li>Hanya chat ID yang diizinkan yang dapat memproses perintah topup.</li>
                                                </ul>
                                                <div class="alert alert-info small mb-0">
                                                    Gunakan kolom "Chat ID diizinkan" untuk membatasi akses. Pisahkan dengan koma/spasi.
                                                </div>
                                                <hr>
                                                <h4 class="h6">Bot Commands</h4>
                                                <ul class="small mb-0">
                                                    @foreach ($telegramCommands as $command => $description)
                                                        <li><code>{{ $command }}</code>: {{ $description }}</li>
                                                    @endforeach
                                                </ul>
                                            @elseif($activeIntegration->slug === 'whatsapp')
                                                <ul class="small text-muted mb-3">
                                                    <li>Masukkan nomor WhatsApp dengan kode negara.</li>
                                                    <li>Siapkan webhook untuk menerima status pesan atau event lainnya.</li>
                                                    <li>API key/token mengikuti penyedia gateway WA yang digunakan.</li>
                                                </ul>
                                                <div class="alert alert-info small mb-0">
                                                    Contoh webhook: <code>https://domainmu.com/webhook/whatsapp</code>.
                                                </div>
                                            @else
                                                <ul class="small text-muted mb-3">
                                                    <li>Provider bisa diisi Midtrans, Xendit, Tripay, atau lainnya.</li>
                                                    <li>Public key digunakan di frontend, secret key simpan aman di server.</li>
                                                    <li>Pastikan callback URL terdaftar di dashboard penyedia.</li>
                                                </ul>
                                                <div class="alert alert-info small mb-0">
                                                    Simpan credential di sini untuk dipakai layanan pembayaran/topup.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
