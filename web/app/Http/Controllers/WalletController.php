<?php

namespace App\Http\Controllers;

use App\Models\TopupAccount;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $wallets = Wallet::query()
            ->with('user')
            ->latest('updated_at')
            ->paginate(20);

        return view('wallets.index', compact('wallets'));
    }

    public function show(Request $request, Wallet $wallet)
    {
        $user = $request->user();

        if ($user?->role !== 'admin' && $wallet->user_id !== $user?->id) {
            abort(403);
        }

        $wallet->load('user.package');
        $histories = $wallet->histories()
            ->with('executor')
            ->latest()
            ->paginate(15);

        $topupAccounts = TopupAccount::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('provider_name')
            ->get();

        return view('wallets.show', compact('wallet', 'histories', 'topupAccounts'));
    }

    public function topUp(Request $request, Wallet $wallet)
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'type' => ['required', Rule::in(['topup', 'deduct'])],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
            'remark' => ['nullable', 'string'],
        ]);

        if ($data['type'] === 'deduct' && $wallet->balance < $data['amount']) {
            return back()
                ->withErrors(['amount' => 'Saldo dompet tidak mencukupi untuk pengurangan.'])
                ->withInput();
        }

        DB::transaction(function () use ($wallet, $data, $request) {
            $delta = $data['type'] === 'topup' ? $data['amount'] : -$data['amount'];

            $lockedWallet = Wallet::query()->whereKey($wallet->getKey())->lockForUpdate()->first();

            if (! $lockedWallet) {
                abort(404);
            }

            $lockedWallet->forceFill([
                'balance' => max(0, ($lockedWallet->balance ?? 0) + $delta),
            ])->save();

            $lockedWallet->histories()->create([
                'user_id' => $lockedWallet->user_id,
                'type' => $data['type'],
                'amount' => $data['amount'],
                'description' => $data['description'] ?? (
                    $data['type'] === 'topup' ? 'Top up saldo oleh admin' : 'Pengurangan saldo oleh admin'
                ),
                'remark' => $data['remark'],
                'executed_by_id' => $request->user()->id,
            ]);
        });

        return back()->with('status', $data['type'] === 'topup' ? 'Saldo berhasil ditambahkan.' : 'Saldo berhasil dikurangi.');
    }

    private function authorizeAdmin(Request $request): void
    {
        if ($request->user()?->role !== 'admin') {
            abort(403);
        }
    }
}
