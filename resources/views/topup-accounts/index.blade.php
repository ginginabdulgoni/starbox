@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h1 class="h4 fw-semibold mb-0">Rekening Topup</h1>
                <p class="text-muted small mb-0">Kelola daftar bank, e-wallet, dan PayPal untuk top up saldo.</p>
            </div>
            <a href="{{ route('topup-accounts.create') }}" class="btn btn-primary btn-sm">Tambah rekening</a>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Channel</th>
                            <th>Provider</th>
                            <th>Account</th>
                            <th>Status</th>
                            <th>Urutan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($accounts as $account)
                            <tr>
                                <td class="text-uppercase small text-muted">{{ $account->channel }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $account->provider_name }}</div>
                                    @if ($account->instructions)
                                        <div class="text-muted small">Instruksi tersedia</div>
                                    @endif
                                </td>
                                <td>
                                    <div>{{ $account->account_name }}</div>
                                    <div class="text-muted small">{{ $account->account_number ?? '—' }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $account->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>{{ $account->sort_order }}</td>
                                <td class="text-end">
                                    <a href="{{ route('topup-accounts.edit', $account) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                                    <form action="{{ route('topup-accounts.destroy', $account) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus rekening ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada rekening top up.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">
                {{ $accounts->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
@endsection
