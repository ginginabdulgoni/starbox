<?php

namespace App\Http\Controllers;

use App\Models\TopupAccount;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TopupAccountController extends Controller
{
    public function index()
    {
        $accounts = TopupAccount::query()
            ->orderBy('sort_order')
            ->orderBy('provider_name')
            ->paginate(20);

        return view('topup-accounts.index', compact('accounts'));
    }

    public function create()
    {
        return view('topup-accounts.create', [
            'channels' => $this->channels(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateAccount($request);
        $data['is_active'] = $request->boolean('is_active', true);

        TopupAccount::create($data);

        return redirect()
            ->route('topup-accounts.index')
            ->with('status', 'Rekening top up berhasil ditambahkan.');
    }

    public function edit(TopupAccount $topupAccount)
    {
        return view('topup-accounts.edit', [
            'account' => $topupAccount,
            'channels' => $this->channels(),
        ]);
    }

    public function update(Request $request, TopupAccount $topupAccount)
    {
        $data = $this->validateAccount($request);
        $data['is_active'] = $request->boolean('is_active', true);

        $topupAccount->update($data);

        return redirect()
            ->route('topup-accounts.index')
            ->with('status', 'Rekening top up berhasil diperbarui.');
    }

    public function destroy(TopupAccount $topupAccount)
    {
        $topupAccount->delete();

        return redirect()
            ->route('topup-accounts.index')
            ->with('status', 'Rekening top up dihapus.');
    }

    private function validateAccount(Request $request): array
    {
        return $request->validate([
            'channel' => ['required', Rule::in(array_keys($this->channels()))],
            'provider_name' => ['required', 'string', 'max:255'],
            'account_name' => ['required', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:255'],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);
    }

    private function channels(): array
    {
        return [
            'bank' => 'Bank Transfer',
            'ewallet' => 'E-Wallet',
            'paypal' => 'PayPal',
        ];
    }
}
