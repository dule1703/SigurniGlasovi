@extends('layouts.app')

@section('title', 'Kreiranje poverenika')

@section('content')
<div class="row">
  <div class="col-lg-10 col-xl-8 mx-auto">

    @if(session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">
          @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
      </div>
    @endif

    <div class="card shadow-sm">
      <div class="card-header">
        <strong>Unos poverenika</strong>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.poverenici.store') }}" autocomplete="off">
          @csrf

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Ime</label>
              <input name="ime" class="form-control" value="{{ old('ime') }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Prezime</label>
              <input name="prezime" class="form-control" value="{{ old('prezime') }}" required>
            </div>

            <div class="col-md-6">
            <label class="form-label">JMBG <small class="text-muted">(obavezno ako nema datum)</small></label>
            <input name="jmbg" class="form-control" value="{{ old('jmbg') }}" minlength="13" maxlength="13">
            </div>
            <div class="col-md-6">
            <label class="form-label">Datum rođenja <small class="text-muted">(obavezno ako nema JMBG)</small></label>
            <input type="date" name="datum_rodj" class="form-control" value="{{ old('datum_rodj') }}">
            </div>

            <div class="col-md-6">
              <label class="form-label">Adresa</label>
              <input name="adresa" class="form-control" value="{{ old('adresa') }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Telefon</label>
              <input name="telefon" class="form-control" value="{{ old('telefon') }}" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Biralište</label>
              <input name="biraliste" class="form-control" value="{{ old('biraliste') }}" required>
            </div>

                {{-- Nivo (ostaje isto, required) --}}
            <div class="col-md-4">
              <label class="form-label">Nivo</label>
              <select name="nivo" class="selectpicker w-100" data-live-search="true" required
                      {{ count($allowedNivoi)===1 ? 'readonly disabled' : '' }}>
                @foreach($allowedNivoi as $lvl)
                  <option value="{{ $lvl }}" {{ old('nivo')===$lvl ? 'selected' : '' }}>{{ ucfirst($lvl) }}</option>
                @endforeach
              </select>
              @if(count($allowedNivoi)===1)
                <input type="hidden" name="nivo" value="{{ $allowedNivoi[0] }}">
              @endif
            </div>

            {{-- Okrug: ADMIN bira; OKRUŽNI ima fiksan i ne vidi select --}}
            @if(empty($userOkrugId))
              <div class="col-md-4">
                <label class="form-label">Okrug</label>
                <select id="selOkrug"
                        class="selectpicker w-100"
                        data-live-search="true"
                        data-none-selected-text="— Izaberi okrug —"
                        required>
                  <option value=""></option>
                  @foreach($okruzi as $ok)
                    <option value="{{ $ok->id }}" {{ old('selOkrug') == $ok->id ? 'selected' : '' }}>
                      {{ $ok->naziv }}
                    </option>
                  @endforeach
                </select>
                <input type="hidden" name="okrug_id" id="okrug_id" value="">
              </div>
            @else
              <div class="col-md-4">
                <label class="form-label">Okrug</label>
                <input class="form-control" value="{{ $okruzi->firstWhere('id',$userOkrugId)->naziv ?? '—' }}" disabled>
                <input type="hidden" id="okrug_id_fixed" value="{{ $userOkrugId }}">
                <input type="hidden" name="okrug_id" id="okrug_id" value="{{ $userOkrugId }}">
              </div>
            @endif

            {{-- Povereništvo (opštine u izabranom okrugu) --}}
            <div class="col-md-4">
              <label class="form-label">Povereništvo (slobodna)</label>
              <select id="selPoverenistvo" name="poverenistvo_id"
                      class="selectpicker w-100"
                      data-live-search="true"
                      data-none-selected-text="— Izaberi —"
                      required disabled>
                <option value=""></option>
              </select>
            </div>


            <hr class="mt-3">

            <div class="col-md-6">
              <label class="form-label">Korisničko ime</label>
              <input name="username" class="form-control" value="{{ old('username') }}" required>
            </div>
          </div>

          <div class="mt-4 d-flex gap-2">
            <button class="btn btn-primary">Sačuvaj</button>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Otkaži</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@endsection

@push('scripts')
  {{-- Expose URLs and OLD values to external JS --}}
  <script>
    window.URLS = {
      availablePoverenistva: "{{ route('api.poverenistva.available') }}"
    };
    window.POVERENICI_PAGE = {
      userOkrugId: {!! $userOkrugId ? (int)$userOkrugId : 'null' !!},
      oldPoverenistvoId: {!! old('poverenistvo_id') ? (int)old('poverenistvo_id') : 'null' !!}
    };
  </script>
  <script src="{{ asset('js/poverenici.js') }}"></script>
@endpush
