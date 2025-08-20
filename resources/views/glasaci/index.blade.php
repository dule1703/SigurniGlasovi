@extends('layouts.app')
@section('title','Glasači')

@section('content')
<div class="row">
  <div class="col-lg-11 mx-auto">

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif

    <div class="card shadow-sm">
      <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Glasači</strong>
        <a href="{{ route('glasaci.create') }}" class="btn btn-sm btn-primary"><b>+ NOVI GLASAČ</b></a>
      </div>

      <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
          <div class="col-md-3">
            <label class="form-label">Pretraga</label>
            <input name="q" value="{{ $q }}" class="form-control" placeholder="Ime, prezime, JMBG, email, telefon">
          </div>

          <div class="col-md-3">
            <label class="form-label">Okrug</label>
            <select name="okrug_id" class="selectpicker w-100" data-live-search="true" data-none-selected-text="— Okrug —">
                <option value=""></option>
                @foreach($okruzi as $ok)
                    <option value="{{ $ok->id }}"
                    {{ (int)old('okrug_id', $okrugId) === (int)$ok->id ? 'selected' : '' }}>
                    {{ $ok->naziv }}
                    </option>
                @endforeach
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label">Povereništvo (opština)</label>
            <select name="poverenistvo_id" class="selectpicker w-100" data-live-search="true" data-none-selected-text="— sva —">
              <option value=""></option>
                @foreach(($poverenistva ?? collect()) as $pv)
                <option value="{{ $pv->id }}">
                    {{ $pv->opstina->naziv ?? ('#'.$pv->id) }}
                </option>
                @endforeach
            </select>
          </div>

          <div class="col-md-3 d-flex gap-2">
            <div class="flex-fill">
              <label class="form-label">Od datuma</label>
              <input type="date" name="date_from" value="{{ $dateFromFormatted }}" class="form-control">
            </div>
            <div class="flex-fill">
              <label class="form-label">Do datuma</label>
              <input type="date" name="date_to"   value="{{ $dateToFormatted }}" class="form-control">
            </div>
          </div>

          <div class="col-12">
            <button class="btn btn-outline-secondary">Primeni filtere</button>
          </div>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Ime i prezime</th>
              <th>JMBG</th>
              <th>Okrug / Opština</th>
              <th>Telefon</th>
              <th>Email</th>
              <th>Nosilac</th>
              <th>Unosio</th>
              <th class="text-end">Akcije</th>
            </tr>
          </thead>
          <tbody>
            @forelse($list as $i => $g)
              <tr>
                <td>{{ $list->firstItem() + $i }}</td>
                <td>{{ $g->ime }} {{ $g->prezime }}</td>
                <td>{{ $g->jmbg }}</td>
                <td>{{ $g->poverenistvo?->okrug?->naziv ?? '—' }} / {{ $g->poverenistvo?->opstina?->naziv ?? '—' }}</td>
                <td>{{ $g->telefon }}</td>
                <td>{{ $g->email }}</td>
                <td>
                  @if($g->nosilac_glasova_tip === 'Ima nosioca')
                    {{ $g->nosilac?->ime_prezime ?? '—' }}
                  @else
                    {{ $g->nosilac_glasova_tip }}
                  @endif
                </td>
                <td>{{ $g->unosio?->username ?? '—' }}</td>
                <td class="text-end">
                  <a href="{{ route('glasaci.edit', $g->id) }}" class="btn btn-sm btn-outline-primary">Izmeni</a>
                  <form method="POST" action="{{ route('glasaci.destroy',$g->id) }}" class="d-inline"
                        onsubmit="return confirm('Obrisati glasača {{ $g->ime }} {{ $g->prezime }}?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Obriši</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="text-center text-muted py-4">Nema zapisa</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="card-footer d-flex justify-content-end">
        {{ $list->links() }}
      </div>
    </div>

  </div>
</div>
@endsection
