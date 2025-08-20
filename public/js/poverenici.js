(() => {
  const $okrug        = $('#selOkrug');
  const $okrugHidden  = $('#okrug_id');          // <input type="hidden" name="okrug_id" id="okrug_id">
  const $pv           = $('#selPoverenistvo');

  // URLs iz Blade-a
  const apiBase = (window.URLS && window.URLS.availablePoverenistva) || '/api/poverenistva/available';

  // Bootstrap-select init
  const initPickers = () => $('.selectpicker').selectpicker();

  // Čisto rekreiranje PV menija
  const rebuildPV = ({ disabled = true, title = '— izaberi —', optionsHtml = '' } = {}) => {
    $pv.selectpicker('destroy');
    $pv.prop('disabled', !!disabled);
    $pv.attr('title', title);
    $pv.html(`<option value=""></option>${optionsHtml}`);
    $pv.selectpicker();
  };

  // Trenutni okrug (prioritet: fiksni -> hidden -> select)
  const currentOkrugId = () =>
    document.getElementById('okrug_id_fixed')?.value || $okrugHidden.val() || $okrug.val() || '';

  let ctrl = null;

  const loadPoverenistva = async () => {
    const okrugId   = currentOkrugId();
    const includeId = window.POVERENICI_PAGE?.includePoverenistvoId || ''; // ← NOVO (za edit)

    if (!okrugId) {
      rebuildPV({ disabled: true, title: '— izaberi okrug —' });
      return;
    }

    rebuildPV({ disabled: true, title: '— učitavanje… —' });

    if (ctrl) ctrl.abort();
    ctrl = new AbortController();

    try {
      const params = new URLSearchParams({ okrug_id: okrugId });
      if (includeId) params.set('include_id', includeId); // ← NOVO

      const resp = await fetch(`${apiBase}?${params.toString()}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        signal: ctrl.signal
      });
      const items = await resp.json();

      if (Array.isArray(items) && items.length) {
        const opts = items.map(it => `<option value="${it.id}">${it.label}</option>`).join('');
        rebuildPV({ disabled: false, title: '— izaberi —', optionsHtml: opts });

        // reselect: prvo old (posle validacije), inače trenutno dodeljeno na edit-u
        const selectedId =
          window.POVERENICI_PAGE?.oldPoverenistvoId ||
          (includeId ? String(includeId) : '');
        if (selectedId) $pv.selectpicker('val', String(selectedId));
      } else {
        rebuildPV({ disabled: true, title: 'Nema slobodnih povereništava' });
      }
    } catch (err) {
      if (err.name !== 'AbortError') rebuildPV({ disabled: true, title: 'Greška pri učitavanju' });
    }
  };

  // Upisuj okrug u hidden pa učitaj opštine
  const syncOkrugAndLoad = () => {
    const fixed = document.getElementById('okrug_id_fixed')?.value;
    const val = fixed || $okrug.val() || '';
    $okrugHidden.val(val);
    loadPoverenistva();
  };

  document.addEventListener('DOMContentLoaded', () => {
    initPickers();
    $okrug.on('changed.bs.select', syncOkrugAndLoad);
    syncOkrugAndLoad();
  });
})();
