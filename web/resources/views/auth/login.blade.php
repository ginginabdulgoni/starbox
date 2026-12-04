@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm border-0 mt-4">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 48px; height: 48px;">
                                SB
                            </div>
                            <h1 class="h4 mb-1">Welcome back</h1>
                            <p class="text-muted mb-0">Sign in to continue to Starbox</p>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success small">{{ session('status') }}</div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger small">
                                {{ __('Please review the highlighted fields below.') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    required
                                    autofocus
                                    class="form-control @error('email') is-invalid @enderror"
                                    placeholder="you@example.com"
                                >
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    class="form-control @error('password') is-invalid @enderror"
                                    placeholder="••••••••"
                                >
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                <div class="small text-muted">
                                    <a href="{{ route('register') }}" class="text-decoration-none">Create account</a>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                Sign in
                            </button>
                        </form>
                    </div>
                </div>

                <p class="text-center text-muted small mt-3 mb-0">
                    By signing in you agree to our <a href="#" class="text-decoration-none">Terms</a> and
                    <a href="#" class="text-decoration-none">Privacy Policy</a>.
                </p>
            </div>
        </div>
    </div>
@endsection
