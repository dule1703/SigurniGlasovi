@extends('layouts.app')

@section('content')

    <div class="container-admin text-center">
        
        <h1 class="mb-5">Administracija</h1>

        <div class="d-grid gap-4 col-6 mx-auto">
            <a href="{{ route('admin.poverenistva') }}" class="btn btn-primary btn-lg">Administracija Povereništava (Okruga)</a>
           <a href="{{ route('admin.poverenici') }}" class="btn btn-secondary btn-lg">Administracija Poverenika</a>
        </div>

        <a href="{{ route('dashboard') }}" class="btn btn-outline-dark mt-5">⬅ Nazad na Dashboard</a>
    </div>
@endsection

</html>
