@extends('layouts.app')

@section('title', 'Poverenici')

@section('content')
<div class="row">
  <div class="col-lg-12 mx-auto">

    @if(session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3 class="mb-0">Poverenici</h3>
      <div class="d-flex gap-2">
        <form method="GET" action="{{ route('admin.poverenici') }}" class="d-flex gap-2">
          <input type="text" name="q" value="{{ $q ?? '' }}" class="form-control form-control-sm"
                 placeholder="Pretraga (ime, prezime, e-mail, korisničko)">
          <button class="btn btn-sm btn-outline-secondary">Traži</button>
        </form>
        <a href="{{ route('admin.poverenici.create') }}" class="btn btn-sm btn-primary">+ NOVI POVERENIK</a>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-striped table-sm table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Ime i prezime</th>
              <th>Nivo</th>
              <th>Okrug / Opština</th>
              <th>Email</th>
              <th>Korisničko ime</th>
              <th>Telefon</th>
              <th>Biralište</th>
              <th class="text-end">Akcije</th>
            </tr>
          </thead>
          <tbody>
            @forelse($list as $i => $p)
              <tr>
                <td>{{ $list->firstItem() + $i }}</td>
                <td>{{ $p->ime }} {{ $p->prezime }}</td>
                <td>{{ ucfirst($p->nivo) }}</td>
                <td>{{ $p->poverenistvo?->okrug?->naziv ?? '—' }} / {{ $p->poverenistvo?->opstina?->naziv ?? '—' }}</td>
                <td>{{ $p->email }}</td>
                <td>{{ $p->username }}</td>
                <td>{{ $p->telefon }}</td>
                <td>{{ $p->biraliste }}</td>
                <td class="text-end">
                  <a href="{{ route('admin.poverenici.edit', $p->id) }}" class="btn btn-sm btn-outline-primary">Izmeni</a>
                  <button type="button" class="btn btn-sm btn-outline-danger"
                          data-bs-toggle="modal" data-bs-target="#delModal"
                          data-url="{{ route('admin.poverenici.destroy', $p->id) }}"
                          data-name="{{ $p->ime }} {{ $p->prezime }}">
                    Obriši
                  </button>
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

{{-- Modal za potvrdu brisanja --}}
<div class="modal fade" id="delModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title">Brisanje poverenika</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
      </div>
      <div class="modal-body">
        Da li ste sigurni da želite da obrišete poverenika <strong class="del-name"></strong>?
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Otkaži</button>
        <form id="delForm" method="POST">@csrf @method('DELETE')
          <button class="btn btn-danger">Obriši</button>
        </form>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
  const delModal = document.getElementById('delModal');
  if (delModal) {
    delModal.addEventListener('show.bs.modal', (e) => {
      const btn = e.relatedTarget;
      delModal.querySelector('.del-name').textContent = btn.getAttribute('data-name') || '';
      delModal.querySelector('#delForm').setAttribute('action', btn.getAttribute('data-url'));
    });
  }
</script>
@endpush
@endsection
