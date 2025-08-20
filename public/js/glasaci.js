(() => {
  const $okrug   = $('#selOkrug');
  const $pv      = $('#selPoverenistvo');        // možda ne postoji (opštinski)
  const $tip     = $('#selTip');
  const $nosilac = $('#selNosilac');

  const apiPV = window.URLS?.apiPoverenistva || '/api/poverenistva/by-okrug';
  const apiN  = window.URLS?.apiNosioci       || '/api/nosioci';

  const initPickers = () => $('.selectpicker').selectpicker();

  const rebuild = ($select, { disabled = true, title = '—', optionsHtml = '' } = {}) => {
    if (!$select.length) return; // safety kada nema selecta (opštinski)
    $select.selectpicker('destroy');
    $select.prop('disabled', !!disabled);
    $select.attr('title', title);
    $select.html(`<option value=""></option>${optionsHtml}`);
    $select.selectpicker();
  };

  // ---- Trenutni okrug (admin/okružni) ----
  const currentOkrugId = () =>
    document.getElementById('okrug_id_fixed')?.value ||
    $('#okrug_id').val() ||
    $okrug.val() || '';

  // ---- Trenutno povereništvo (radi i kad <select> ne postoji) ----
  const currentPoverenistvoId = () => {
    // 1) ako postoji dropdown i ima vrednost
    if ($pv.length) {
      const v = $pv.val();
      if (v) return v;
    }
    // 2) fallback: hidden input za opštinskog
    const hidden = document.querySelector('input[name="poverenistvo_id"]');
    return hidden?.value || '';
  };

  // -------------------
  // Učitavanje povereništava
  // -------------------
  let ctrlPV = null;
  const loadPoverenistva = async () => {
    // Ako nema dropdowna (opštinski) – nema šta da učitavamo
    if (!$pv.length) return;

    const okrugId = currentOkrugId();
    if (!okrugId) {
      rebuild($pv, { disabled: true, title: '— izaberi okrug —' });
      return;
    }

    rebuild($pv, { disabled: true, title: '— učitavanje… —' });

    if (ctrlPV) ctrlPV.abort();
    ctrlPV = new AbortController();

    try {
      const url = `${apiPV}?okrug_id=${encodeURIComponent(okrugId)}`;
      const resp = await fetch(url, { headers: {'X-Requested-With':'XMLHttpRequest'}, signal: ctrlPV.signal });
      const items = await resp.json();

      if (Array.isArray(items) && items.length) {
        const opts = items.map(it => `<option value="${it.id}">${it.label}</option>`).join('');
        rebuild($pv, { disabled: false, title: '— izaberi —', optionsHtml: opts });

        const oldId = window.GLASACI_PAGE?.oldPoverenistvoId;
        if (oldId) $pv.selectpicker('val', String(oldId));
      } else {
        rebuild($pv, { disabled: true, title: 'Nema povereništava' });
      }
    } catch(e) {
      if (e.name !== 'AbortError') rebuild($pv, { disabled: true, title: 'Greška pri učitavanju' });
    }
  };

  // -------------------
  // Nosioci (filtrirano po povereništvu)
  // -------------------
  let ctrlN = null;

  const setNosilacEnabled = (on) => {
    $nosilac.prop('disabled', !on);
    $nosilac.selectpicker('refresh');
  };

  const loadNosioci = async () => {
    if ($nosilac.prop('disabled')) return;

    // KLJUČNO: povuci ID iz selecta ili iz hidden inputa
    const pvId = currentPoverenistvoId();
    if (!pvId) {
      // nema izabranog povereništva – prikaži prazan dropdown
      rebuild($nosilac, { disabled:false, title:'— izaberi —', optionsHtml:'' });
      return;
    }

    if (ctrlN) ctrlN.abort();
    ctrlN = new AbortController();

    try {
      const url = `${apiN}?poverenistvo_id=${encodeURIComponent(pvId)}`;
      const resp = await fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest'}, signal: ctrlN.signal });
      const items = await resp.json();

      // deduplikacija i bez praznih imena
      const seen = new Set();
      const filtered = (Array.isArray(items) ? items : []).filter(it => {
        const name = (it.ime_prezime || '').trim();
        if (!name) return false;
        const k = name.toLowerCase();
        if (seen.has(k)) return false;
        seen.add(k);
        return true;
      });

      const opts = filtered.map(it => `<option value="${it.id}">${it.ime_prezime}</option>`).join('');
      rebuild($nosilac, { disabled:false, title:'— izaberi —', optionsHtml: opts });

      const old = window.GLASACI_PAGE?.oldNosilacId;
      if (old) $nosilac.selectpicker('val', String(old));

    } catch(e) {
      if (e.name !== 'AbortError') rebuild($nosilac, { disabled:false, title:'Greška pri učitavanju' });
    }
  };

  const onTipChanged = () => {
    const v = $tip.val();
    if (v === 'Ima nosioca') {
      setNosilacEnabled(true);
      loadNosioci();        // odmah učitaj sa pravilnim pvId (radi i za opštinskog)
    } else {
      rebuild($nosilac, { disabled:true, title:'— izaberi —', optionsHtml:'' });
    }
  };

  const syncOkrugHidden = () => {
    const fixed = document.getElementById('okrug_id_fixed')?.value;
    const val = fixed || $okrug.val() || '';
    $('#okrug_id').val(val);
  };

  // -------------------
  // Init i eventi
  // -------------------
  document.addEventListener('DOMContentLoaded', () => {
    initPickers();

    // Okrug promena → sinhronizuj hidden + učitaj povereništva
    $okrug.on('changed.bs.select', () => { syncOkrugHidden(); loadPoverenistva(); });

    // Promena povereništva (ako dropdown postoji) → moguće refrešuj nosioce
    $pv.on('changed.bs.select', () => { if ($tip.val() === 'Ima nosioca') loadNosioci(); });

    // Status nosioca
    $tip.on('changed.bs.select', onTipChanged);

    // inicijalno
    syncOkrugHidden();
    loadPoverenistva();  // no-op za opštinskog (nema selecta)
    onTipChanged();      // ako je već “Ima nosioca”, učitaće sa hidden pv_id
  });
})();
