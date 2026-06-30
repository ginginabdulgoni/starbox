@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">Edit Kategori Iklan</h1>
                    <a href="{{ route('ads-categories.index') }}" class="btn btn-link">← Kembali</a>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <form action="{{ route('ads-categories.update', $category) }}" method="POST" autocomplete="off">
                            @csrf
                            @method('PUT')
                            @include('ads.categories.partials.form')

                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('ads-categories.index') }}" class="btn btn-outline-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Update</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
