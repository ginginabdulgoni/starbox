<?php

use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\AppReleaseDownloadController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TopupAccountController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Api\RemoxTerminalController;
use App\Http\Controllers\RemoxController;
use App\Http\Controllers\StarDeskController;
use App\Http\Controllers\SystemUpdateController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\MikrotikController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('landing');
Route::get('/releases/archive', [LandingController::class, 'archive'])->name('releases.archive');
Route::get('/releases/{app_release}/{platform}', AppReleaseDownloadController::class)
    ->where('platform', 'mac|linux|windows')
    ->name('releases.download');
Route::post('/webhook/telegram', TelegramWebhookController::class)
    ->name('webhook.telegram')
    ->withoutMiddleware([VerifyCsrfToken::class]);

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/device-growth', [DashboardController::class, 'deviceGrowth'])->name('dashboard.device-growth');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::resource('users', UserController::class)
        ->except(['create'])
        ->middleware('admin');
    Route::put('users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password')->middleware('admin');
    Route::resource('packages', PackageController::class);
    Route::resource('app-releases', AppReleaseController::class)->middleware('admin');
    Route::middleware('admin')->group(function () {
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingController::class, 'store'])->name('settings.store');
        Route::resource('integrations', IntegrationController::class)->only(['index', 'update']);
        Route::post('integrations/telegram-bot/webhook', [IntegrationController::class, 'enableTelegramWebhook'])->name('integrations.telegram.webhook');
        Route::post('integrations/telegram-bot/test', [IntegrationController::class, 'sendTelegramTest'])->name('integrations.telegram.test');
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::get('system-update', [SystemUpdateController::class, 'index'])->name('system-update.index');
        Route::post('system-update', [SystemUpdateController::class, 'update'])->name('system-update.update');
    });
    Route::resource('devices', DeviceController::class)->only(['index', 'show', 'destroy']);
    Route::delete('devices-bulk', [DeviceController::class, 'destroyBulk'])->name('devices.destroy-bulk');
    Route::get('devices/{device}/remote', [StarDeskController::class, 'remote'])->name('devices.remote');
    Route::post('stardesk/issue-token', [StarDeskController::class, 'issueToken'])->name('stardesk.issue-token');

    // Remox — SSH/RDP connection manager
    Route::get('remox', [RemoxController::class, 'index'])->name('remox.index');
    Route::post('remox', [RemoxController::class, 'store'])->name('remox.store');
    Route::patch('remox/{remoxConnection}', [RemoxController::class, 'update'])->name('remox.update');
    Route::delete('remox/{remoxConnection}', [RemoxController::class, 'destroy'])->name('remox.destroy');
    // Terminal web — buka terminal SSH/Telnet di browser
    Route::get('remox/{remoxConnection}/terminal', [RemoxController::class, 'terminal'])->name('remox.terminal');
    Route::post('remox/terminal/issue', [RemoxTerminalController::class, 'issue'])->name('remox.terminal.issue');

    // ── MikroTik Manager ───────────────────────────────────────────────────
    Route::get('mikrotik',                   [MikrotikController::class, 'index'])->name('mikrotik.index');
    Route::delete('mikrotik/{mikrotikDevice}', [MikrotikController::class, 'destroy'])->name('mikrotik.destroy');
    Route::post('mikrotik/terminal/issue',   [MikrotikController::class, 'terminalIssue'])->name('mikrotik.terminal.issue');
    Route::middleware('admin')->group(function () {
        Route::get('wallets', [WalletController::class, 'index'])->name('wallets.index');
        Route::post('wallets/{wallet}/topup', [WalletController::class, 'topUp'])->name('wallets.topup');
        Route::resource('topup-accounts', TopupAccountController::class)->except(['show']);
    });
    Route::get('wallets/{wallet}', [WalletController::class, 'show'])->name('wallets.show');
    Route::post('packages/{package}/subscribe', [SubscriptionController::class, 'subscribe'])->name('packages.subscribe');
    Route::post('packages/{package}/renew', [SubscriptionController::class, 'renew'])->name('packages.renew');
});
