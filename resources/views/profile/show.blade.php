@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h1 class="h4 mb-0">Profil Saya</h1>
                        <small class="text-muted">Kelola informasi akun dan kata sandi.</small>
                    </div>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if (session('password_status'))
                    <div class="alert alert-success">{{ session('password_status') }}</div>
                @endif

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h2 class="h6 mb-0">Informasi Akun</h2>
                    </div>
                    <div class="card-body">
                        @if ($errors->profileUpdate->any())
                            <div class="alert alert-danger">
                                {{ __('Please fix the errors below.') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('profile.update') }}">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="name" class="form-label">Nama</label>
                                <input
                                    type="text"
                                    class="form-control @error('name', 'profileUpdate') is-invalid @enderror"
                                    id="name"
                                    name="name"
                                    value="{{ old('name', $user->name) }}"
                                    required
                                >
                                @error('name', 'profileUpdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input
                                    type="email"
                                    class="form-control @error('email', 'profileUpdate') is-invalid @enderror"
                                    id="email"
                                    name="email"
                                    value="{{ old('email', $user->email) }}"
                                    required
                                >
                                @error('email', 'profileUpdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="phone_code" class="form-label">Kode Telepon</label>
                                    <input
                                        type="text"
                                        class="form-control @error('phone_code', 'profileUpdate') is-invalid @enderror"
                                        id="phone_code"
                                        name="phone_code"
                                        value="{{ old('phone_code', $user->phone_code) }}"
                                    >
                                    @error('phone_code', 'profileUpdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-8 mb-3">
                                    <label for="phone" class="form-label">Nomor Telepon</label>
                                    <input
                                        type="text"
                                        class="form-control @error('phone', 'profileUpdate') is-invalid @enderror"
                                        id="phone"
                                        name="phone"
                                        value="{{ old('phone', $user->phone) }}"
                                    >
                                    @error('phone', 'profileUpdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h2 class="h6 mb-0">Ubah Password</h2>
                    </div>
                    <div class="card-body">
                        @if ($errors->passwordUpdate->any())
                            <div class="alert alert-danger">
                                {{ __('Please fix the errors below.') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('profile.password') }}">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="current_password" class="form-label">Password Saat Ini</label>
                                <input
                                    type="password"
                                    class="form-control @error('current_password', 'passwordUpdate') is-invalid @enderror"
                                    id="current_password"
                                    name="current_password"
                                    required
                                    autocomplete="current-password"
                                >
                                @error('current_password', 'passwordUpdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password Baru</label>
                                <input
                                    type="password"
                                    class="form-control @error('password', 'passwordUpdate') is-invalid @enderror"
                                    id="password"
                                    name="password"
                                    required
                                    autocomplete="new-password"
                                >
                                @error('password', 'passwordUpdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-4">
                                <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                                <input
                                    type="password"
                                    class="form-control"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    required
                                    autocomplete="new-password"
                                >
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-outline-primary">Update Password</button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
