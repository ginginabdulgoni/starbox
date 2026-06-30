@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h1 class="h4 mb-0">{{ $user->name }}</h1>
                        <span class="badge text-bg-secondary text-uppercase">{{ $user->role }}</span>
                    </div>
                    @if (auth()->user()->role === 'admin')
                        <div class="d-flex gap-2">
                            <a href="{{ route('users.edit', $user) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                            <form action="{{ route('users.destroy', $user) }}" method="POST" onsubmit="return confirm('Delete this user?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    @endif
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <dl class="row mb-0 gy-3">
                            <dt class="col-sm-3 text-muted">Email</dt>
                            <dd class="col-sm-9">{{ $user->email }}</dd>

                            <dt class="col-sm-3 text-muted">Joined</dt>
                            <dd class="col-sm-9">{{ $user->created_at?->format('d M Y') }}</dd>

                            <dt class="col-sm-3 text-muted">Subscribed Package</dt>
                            <dd class="col-sm-9">{{ $user->package?->name ?? '—' }}</dd>
                        </dl>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h2 class="h6 mb-0">Active Plan</h2>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0 gy-2">
                            <dt class="col-sm-4 text-muted">Plan</dt>
                            <dd class="col-sm-8">{{ $user->package?->name ?? '—' }}</dd>
                            <dt class="col-sm-4 text-muted">Price</dt>
                            <dd class="col-sm-8">{{ $user->package?->price_display ?? ($user->package ? 'Rp'.number_format($user->package->price, 0, ',', '.') : '—') }}</dd>
                            <dt class="col-sm-4 text-muted">Device limit</dt>
                            <dd class="col-sm-8">
                                @if ($user->package?->is_device_limit_unlimited)
                                    Unlimited
                                @elseif(! is_null($user->package?->device_limit))
                                    {{ $user->package->device_limit }} devices
                                @else
                                    —
                                @endif
                            </dd>
                            <dt class="col-sm-4 text-muted">Expires</dt>
                            <dd class="col-sm-8">
                                {{ $user->package_expires_at ? $user->package_expires_at->diffForHumans() . ' (' . $user->package_expires_at->format('d M Y') . ')' : '—' }}
                            </dd>
                        </dl>
                    </div>
                </div>

                @if ($user->wallet)
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h2 class="h6 mb-0">Wallet</h2>
                            <a href="{{ route('wallets.show', $user->wallet) }}" class="btn btn-outline-primary btn-sm">Open wallet</a>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0 gy-2">
                                <dt class="col-sm-4 text-muted">Wallet number</dt>
                                <dd class="col-sm-8">{{ $user->wallet->wallet_number ?? '—' }}</dd>
                                <dt class="col-sm-4 text-muted">Balance</dt>
                                <dd class="col-sm-8">Rp{{ number_format($user->wallet->balance ?? 0, 0, ',', '.') }}</dd>
                                <dt class="col-sm-4 text-muted">Points</dt>
                                <dd class="col-sm-8">{{ number_format($user->wallet->points ?? 0) }}</dd>
                            </dl>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
