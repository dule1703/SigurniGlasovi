@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Povereništva (okruga)</h2>

    <ul class="nav nav-tabs" id="poverenistvoTabs">
        <li class="nav-item"><a class="nav-link active" data-tab="kreiranje" href="#">Kreiranje okruga</a></li>
        <li class="nav-item"><a class="nav-link" data-tab="editovanje" href="#">Editovanje okruga</a></li>
        <li class="nav-item"><a class="nav-link" data-tab="brisanje" href="#">Brisanje okruga</a></li>
    </ul>

    {{-- TAB 1: Kreiranje --}}
    <div class="tab-content mt-3" id="tab-kreiranje">
        <form id="kreiraj-poverenistvo">
            @csrf
            <div class="mb-3">
                <label for="naziv" class="form-label">Naziv okruga:</label>
                <input type="text" id="naziv" name="naziv" class="form-control" required>
            </div>

            <div class="row">
                <div class="col-12 col-md-6 mb-3">
                    <label for="opstine" class="form-label">Slobodne opštine:</label><br>
                    <select id="opstine"
                            class="selectpicker show-tick"
                            multiple
                            data-live-search="true"
                            data-actions-box="true"
                            title="Izaberi opštine"></select>
                </div>
                <div class="col-12 col-md-6 mb-3">
                    <h5 class="mt-0">Izabrane opštine:</h5>
                    <ul id="listaIzabranih" class="list-unstyled"></ul>
                </div>
            </div>

            <div class="mt-3">
                <button class="btn btn-primary" type="submit">Potvrdi unos</button>
            </div>
        </form>
    </div>

    {{-- TAB 2: Editovanje --}}
    <div class="tab-content mt-3 d-none" id="tab-editovanje">
        <form id="edit-poverenistvo">
            @csrf
            <div class="mb-3">
                <label for="edit-okrug" class="form-label">Izaberi okrug:</label><br>
                <select id="edit-okrug" class="selectpicker" data-live-search="true" title="Izaberi okrug"></select>
            </div>

            <div class="mb-3">
                <label for="edit-naziv" class="form-label">Naziv okruga:</label>
                <input type="text" id="edit-naziv" class="form-control" required>
            </div>

            <div class="row">
                <div class="col-12 col-md-6 mb-3">
                    <label for="edit-opstine" class="form-label">Opštine:</label><br>
                    <select id="edit-opstine"
                            class="selectpicker show-tick"
                            multiple
                            data-live-search="true"
                            data-actions-box="true"></select>
                </div>
                <div class="col-12 col-md-6 mb-3">
                    <h5 class="mt-0">Izabrane opštine:</h5>
                    <ul id="editListaIzabranih" class="list-unstyled"></ul>
                </div>
            </div>

            <div><button type="submit" class="btn btn-primary">Sačuvaj izmene</button></div>
        </form>
    </div>

    {{-- TAB 3: Brisanje --}}
    <div class="tab-content mt-3 d-none" id="tab-brisanje">
        <form id="delete-poverenistvo">
            @csrf
            <div class="mb-3">
                <label for="delete-okrug" class="form-label">Izaberi okrug:</label><br>
                <select id="delete-okrug" class="selectpicker" data-live-search="true" title="Izaberi okrug"></select>
            </div>
            <button type="submit" class="btn btn-danger">Obriši okrug</button>
        </form>
    </div>
</div>

@push('scripts')
  <script src="{{ asset('js/poverenistvo.js') }}"></script>
@endpush
@endsection