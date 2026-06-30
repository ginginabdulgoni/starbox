@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">Users</h1>
                    <span class="text-muted small">{{ $users->total() }} total</span>
                </div>

                @include('partials.free-access-announcement')

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label text-muted text-uppercase small">Role</label>
                                <select name="role" class="form-select">
                                    <option value="">All</option>
                                    <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Admin</option>
                                    <option value="user" @selected(($filters['role'] ?? '') === 'user')>User</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-muted text-uppercase small">Package</label>
                                <select name="package_id" class="form-select">
                                    <option value="">All</option>
                                    @foreach ($packages as $package)
                                        <option value="{{ $package->id }}" @selected(($filters['package_id'] ?? '') == $package->id)>
                                            {{ $package->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-muted text-uppercase small">Search</label>
                                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Name, email, phone">
                            </div>
                            <div class="col-md-2 d-flex gap-2">
                                <button class="btn btn-primary w-100" type="submit">Filter</button>
                                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary" title="Reset filters">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Name</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Package</th>
                                    <th scope="col">Expires</th>
                                    <th scope="col">Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    <tr>
                                        <td>
                                            <a href="{{ route('users.show', $user) }}" class="text-decoration-none fw-semibold">
                                                {{ $user->name }}
                                            </a>
                                        </td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $user->package?->name ?? '—' }}</td>
                                        <td>{{ $user->package_expires_at?->format('d M Y') ?? '—' }}</td>
                                        <td>{{ $user->created_at?->format('d M Y') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No users found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">
                    {{ $users->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
@endsection
