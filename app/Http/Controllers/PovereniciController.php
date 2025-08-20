<?php

namespace App\Http\Controllers;

use App\Models\Okrug;
use App\Models\Poverenistvo;
use App\Models\Poverenik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PovereniciController extends Controller
{
    /** LISTA: tabela sa paginacijom/pretragom */
    public function index(Request $request)
    {
        $user = $request->user();
        $q = trim($request->query('q', ''));

        // okružni: vidi samo sebe + sve iz svog okruga, ali NIKAD admin
        $userOkrugId = null;
        if ($user->nivo === 'okruzni') {
            $userOkrugId = Poverenistvo::whereKey($user->poverenistvo_id)->value('okrug_id');
        }

        $list = Poverenik::query()
            ->with(['poverenistvo.okrug', 'poverenistvo.opstina'])
            // pretraga
            ->when($q !== '', fn($qq) =>
                $qq->where(function ($w) use ($q) {
                    $w->where('ime','like',"%$q%")
                      ->orWhere('prezime','like',"%$q%")
                      ->orWhere('email','like',"%$q%")
                      ->orWhere('username','like',"%$q%");
                })
            )
            // ograničenje za okružnog
            ->when($user->nivo === 'okruzni' && $userOkrugId, function ($qq) use ($user, $userOkrugId) {
                $qq->where(function ($w) use ($user, $userOkrugId) {
                    $w->where('id', $user->id) // uvek vidi sebe
                      ->orWhere(function ($sub) use ($userOkrugId) {
                          $sub->where('nivo', '!=', 'admin') // nikad admin
                              ->whereHas('poverenistvo', fn($p) => $p->where('okrug_id', $userOkrugId));
                      });
                });
            })
            ->orderBy('prezime')->orderBy('ime')
            ->paginate(12)->withQueryString();

        return view('poverenici.index', compact('list', 'q'));
    }

    /** KREIRANJE – forma */
    public function create(Request $request)
    {
        $user = $request->user();

        $allowedNivoi = $user->nivo === 'admin'
            ? ['admin','okruzni','opstinski']
            : ['opstinski'];

        $userOkrugId = null;
        if ($user->nivo === 'okruzni') {
            $userOkrugId = Poverenistvo::whereKey($user->poverenistvo_id)->value('okrug_id');
        }

        $okruzi = ($user->nivo === 'admin')
            ? Okrug::orderBy('naziv')->get()
            : Okrug::whereKey($userOkrugId)->get();

        return view('poverenici.create', compact('allowedNivoi', 'okruzi', 'userOkrugId'));
    }

    /** AJAX: slobodna povereništva (opciono okrug_id; za edit podržava include_id) */
    public function available(Request $request)
    {
        $user = $request->user();
        $okrugId   = $request->integer('okrug_id');
        $includeId = $request->integer('include_id'); // npr. trenutno dodeljeno na edit stranici

        if ($user->nivo === 'okruzni') {
            $okrugId = Poverenistvo::whereKey($user->poverenistvo_id)->value('okrug_id');
        }

        $q = Poverenistvo::query()
            ->select('poverenistvo.id', 'opstine.naziv as opstina', 'okruzi.naziv as okrug')
            ->join('opstine', 'opstine.id', '=', 'poverenistvo.opstina_id')
            ->join('okruzi', 'okruzi.id', '=', 'poverenistvo.okrug_id')
            ->leftJoin('poverenici', 'poverenici.poverenistvo_id', '=', 'poverenistvo.id')
            ->where(function ($w) use ($includeId) {
                $w->whereNull('poverenici.id');
                if ($includeId) $w->orWhere('poverenistvo.id', $includeId);
            });

        if ($okrugId) $q->where('poverenistvo.okrug_id', $okrugId);

        $items = $q->orderBy('opstine.naziv')->get()
            ->map(fn($r) => ['id' => $r->id, 'label' => "{$r->opstina} – {$r->okrug}"]);

        return response()->json($items);
    }

    /** SNIMANJE novog */
    public function store(Request $request)
    {
        $user = $request->user();

        $allowedNivoi = $user->nivo === 'admin'
            ? ['admin','okruzni','opstinski']
            : ['opstinski'];

        $selectedOkrugId = $request->integer('okrug_id')
            ?: Poverenistvo::whereKey($user->poverenistvo_id)->value('okrug_id');

        $validated = $request->validate([
            'ime'       => ['required','string','max:255'],
            'prezime'   => ['required','string','max:255'],
            'jmbg'        => ['nullable','digits:13','required_without:datum_rodj','unique:poverenici,jmbg'],
            'datum_rodj'  => ['nullable','date','required_without:jmbg'],
            'adresa'    => ['required','string','max:255'],
            'telefon'   => ['required','string','max:255'],
            'email'     => ['required','email','max:255','unique:poverenici,email'],
            'biraliste' => ['required','string','max:255'],
            'username'  => ['required','string','max:255','unique:poverenici,username'],
            'nivo'      => ['required', Rule::in($allowedNivoi)],
            'okrug_id'  => ['required','integer','exists:okruzi,id'],
            'poverenistvo_id'=> [
                'required',
                Rule::exists('poverenistvo','id')->where(fn($q) => $q->where('okrug_id', $selectedOkrugId)),
                Rule::unique('poverenici','poverenistvo_id'),
            ],
        ]);

        $p = new Poverenik();
        $p->fill([
            'ime'             => $validated['ime'],
            'prezime'         => $validated['prezime'],
            'jmbg'            => $validated['jmbg'] ?? null,
            'adresa'          => $validated['adresa'],
            'telefon'         => $validated['telefon'],
            'email'           => $validated['email'],
            'datum_rodj'      => $validated['datum_rodj'] ?? null,
            'biraliste'       => $validated['biraliste'],
            'username'        => $validated['username'],
            'nivo'            => $validated['nivo'],
            'poverenistvo_id' => $validated['poverenistvo_id'],
        ]);
        $p->password = Hash::make(Str::random(40));
        $p->save();

        Password::broker(config('auth.defaults.passwords'))
            ->sendResetLink(['email' => $p->email]);

        return redirect()->route('admin.poverenici.create')
            ->with('success', 'Poverenik je kreiran. Poslat je email sa linkom za lozinku.');
    }

    /** EDIT – forma */
    public function edit(Request $request, int $id)
    {
        $user = $request->user();
        $poverenik = Poverenik::with(['poverenistvo.okrug','poverenistvo.opstina'])->findOrFail($id);

        // okružni: sme samo sebe ili svog okruga, ali NIKAD admin korisnike
        if ($user->nivo === 'okruzni') {
            if ($poverenik->nivo === 'admin') {
                abort(403);
            }
            $userOkrugId = Poverenistvo::whereKey($user->poverenistvo_id)->value('okrug_id');
            $targetOkrug = optional($poverenik->poverenistvo)->okrug_id;
            abort_unless($poverenik->id === $user->id || $targetOkrug === $userOkrugId, 403);
        }

        $allowedNivoi = $user->nivo === 'admin'
            ? ['admin','okruzni','opstinski']
            : ['opstinski'];

        $userOkrugId = $user->nivo === 'okruzni'
            ? Poverenistvo::whereKey($user->poverenistvo_id)->value('okrug_id')
            : null;

        $okruzi = ($user->nivo === 'admin')
            ? Okrug::orderBy('naziv')->get()
            : Okrug::whereKey($userOkrugId)->get();

        return view('poverenici.edit', compact('poverenik','allowedNivoi','okruzi','userOkrugId'));
    }

    /** AŽURIRANJE */
    public function update(Request $request, int $id)
    {
        $user = $request->user();
        $poverenik = Poverenik::findOrFail($id);

        // okružni ne sme da menja admin korisnike
        if ($user->nivo === 'okruzni' && $poverenik->nivo === 'admin') {
            abort(403);
        }

        $allowedNivoi = $user->nivo === 'admin'
            ? ['admin','okruzni','opstinski']
            : ['opstinski'];

        $selectedOkrugId = $request->integer('okrug_id')
            ?: Poverenistvo::whereKey($user->poverenistvo_id)->value('okrug_id');

        $validated = $request->validate([
            'ime'       => ['required','string','max:255'],
            'prezime'   => ['required','string','max:255'],
            'jmbg'        => ['nullable','digits:13','required_without:datum_rodj', Rule::unique('poverenici','jmbg')->ignore($poverenik->id)],
            'datum_rodj'  => ['nullable','date','required_without:jmbg'],
            'adresa'    => ['required','string','max:255'],
            'telefon'   => ['required','string','max:255'],
            'email'     => ['required','email','max:255', Rule::unique('poverenici','email')->ignore($poverenik->id)],
            'biraliste' => ['required','string','max:255'],
            'username'  => ['required','string','max:255', Rule::unique('poverenici','username')->ignore($poverenik->id)],
            'nivo'      => ['required', Rule::in($allowedNivoi)],
            'okrug_id'  => ['required','integer','exists:okruzi,id'],
            'poverenistvo_id'=> [
                'required',
                Rule::exists('poverenistvo','id')->where(fn($q) => $q->where('okrug_id', $selectedOkrugId)),
                Rule::unique('poverenici','poverenistvo_id')->ignore($poverenik->id),
            ],
        ]);

        $poverenik->fill([
            'ime'             => $validated['ime'],
            'prezime'         => $validated['prezime'],
            'jmbg'            => $validated['jmbg'] ?? null,
            'adresa'          => $validated['adresa'],
            'telefon'         => $validated['telefon'],
            'email'           => $validated['email'],
            'datum_rodj'      => $validated['datum_rodj'] ?? null,
            'biraliste'       => $validated['biraliste'],
            'username'        => $validated['username'],
            'nivo'            => $validated['nivo'],
            'poverenistvo_id' => $validated['poverenistvo_id'],
        ])->save();

        return redirect()->route('admin.poverenici')->with('success','Poverenik ažuriran.');
    }

    /** BRISANJE */
    public function destroy(Request $request, int $id)
    {
        $user = $request->user();
        $p = Poverenik::with('poverenistvo')->findOrFail($id);

        // okružni ne sme da briše admina i ne sme izvan svog okruga
        if ($user->nivo === 'okruzni') {
            if ($p->nivo === 'admin') {
                abort(403);
            }
            $userOkrugId = Poverenistvo::whereKey($user->poverenistvo_id)->value('okrug_id');
            $targetOkrug = optional($p->poverenistvo)->okrug_id;
            abort_unless($p->id === $user->id || $targetOkrug === $userOkrugId, 403);
        }

        // TODO: kada dodate glasače – obrisati i njih (FK ili ručno)
        $p->delete();

        return back()->with('success','Poverenik je obrisan.');
    }
}
