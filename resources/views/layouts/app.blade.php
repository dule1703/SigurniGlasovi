<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Aplikacija')</title>

    {{-- jQuery (za bootstrap-select) --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    {{-- Bootstrap / bootstrap-select --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css" rel="stylesheet">

    {{-- Glavni CSS --}}
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">

    {{-- Mesto za dodatne stilove po stranici --}}
    @stack('styles')
</head>
<body class="bg-light">

@php
    $user = auth()->user();
    $nivo = $user?->nivo; // 'admin', 'okruzni', 'opstinski', ...
@endphp

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ route('dashboard') }}"><img src="/image/sg_favicon.png" /></a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div id="mainNav" class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                {{-- Uvek dostupno ulogovanima --}}
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                       href="{{ route('dashboard') }}">Početna</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('glasaci.create') ? 'active' : '' }}"
                       href="{{ route('glasaci.create') }}">Unos glasača</a>
                </li>

                {{-- Administracija: vide admin i okružni --}}
                @if(in_array($nivo, ['admin', 'okruzni']))
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->is('administracija*') ? 'active' : '' }}"
                           href="#" role="button" data-bs-toggle="dropdown">
                            Administracija
                        </a>
                        <ul class="dropdown-menu">
                            {{-- Admin vidi i okruge/poverenistva --}}
                            @if($nivo === 'admin')
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('admin.poverenistva') ? 'active' : '' }}"
                                       href="{{ route('admin.poverenistva') }}">
                                        Povereništva (Okruzi)
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                            @endif

                            {{-- Admin + okruzni: administracija poverenika --}}
                            <li>
                               <a class="dropdown-item {{ request()->routeIs('admin.poverenici*') ? 'active' : '' }}"
                                    href="{{ route('admin.poverenici') }}">
                                    Poverenici
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif
            </ul>

            {{-- Desno: korisnik i odjava --}}
            <ul class="navbar-nav ms-auto">
                @auth
                    <li class="nav-item me-2">
                        <span class="navbar-text">
                            {{ $user->ime }} ({{ $nivo }})
                        </span>
                    </li>
                    <li class="nav-item">
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button class="btn btn-outline-light btn-sm btn-logout" type="submit">Odjavi se</button>
                        </form>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    @yield('content')
</div>

{{-- Bootstrap JS i bootstrap-select --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>

{{-- Mesto za skripte specifične za stranicu--}}
@stack('scripts')
</body>
</html>
