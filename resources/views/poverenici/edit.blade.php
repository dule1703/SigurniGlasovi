@extends('layouts.app')

@section('title', 'Izmena poverenika')

@section('content')
<div class="row">
  <div class="col-lg-10 col-xl-8 mx-auto">

    @if(session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
      </div>
    @endif

    <div class="card shadow-sm">
      <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Izmena poverenika</strong>
        <a href="{{ route('admin.poverenici') }}" class="btn btn-sm btn-outline-secondary">⬅ Nazad na tabelu</a>
      </div>

      <div class="card-body">
        <form method="POST" action="{{ route('admin.poverenici.update', $poverenik->id) }}" autocomplete="off">
          @csrf @method('PUT')

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Ime</label>
              <input name="ime" class="form-control" value="{{ old('ime', $poverenik->ime) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Prezime</label>
              <input name="prezime" class="form-control" value="{{ old('prezime', $poverenik->prezime) }}" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">JMBG <small class="text-muted">(obavezno ako nema datum)</small></label>
              <input name="jmbg" class="form-control" value="{{ old('jmbg', $poverenik->jmbg) }}" minlength="13" maxlength="13">
            </div>
            <div class="col-md-6">
              <label class="form-label">Datum rođenja <small class="text-muted">(obavezno ako nema JMBG)</small></label>
              <input type="date" name="datum_rodj" class="form-control" value="{{ old('datum_rodj', optional($poverenik->datum_rodj)->format('Y-m-d')) }}">
            </div>

            <div class="col-md-6">
              <label class="form-label">Adresa</label>
              <input name="adresa" class="form-control" value="{{ old('adresa', $poverenik->adresa) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Telefon</label>
              <input name="telefon" class="form-control" value="{{ old('telefon', $poverenik->telefon) }}" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="{{ old('email', $poverenik->email) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Biralište</label>
              <input name="biraliste" class="form-control" value="{{ old('biraliste', $poverenik->biraliste) }}" required>
            </div>

            <div class="col-md-4">
              <label class="form-label">Nivo</label>
              <select name="nivo" class="selectpicker w-100" data-live-search="true" required
                      {{ count($allowedNivoi)===1 ? 'readonly disabled' : '' }}>
                @foreach($allowedNivoi as $lvl)
                  <option value="{{ $lvl }}" {{ old('nivo', $poverenik->nivo)===$lvl ? 'selected' : '' }}>{{ ucfirst($lvl) }}</option>
                @endforeach
              </select>
              @if(count($allowedNivoi)===1)
                <input type="hidden" name="nivo" value="{{ $allowedNivoi[0] }}">
              @endif
            </div>

            {{-- Okrug: admin bira; okružni fiksan --}}
            @php $currOkrugId = optional($poverenik->poverenistvo)->okrug_id; @endphp
            @if(empty($userOkrugId))
              <div class="col-md-4">
                <label class="form-label">Okrug</label>
                <select id="selOkrug" class="selectpicker w-100" data-live-search="true" data-none-selected-text="— Izaberi okrug —" required>
                  <option value=""></option>
                  @foreach($okruzi as $ok)
                    <option value="{{ $ok->id }}" {{ (old('selOkrug', $currOkrugId) == $ok->id) ? 'selected' : '' }}>{{ $ok->naziv }}</option>
                  @endforeach
                </select>
                <input type="hidden" name="okrug_id" id="okrug_id" value="{{ old('okrug_id', $currOkrugId) }}">
              </div>
            @else
              <div class="col-md-4">
                <label class="form-label">Okrug</label>
                <input class="form-control" value="{{ $okruzi->firstWhere('id',$userOkrugId)->naziv ?? '—' }}" disabled>
                <input type="hidden" id="okrug_id_fixed" value="{{ $userOkrugId }}">
                <input type="hidden" name="okrug_id" id="okrug_id" value="{{ $userOkrugId }}">
              </div>
            @endif

            <div class="col-md-4">
              <label class="form-label">Povereništvo</label>
              <select id="selPoverenistvo" name="poverenistvo_id" class="selectpicker w-100"
                      data-live-search="true" data-none-selected-text="— Izaberi —" required disabled>
                <option value=""></option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Korisničko ime</label>
              <input name="username" class="form-control" value="{{ old('username', $poverenik->username) }}" required>
            </div>
          </div>

          <div class="mt-4 d-flex gap-2">
            <button class="btn btn-primary">Sačuvaj izmene</button>
            <a href="{{ route('admin.poverenici') }}" class="btn btn-outline-secondary">Otkaži</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
  <script>
    window.URLS = { availablePoverenistva: "{{ route('api.poverenistva.available') }}" };
    window.POVERENICI_PAGE = {
      userOkrugId: {!! $userOkrugId ? (int)$userOkrugId : 'null' !!},
      oldPoverenistvoId: {!! (int) old('poverenistvo_id', $poverenik->poverenistvo_id) !!},
      includePoverenistvoId: {!! (int) ($poverenik->poverenistvo_id ?? 0) !!}
    };
  </script>
  <script src="{{ asset('js/poverenici.js') }}"></script>
@endpush
