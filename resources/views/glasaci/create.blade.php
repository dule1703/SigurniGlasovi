@extends('layouts.app')
@section('title','Unos glasača')

@section('content')
<div class="row">
  <div class="col-lg-10 col-xl-8 mx-auto">

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any())
      <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="card shadow-sm">
      <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Unos glasača</strong>
        <a href="{{ route('glasaci.index') }}" class="btn btn-sm btn-outline-secondary">⬅ Lista glasača</a>
      </div>

      <div class="card-body">
        <form method="POST" action="{{ route('glasaci.store') }}" autocomplete="off">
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
              <input name="adresa" class="form-control" value="{{ old('adresa') }}">
            </div>
            <div class="col-md-6">
              <label class="form-label">Telefon</label>
              <input name="telefon" class="form-control" value="{{ old('telefon') }}">
            </div>

            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="{{ old('email') }}">
            </div>
            <div class="col-md-6">
              <label class="form-label">Biralište</label>
              <input name="biraliste" class="form-control" value="{{ old('biraliste') }}">
            </div>
             {{-- Okrug / Povereništvo --}}
            @if(!$userOkrugId && !$userPovId)
              {{-- ADMIN: bira okrug i povereništvo --}}
              <div class="col-md-4">
                <label class="form-label">Okrug</label>
                <select id="selOkrug" class="selectpicker w-100" data-live-search="true"
                        data-none-selected-text="— Izaberi okrug —" required>
                  <option value=""></option>
                  @foreach($okruzi as $ok)
                    <option value="{{ $ok->id }}" {{ old('selOkrug')==$ok->id?'selected':'' }}>{{ $ok->naziv }}</option>
                  @endforeach
                </select>
                <input type="hidden" name="okrug_id" id="okrug_id" value="">
              </div>
              <div class="col-md-4">
                <label class="form-label">Povereništvo (opština)</label>
                <select id="selPoverenistvo" name="poverenistvo_id" class="selectpicker w-100"
                        data-live-search="true" data-none-selected-text="— Izaberi —" required disabled>
                  <option value=""></option>
                </select>
              </div>
            @elseif($userOkrugId && !$userPovId)
              {{-- OKRUŽNI: fiksan okrug, bira povereništvo u tom okrugu --}}
              <div class="col-md-4">
                <label class="form-label">Okrug</label>
                <input class="form-control" value="{{ $okruzi->firstWhere('id',$userOkrugId)->naziv ?? '—' }}" disabled>
                <input type="hidden" id="okrug_id_fixed" value="{{ $userOkrugId }}">
                <input type="hidden" name="okrug_id" id="okrug_id" value="{{ $userOkrugId }}">
              </div>
              <div class="col-md-4">
                <label class="form-label">Povereništvo (opština)</label>
                <select id="selPoverenistvo" name="poverenistvo_id" class="selectpicker w-100"
                        data-live-search="true" data-none-selected-text="— Izaberi —" required disabled>
                  <option value=""></option>
                </select>
              </div>
            @else
              {{-- OPŠTINSKI: fiksno povereništvo --}}
              <div class="col-md-8">
                <label class="form-label">Povereništvo</label>
                <input class="form-control" value="{{ optional(auth()->user()->poverenistvo->opstina)->naziv ?? '—' }}" disabled>
                <input type="hidden" name="poverenistvo_id" value="{{ $userPovId }}">
              </div>
            @endif

            {{-- Nosilac glasova --}}
            <div class="col-md-6">
              <label class="form-label">Status nosioca</label>
              <select id="selTip" name="nosilac_glasova_tip" class="selectpicker w-100" required
                      data-none-selected-text="— Izaberi —">
                <option value=""></option>
                @foreach(['Nosilac','Ima nosioca','Nije nosilac'] as $opt)
                  <option value="{{ $opt }}" {{ old('nosilac_glasova_tip')===$opt?'selected':'' }}>{{ $opt }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Nosilac glasova (ako ima)</label>
              <select id="selNosilac" name="nosilac_glasova_id" class="selectpicker w-100"
                      data-live-search="true" data-none-selected-text="— Izaberi —" disabled>
                <option value=""></option>
                @foreach($nosioci as $n)
                  <option value="{{ $n->id }}" {{ old('nosilac_glasova_id')==$n->id?'selected':'' }}>
                    {{ $n->ime_prezime }}
                  </option>
                @endforeach
              </select>
            </div>

           
          </div>

          <div class="mt-4 d-flex gap-2">
            <button class="btn btn-primary">Sačuvaj</button>
            <a href="{{ route('glasaci.index') }}" class="btn btn-outline-secondary">Otkaži</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  window.URLS = {
    apiPoverenistva: "{{ route('glasaci.api.poverenistva') }}",
    apiNosioci: "{{ route('glasaci.api.nosioci') }}"
  };
  window.GLASACI_PAGE = {
    userOkrugId: {!! $userOkrugId ? (int)$userOkrugId : 'null' !!},
    oldPoverenistvoId: {!! old('poverenistvo_id') ? (int)old('poverenistvo_id') : 'null' !!},
    oldNosilacId: {!! old('nosilac_glasova_id') ? (int)old('nosilac_glasova_id') : 'null' !!}
  };
</script>
{{-- Samo ovaj JS – bez poverenici.js --}}
<script src="{{ asset('js/glasaci.js') }}"></script>
@endpush
