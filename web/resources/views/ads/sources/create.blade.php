@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">Tambah Sumber Iklan</h1>
                    <a href="{{ route('ads-sources.index') }}" class="btn btn-link">← Kembali</a>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <form action="{{ route('ads-sources.store') }}" method="POST" autocomplete="off">
                            @csrf
                            @include('ads.sources.partials.form')

                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('ads-sources.index') }}" class="btn btn-outline-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
