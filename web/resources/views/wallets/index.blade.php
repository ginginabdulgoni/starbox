@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">Wallets</h1>
                </div>

                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Wallet number</th>
                                    <th>Balance</th>
                                    <th>Points</th>
                                    <th>Updated</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($wallets as $wallet)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $wallet->user?->name ?? '—' }}</div>
                                            <div class="text-muted small">{{ $wallet->user?->email ?? '—' }}</div>
                                        </td>
                                        <td class="text-muted">{{ $wallet->wallet_number ?? '—' }}</td>
                                        <td>Rp{{ number_format($wallet->balance ?? 0, 0, ',', '.') }}</td>
                                        <td>{{ number_format($wallet->points ?? 0) }}</td>
                                        <td class="text-muted small">{{ $wallet->updated_at?->diffForHumans() ?? '—' }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('wallets.show', $wallet) }}" class="btn btn-outline-primary btn-sm">View</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada dompet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">
                    {{ $wallets->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
@endsection
