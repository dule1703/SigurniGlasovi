@extends('layouts.app')

@section('content')
    <div class="container-admin text-center">
        <h1 class="mb-4">Dobrodošli, {{ auth()->user()->ime }}!</h1>
        <p class="mb-5">Nivo povereništva: <strong>{{ auth()->user()->nivo }}</strong></p>

        <div class="d-grid gap-4 col-6 mx-auto">
            <a href="{{ route('glasaci.index') }}" class="btn btn-primary btn-lg">Glasači</a>

            {{-- Administraciju vide samo admin i okružni --}}
            @if(in_array(auth()->user()->nivo, ['admin', 'okruzni']))
                <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-lg">Administracija</a>
            @endif
        </div>

        <form method="POST" action="{{ route('logout') }}" class="mt-5">
            @csrf
            <button type="submit" class="btn btn-outline-danger">Odjavi se</button>
        </form>
    </div>
@endsection

</html>
