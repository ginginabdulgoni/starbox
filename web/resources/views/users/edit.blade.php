@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">

                @if (session('status'))
                    <div class="alert alert-success mb-3">{{ session('status') }}</div>
                @endif

                <div class="card shadow-sm">
                    <div class="card-body">
                        <h1 class="h4 mb-4">Edit User</h1>

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                {{ __('Please fix the errors below.') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('users.update', $user) }}">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                       id="name" name="name" value="{{ old('name', $user->name) }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                       id="email" name="email" value="{{ old('email', $user->email) }}" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="phone_code" class="form-label">Phone code</label>
                                    <input type="text" class="form-control @error('phone_code') is-invalid @enderror"
                                           id="phone_code" name="phone_code" value="{{ old('phone_code', $user->phone_code) }}">
                                    @error('phone_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-8 mb-3">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="text" class="form-control @error('phone') is-invalid @enderror"
                                           id="phone" name="phone" value="{{ old('phone', $user->phone) }}">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="role" class="form-label">Role</label>
                                <select id="role" name="role" class="form-select @error('role') is-invalid @enderror">
                                    <option value="user" @selected(old('role', $user->role) === 'user')>User</option>
                                    <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                                </select>
                                @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-4">
                                <label for="package_id" class="form-label">Package</label>
                                <select id="package_id" name="package_id" class="form-select @error('package_id') is-invalid @enderror">
                                    <option value="">— Select package —</option>
                                    @foreach ($packages as $package)
                                        <option value="{{ $package->id }}" @selected(old('package_id', $user->package_id) == $package->id)>
                                            {{ $package->name }} ({{ $package->is_device_limit_unlimited ? 'Unlimited' : ($package->device_limit.' devices') }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('package_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-4">
                                <label for="package_expires_at" class="form-label">Package expires at</label>
                                <input
                                    type="datetime-local"
                                    id="package_expires_at"
                                    name="package_expires_at"
                                    value="{{ old('package_expires_at', optional($user->package_expires_at)->format('Y-m-d\TH:i')) }}"
                                    class="form-control @error('package_expires_at') is-invalid @enderror"
                                >
                                @error('package_expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Leave blank to auto-calculate based on selected package.</div>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('users.show', $user) }}" class="btn btn-outline-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">Save changes</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Reset Password --}}
                <div class="card shadow-sm mt-4">
                    <div class="card-body">
                        <h2 class="h5 mb-4">Reset Password</h2>

                        @if ($errors->hasBag('passwordReset'))
                            <div class="alert alert-danger">
                                {{ __('Please fix the errors below.') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('users.password', $user) }}">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="password" class="form-label">Password Baru</label>
                                <input type="password"
                                       class="form-control @error('password', 'passwordReset') is-invalid @enderror"
                                       id="password" name="password" required>
                                @error('password', 'passwordReset')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                                <input type="password"
                                       class="form-control"
                                       id="password_confirmation" name="password_confirmation" required>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-warning">Reset Password</button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
