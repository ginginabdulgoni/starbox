@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h1 class="h4 fw-semibold mb-0">Tambah rekening topup</h1>
            <a href="{{ route('topup-accounts.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form action="{{ route('topup-accounts.store') }}" method="POST">
                    @include('topup-accounts.form', ['account' => new \App\Models\TopupAccount()])
                </form>
            </div>
        </div>
    </div>
@endsection
