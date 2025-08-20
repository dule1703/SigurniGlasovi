@extends('layouts.app')
@section('title','Izmena glasača')

@section('content')
<div class="row">
  <div class="col-lg-10 col-xl-8 mx-auto">

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any())
      <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="card shadow-sm">
      <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Izmena glasača</strong>
        <a href="{{ route('glasaci.index') }}" class="btn btn-sm btn-outline-secondary">⬅ Lista glasača</a>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('glasaci.update',$glasac->id) }}" autocomplete="off">
          @csrf @method('PUT')

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Ime</label>
              <input name="ime" class="form-control" value="{{ old('ime',$glasac->ime) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Prezime</label>
              <input name="prezime" class="form-control" value="{{ old('prezime',$glasac->prezime) }}" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">JMBG <small class="text-muted">(obavezno ako nema datum)</small></label>
              <input name="jmbg" class="form-control" value="{{ old('jmbg',$glasac->jmbg) }}" minlength="13" maxlength="13">
            </div>
            <div class="col-md-6">
              <label class="form-label">Datum rođenja <small class="text-muted">(obavezno ako nema JMBG)</small></label>
              <input type="date" name="datum_rodj" class="form-control" value="{{ old('datum_rodj', optional($glasac->datum_rodj)->format('Y-m-d')) }}">
            </div>

            <div class="col-md-6">
              <label class="form-label">Adresa</label>
              <input name="adresa" class="form-control" value="{{ old('adresa',$glasac->adresa) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label">Telefon</label>
              <input name="telefon" class="form-control" value="{{ old('telefon',$glasac->telefon) }}">
            </div>

            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="{{ old('email',$glasac->email) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label">Biralište</label>
              <input name="biraliste" class="form-control" value="{{ old('biraliste',$glasac->biraliste) }}">
            </div>

            {{-- Nosilac glasova --}}
            <div class="col-md-4">
              <label class="form-label">Status nosioca</label>
              <select id="selTip" name="nosilac_glasova_tip" class="selectpicker w-100" required
                      data-none-selected-text="— izaberi —">
                <option value=""></option>
                @foreach(['Nosilac','Ima nosioca','Nije nosilac'] as $opt)
                  <option value="{{ $opt }}" {{ old('nosilac_glasova_tip',$glasac->nosilac_glasova_tip)===$opt?'selected':'' }}>{{ $opt }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-8">
              <label class="form-label">Nosilac glasova (ako ima)</label>
              <select id="selNosilac" name="nosilac_glasova_id" class="selectpicker w-100"
                      data-live-search="true" data-none-selected-text="— izaberi —">
                <option value=""></option>
                @foreach($nosioci as $n)
                  <option value="{{ $n->id }}" {{ (int)old('nosilac_glasova_id',$glasac->nosilac_glasova_id)===$n->id?'selected':'' }}>
                    {{ $n->ime_prezime }}
                  </option>
                @endforeach
              </select>
            </div>

            {{-- Okrug / Povereništvo --}}
            @php
              $glasacOkrugId = optional($glasac->poverenistvo)->okrug_id;
            @endphp

            @if(!$userOkrugId && !$userPovId)
              {{-- ADMIN --}}
              <div class="col-md-4">
                <label class="form-label">Okrug</label>
                <select id="selOkrug" class="selectpicker w-100" data-live-search="true"
                        data-none-selected-text="— Izaberi okrug —" required>
                  <option value=""></option>
                  @foreach($okruzi as $ok)
                    <option value="{{ $ok->id }}"
                      {{ (int)old('selOkrug',$glasacOkrugId)===(int)$ok->id?'selected':'' }}>
                      {{ $ok->naziv }}
                    </option>
                  @endforeach
                </select>
                <input type="hidden" name="okrug_id" id="okrug_id" value="{{ (int)old('selOkrug',$glasacOkrugId) }}">
              </div>
              <div class="col-md-4">
                <label class="form-label">Povereništvo (opština)</label>
                <select id="selPoverenistvo" name="poverenistvo_id" class="selectpicker w-100"
                        data-live-search="true" data-none-selected-text="— Izaberi —" required>
                  <option value=""></option>
                  {{-- opcije puni JS; u nastavku prosleđujemo include/old --}}
                </select>
              </div>
            @elseif($userOkrugId && !$userPovId)
              {{-- OKRUŽNI --}}
              <div class="col-md-4">
                <label class="form-label">Okrug</label>
                <input class="form-control" value="{{ $okruzi->firstWhere('id',$userOkrugId)->naziv ?? '—' }}" disabled>
                <input type="hidden" id="okrug_id_fixed" value="{{ $userOkrugId }}">
                <input type="hidden" name="okrug_id" id="okrug_id" value="{{ $userOkrugId }}">
              </div>
              <div class="col-md-4">
                <label class="form-label">Povereništvo (opština)</label>
                <select id="selPoverenistvo" name="poverenistvo_id" class="selectpicker w-100"
                        data-live-search="true" data-none-selected-text="— Izaberi —" required>
                  <option value=""></option>
                </select>
              </div>
            @else
              {{-- OPŠTINSKI --}}
              <div class="col-md-8">
                <label class="form-label">Povereništvo</label>
                <input class="form-control" value="{{ optional(auth()->user()->poverenistvo->opstina)->naziv ?? '—' }}" disabled>
                <input type="hidden" name="poverenistvo_id" value="{{ $userPovId }}">
              </div>
            @endif
          </div>

          <div class="mt-4 d-flex gap-2">
            <button class="btn btn-primary">Sačuvaj izmene</button>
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
    window.URLS = { availablePoverenistva: "{{ route('api.poverenistva.available') }}" };
    window.POVERENICI_PAGE = {
      userOkrugId: {!! $userOkrugId ? (int)$userOkrugId : 'null' !!},
      // za re-render i za to da API vrati i *trenutno zauzetu* opštinu
      oldPoverenistvoId: {{ (int) old('poverenistvo_id', $glasac->poverenistvo_id) }},
      includePoverenistvoId: {{ (int) old('poverenistvo_id', $glasac->poverenistvo_id) }}
    };
  </script>
  <script src="{{ asset('js/poverenici.js') }}"></script>
  <script src="{{ asset('js/glasaci.js') }}"></script>
@endpush
