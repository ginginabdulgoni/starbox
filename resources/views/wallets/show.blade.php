@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h1 class="h4 fw-semibold mb-0">{{ $wallet->user?->name ?? 'Wallet' }}</h1>
                        <p class="text-muted mb-0">{{ $wallet->wallet_number ?? '—' }}</p>
                    </div>
                    @if (auth()->user()?->role === 'admin')
                        <a href="{{ route('wallets.index') }}" class="btn btn-outline-secondary btn-sm">All wallets</a>
                    @endif
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row gy-3">
                            <div class="col-sm-6">
                                <p class="text-muted text-uppercase small mb-1">Saldo</p>
                                <p class="h3 mb-0">Rp{{ number_format($wallet->balance ?? 0, 0, ',', '.') }}</p>
                            </div>
                            <div class="col-sm-6">
                                <p class="text-muted text-uppercase small mb-1">Points</p>
                                <p class="h3 mb-0">{{ number_format($wallet->points ?? 0) }}</p>
                            </div>
                            <div class="col-sm-6">
                                <p class="text-muted text-uppercase small mb-1">Pemilik</p>
                                <p class="mb-0">{{ $wallet->user?->email ?? '—' }}</p>
                            </div>
                            <div class="col-sm-6">
                                <p class="text-muted text-uppercase small mb-1">Diperbarui</p>
                                <p class="mb-0">{{ $wallet->updated_at?->diffForHumans() ?? '—' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($topupAccounts->isNotEmpty())
                    @php
                        $channelLabels = [
                            'bank' => 'Bank Transfer',
                            'ewallet' => 'E-Wallet',
                            'paypal' => 'PayPal',
                        ];
                    @endphp
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h2 class="h6 mb-0">Informasi rekening top up</h2>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small mb-3">Lakukan transfer ke salah satu rekening berikut lalu kirim bukti pembayaran ke admin untuk proses top up.</p>
                            <div class="vstack gap-3">
                                @foreach ($topupAccounts as $account)
                                    <div class="border rounded p-3">
                                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                            <div>
                                                <p class="text-uppercase small text-muted mb-1">{{ $channelLabels[$account->channel] ?? strtoupper($account->channel) }}</p>
                                                <h3 class="h6 mb-0">{{ $account->provider_name }}</h3>
                                            </div>
                                            @if ($account->logo_path)
                                                <img src="{{ $account->logo_path }}" alt="{{ $account->provider_name }}" class="rounded" style="max-height:40px;">
                                            @endif
                                        </div>
                                        <dl class="row mb-0 mt-3 gy-1">
                                            <dt class="col-sm-4 text-muted">Atas nama</dt>
                                            <dd class="col-sm-8">{{ $account->account_name }}</dd>
                                            <dt class="col-sm-4 text-muted">Nomor / ID</dt>
                                            <dd class="col-sm-8">{{ $account->account_number ?? '—' }}</dd>
                                        </dl>
                                        @if ($account->instructions)
                                            <div class="alert alert-secondary mt-3 mb-0 small">
                                                {!! nl2br(e($account->instructions)) !!}
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                @if (auth()->user()?->role === 'admin')
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h2 class="h6 mb-0">Top up / Adjust balance</h2>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('wallets.topup', $wallet) }}" method="POST" class="row g-3">
                                @csrf
                                <div class="col-md-4">
                                    <label for="type" class="form-label">Jenis transaksi</label>
                                    <select class="form-select" id="type" name="type">
                                        <option value="topup" @selected(old('type', 'topup') === 'topup')>Top up saldo</option>
                                        <option value="deduct" @selected(old('type') === 'deduct')>Kurangi saldo</option>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label for="amount" class="form-label">Nominal</label>
                                    <input
                                        type="number"
                                        min="1"
                                        class="form-control @error('amount') is-invalid @enderror"
                                        id="amount"
                                        name="amount"
                                        value="{{ old('amount') }}"
                                        required
                                    >
                                    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="description" class="form-label">Deskripsi</label>
                                    <input
                                        type="text"
                                        class="form-control @error('description') is-invalid @enderror"
                                        id="description"
                                        name="description"
                                        value="{{ old('description') }}"
                                        placeholder="Contoh: Top up manual"
                                    >
                                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="remark" class="form-label">Catatan tambahan</label>
                                    <textarea
                                        id="remark"
                                        name="remark"
                                        rows="3"
                                        class="form-control @error('remark') is-invalid @enderror">{{ old('remark') }}</textarea>
                                    @error('remark')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">Simpan transaksi</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h2 class="h6 mb-0">Riwayat dompet</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Nominal</th>
                                    <th>Deskripsi</th>
                                    <th>Eksekutor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($histories as $history)
                                    <tr>
                                        <td>{{ $history->created_at?->format('d M Y H:i') ?? '—' }}</td>
                                        <td class="text-uppercase small">{{ $history->type }}</td>
                                        <td>Rp{{ number_format($history->amount, 0, ',', '.') }}</td>
                                        <td>
                                            <div>{{ $history->description ?? '—' }}</div>
                                            @if ($history->remark)
                                                <div class="text-muted small">{{ $history->remark }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $history->executor?->name ?? 'System' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada riwayat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white">
                        {{ $histories->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
