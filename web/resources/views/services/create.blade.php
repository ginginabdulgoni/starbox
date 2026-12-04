@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">Tambah Layanan</h1>
                    <a href="{{ route('services.index') }}" class="btn btn-link">← Kembali</a>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <form action="{{ route('services.store') }}" method="POST" enctype="multipart/form-data" autocomplete="off">
                            @csrf
                            @include('services.partials.form')

                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('services.index') }}" class="btn btn-outline-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Simpan Layanan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
