// -------------------
// TAB navigacija
// -------------------
document.querySelectorAll('#poverenistvoTabs a').forEach(tab => {
    tab.addEventListener('click', e => {
        e.preventDefault();
        document.querySelectorAll('#poverenistvoTabs a').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(tc => tc.classList.add('d-none'));
        tab.classList.add('active');
        document.getElementById('tab-' + tab.dataset.tab).classList.remove('d-none');
    });
});

// -------------------
// Globalne liste
// -------------------
let izabraneOpstine = []; // Za kreiranje
let editIzabraneOpstine = []; // Posebno za edit, da izbegnemo konflikte

// -------------------
// Render izabranih (generička funkcija za obe liste)
// -------------------
function renderLista(listaId, izabrane) {
    const ul = document.getElementById(listaId);
    ul.innerHTML = '';
    izabrane.forEach(o => {
        const li = document.createElement('li');
        li.textContent = o.naziv + ' ';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = 'x';
        btn.onclick = () => ukloniOpstinu(o.id, listaId === 'listaIzabranih' ? 'opstine' : 'edit-opstine');
        li.appendChild(btn);
        ul.appendChild(li);
    });
}

function ukloniOpstinu(id, selectId) {
    if (selectId === 'opstine') {
        izabraneOpstine = izabraneOpstine.filter(o => o.id != id);
        $('#opstine').selectpicker('val', izabraneOpstine.map(o => o.id));
        renderLista('listaIzabranih', izabraneOpstine);
    } else {
        editIzabraneOpstine = editIzabraneOpstine.filter(o => o.id != id);
        $('#edit-opstine').selectpicker('val', editIzabraneOpstine.map(o => o.id));
        renderLista('editListaIzabranih', editIzabraneOpstine);
    }
}

// -------------------
// Učitavanje svih opština (za edit)
// -------------------
async function ucitajSveOpstine(selectId = 'edit-opstine') {
    let res = await fetch('/opstine/sve');
    let opstine = await res.json();

    let select = $('#' + selectId);
    select.selectpicker('destroy');
    select.empty();

    opstine.forEach(o => {
        select.append(new Option(o.naziv, o.id));
    });

    select.selectpicker();
}

// -------------------
// Učitavanje slobodnih opština (za kreiranje)
// -------------------
async function ucitajSlobodneOpstine(selectId = 'opstine') {
    let res = await fetch('/opstine/slobodne');
    let opstine = await res.json();
    let select = document.getElementById(selectId);
    select.innerHTML = '';
    opstine.forEach(o => {
        let option = document.createElement('option');
        option.value = o.id;
        option.textContent = o.naziv;
        select.appendChild(option);
    });
    $('.selectpicker').selectpicker('refresh');
}

// -------------------
// Kreiranje - event za promenu selekcije (delegiran za sigurnost)
// -------------------
$(document).on('changed.bs.select', '#opstine', function () {
    const selectedOptions = Array.from(this.selectedOptions).map(opt => ({
        id: opt.value,
        naziv: opt.textContent
    }));
    izabraneOpstine = selectedOptions;
    renderLista('listaIzabranih', izabraneOpstine);
});

// -------------------
// Kreiranje - submit
// -------------------
document.getElementById('kreiraj-poverenistvo').addEventListener('submit', async e => {
    e.preventDefault();
    const naziv = document.getElementById('naziv').value.trim();
    if (!naziv || izabraneOpstine.length === 0) return alert("Unesite naziv i opštine!");

    let res = await fetch('/poverenistva', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value },
        body: JSON.stringify({ naziv, opstine: izabraneOpstine.map(o => o.id) })
    });
    let data = await res.json();
    alert(data.message);
    izabraneOpstine = [];
    renderLista('listaIzabranih', izabraneOpstine);
    $('#kreiraj-poverenistvo')[0].reset();
    $('.selectpicker').selectpicker('deselectAll');
    ucitajSlobodneOpstine();
    ucitajOkruge();
});

// -------------------
// Editovanje i Brisanje - učitavanje okruga
// -------------------
async function ucitajOkruge() {
    let res = await fetch('/okruzi/lista');
    let okruzi = await res.json();

    // Edit dropdown
    let editSelect = $('#edit-okrug');
    editSelect.selectpicker('destroy').empty();
    editSelect.append(new Option('Izaberite okrug', ''));
    okruzi.forEach(o => {
        editSelect.append(new Option(o.naziv, o.id));
    });
    editSelect.selectpicker();

    // Delete dropdown
    let delSelect = $('#delete-okrug');
    delSelect.selectpicker('destroy').empty();
    delSelect.append(new Option('Izaberite okrug', ''));
    okruzi.forEach(o => {
        delSelect.append(new Option(o.naziv, o.id));
    });
    delSelect.selectpicker();

    // Reset edit polja
    $('#edit-naziv').val('');
    $('#edit-opstine').selectpicker('destroy').empty().selectpicker();
    editIzabraneOpstine = [];
    renderLista('editListaIzabranih', editIzabraneOpstine);
}

// -------------------
// Delegirani event za edit okruga
// -------------------
$(document).on('changed.bs.select', '#edit-okrug', async function () {
    let okrugId = $(this).val();
    if (!okrugId || okrugId === '') return;

    $('#edit-naziv').val('');
    $('#edit-opstine').selectpicker('destroy').empty().selectpicker();

    let res = await fetch(`/okruzi/${okrugId}`);
    let okrug = await res.json();

    $('#edit-naziv').val(okrug.naziv);

    await ucitajSveOpstine('edit-opstine');

    let selectedIds = okrug.opstine_ids.map(id => id.toString()); // Osiguraj string za val
    $('#edit-opstine').selectpicker('val', selectedIds);

    let selectedOptions = Array.from(document.getElementById('edit-opstine').selectedOptions).map(opt => ({
        id: opt.value,
        naziv: opt.textContent
    }));
    editIzabraneOpstine = selectedOptions;

    $('.selectpicker').selectpicker('refresh');
    renderLista('editListaIzabranih', editIzabraneOpstine);
});

// -------------------
// Event za promenu selekcije u edit modu (delegiran za sigurnost)
// -------------------
$(document).on('changed.bs.select', '#edit-opstine', function () {
    const selectedOptions = Array.from(this.selectedOptions).map(opt => ({
        id: opt.value,
        naziv: opt.textContent
    }));
    editIzabraneOpstine = selectedOptions;
    renderLista('editListaIzabranih', editIzabraneOpstine);
});

// -------------------
// Snimanje izmene okruga
// -------------------
document.getElementById('edit-poverenistvo').addEventListener('submit', async e => {
    e.preventDefault();
    let id = $('#edit-okrug').val();
    let naziv = $('#edit-naziv').val().trim();
    let opstine = $('#edit-opstine').val() || [];

    let res = await fetch(`/okruzi/${id}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value },
        body: JSON.stringify({ naziv, opstine })
    });
    let data = await res.json();
    alert(data.message);
    ucitajOkruge();
});

// -------------------
// Brisanje okruga
// -------------------
document.getElementById('delete-poverenistvo').addEventListener('submit', async e => {
    e.preventDefault();
    let id = $('#delete-okrug').val();
    if (!id || !confirm("Obrisati okrug i sve povezane podatke?")) return;
    let res = await fetch(`/okruzi/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value }
    });
    let data = await res.json();
    alert(data.message);
    ucitajOkruge();
    ucitajSlobodneOpstine();
});

// -------------------
// Init
// -------------------
ucitajSlobodneOpstine();
ucitajOkruge();