@extends('layouts.app')

@section('content')
    <div class="container">
        <h1 class="h4 fw-semibold mb-4">Edit Release</h1>

        @if ($errors->any())
            <div class="alert alert-danger">Please fix the errors below.</div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body">
                <form action="{{ route('app-releases.update', $release) }}" method="POST" enctype="multipart/form-data">
                    @include('app_releases.form', ['release' => $release])
                </form>
            </div>
        </div>
    </div>
@endsection
