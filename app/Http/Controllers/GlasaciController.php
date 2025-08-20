<?php

namespace App\Http\Controllers;

use App\Models\Glasac;
use App\Models\Okrug;
use App\Models\Poverenistvo;
use App\Models\NosiocGlasova;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;

class GlasaciController extends Controller
{
    /** LISTA sa filtrima i paginacijom */
    public function index(Request $request)
    {
        $user = $request->user();

        $q              = trim((string)$request->get('q', ''));
        $okrugId        = $request->integer('okrug_id');
        $poverenistvoId = $request->integer('poverenistvo_id');
        $dateFrom       = $request->date('date_from');
        $dateTo         = $request->date('date_to');
        $sort           = $request->get('sort', 'created_desc');

        $userOkrugId = ($user->nivo === 'okruzni' && $user->poverenistvo)
            ? $user->poverenistvo->okrug_id : null;
        $userPovId = ($user->nivo === 'opstinski')
            ? ($user->poverenistvo_id ?? optional($user->poverenistvo)->id) : null;

        $okruzi = ($user->nivo === 'admin')
            ? Okrug::orderBy('naziv')->get()
            : Okrug::where('id', $userOkrugId)->get();

        $base = Glasac::query()
            ->with(['poverenistvo.opstina','poverenistvo.okrug','nosilac','unosio'])
            ->leftJoin('poverenistvo','glasaci.poverenistvo_id','=','poverenistvo.id')
            ->leftJoin('opstine','poverenistvo.opstina_id','=','opstine.id')
            ->leftJoin('okruzi','poverenistvo.okrug_id','=','okruzi.id')
            ->select('glasaci.*');

        if ($user->nivo === 'okruzni' && $userOkrugId) {
            $base->where('poverenistvo.okrug_id', $userOkrugId);
        } elseif ($user->nivo === 'opstinski' && $userPovId) {
            $base->where('glasaci.poverenistvo_id', $userPovId);
        }

        if ($q !== '') {
            $base->where(function($w) use ($q) {
                $w->where('glasaci.ime','like',"%{$q}%")
                  ->orWhere('glasaci.prezime','like',"%{$q}%")
                  ->orWhere('glasaci.jmbg','like',"%{$q}%")
                  ->orWhere('glasaci.email','like',"%{$q}%")
                  ->orWhere('glasaci.telefon','like',"%{$q}%");
            });
        }

        if ($okrugId)        $base->where('poverenistvo.okrug_id', $okrugId);
        if ($poverenistvoId) $base->where('glasaci.poverenistvo_id', $poverenistvoId);
        if ($dateFrom)       $base->whereDate('glasaci.created_at', '>=', $dateFrom);
        if ($dateTo)         $base->whereDate('glasaci.created_at', '<=', $dateTo);

        switch ($sort) {
            case 'ime_asc':        $base->orderBy('glasaci.prezime')->orderBy('glasaci.ime'); break;
            case 'opstina_asc':    $base->orderBy('opstine.naziv'); break;
            case 'opstina_desc':   $base->orderBy('opstine.naziv','desc'); break;
            default:               $base->orderBy('glasaci.created_at','desc');
        }

        $list = $base->paginate(20)->withQueryString();

        $poverenistva = collect();
        $okForList = $okrugId ?: $userOkrugId;
        if ($okForList) {
            $poverenistva = Poverenistvo::with('opstina')
                ->where('okrug_id', $okForList)
                ->orderBy('id')
                ->get();
        }

        $dateFromFormatted = $dateFrom ? $dateFrom->format('Y-m-d') : null;
        $dateToFormatted   = $dateTo   ? $dateTo->format('Y-m-d')   : null;

        return view('glasaci.index', compact(
            'list','okruzi','poverenistva',
            'q','okrugId','poverenistvoId',
            'dateFromFormatted','dateToFormatted',
            'dateFrom','dateTo',
            'sort','userOkrugId','userPovId'
        ));
    }

    /** KREIRANJE – forma */
    public function create(Request $request)
    {
        $user = $request->user();

        $userOkrugId = $user->nivo === 'okruzni'   ? optional($user->poverenistvo)->okrug_id : null;
        $userPovId   = $user->nivo === 'opstinski' ? $user->poverenistvo_id : null;

        $okruzi = ($user->nivo === 'admin')
            ? Okrug::orderBy('naziv')->get()
            : Okrug::whereKey($userOkrugId)->get();

        $nosioci = NosiocGlasova::query()
            ->whereNotNull('ime_prezime')->where('ime_prezime','<>','')
            ->selectRaw('MIN(id) as id, ime_prezime')
            ->groupBy('ime_prezime')
            ->orderBy('ime_prezime')
            ->get();

        $poverenistva = collect();
        if ($user->nivo === 'opstinski' && $userPovId) {
            $poverenistva = Poverenistvo::with('opstina')->whereKey($userPovId)->get();
        } elseif ($user->nivo === 'okruzni' && $userOkrugId) {
            $poverenistva = Poverenistvo::with('opstina')->where('okrug_id', $userOkrugId)->orderBy('id')->get();
        } elseif ($user->nivo === 'admin' && old('okrug_id')) {
            $poverenistva = Poverenistvo::with('opstina')->where('okrug_id', old('okrug_id'))->orderBy('id')->get();
        }

        return view('glasaci.create', compact('okruzi','userOkrugId','userPovId','nosioci','poverenistva'));
    }

    /** SNIMI novog */
    public function store(Request $request)
    {
        $user = $request->user();

        $selectedOkrugId = $request->integer('okrug_id') ?: optional($user->poverenistvo)->okrug_id;
        $selectedPovId   = $request->integer('poverenistvo_id') ?: ($user->nivo === 'opstinski' ? $user->poverenistvo_id : null);

        $validated = $request->validate([
            // Ime/prezime: dozvoli sva slova (uklj. ćirilicu), razmake i '-'
            'ime'       => ['required','string','max:255','regex:/^[\p{L}\p{M}\s\-]+$/u'],
            'prezime'   => ['required','string','max:255','regex:/^[\p{L}\p{M}\s\-]+$/u'],

            // JMBG i datum – jedno od ta dva je obavezno; JMBG jedinstven ako je unet
            'jmbg'        => ['nullable','digits:13','required_without:datum_rodj', Rule::unique('glasaci','jmbg')->whereNotNull('jmbg')],
            'datum_rodj'  => ['nullable','date','required_without:jmbg'],

            'adresa'    => ['nullable','string','max:255'],

            // telefon: samo cifre, / i -
            'telefon'   => ['nullable','string','max:30','regex:/^[0-9\/\-]+$/'],

            // email: jedinstven ako je unet
            'email'     => ['nullable','email:rfc,dns','max:255', Rule::unique('glasaci','email')->whereNotNull('email')],

            'biraliste' => ['nullable','string','max:255'],

            'nosilac_glasova_tip' => ['required', Rule::in(['Nosilac','Ima nosioca','Nije nosilac'])],
            'nosilac_glasova_id'  => ['nullable','integer','exists:nosioci_glasova,id',
                Rule::requiredIf(fn() => $request->input('nosilac_glasova_tip') === 'Ima nosioca')],

            'okrug_id'        => [Rule::requiredIf($user->nivo==='admin'),'integer','exists:okruzi,id'],
            'poverenistvo_id' => ['nullable','integer','exists:poverenistvo,id', function($attr,$val,$fail) use ($selectedOkrugId,$user) {
                if (($user->nivo!=='opstinski') && $val && $selectedOkrugId) {
                    $ok = Poverenistvo::where('id',$val)->where('okrug_id',$selectedOkrugId)->exists();
                    if (!$ok) $fail('Povereništvo ne pripada izabranom okrugu.');
                }
            }],
        ],[
            'ime.regex'                      => 'Ime može sadržati samo slova, razmak i crtu (-).',
            'prezime.regex'                  => 'Prezime može sadržati samo slova, razmak i crtu (-).',
            'telefon.regex'                  => 'Telefon može sadržati samo cifre, / ili -.',
            'jmbg.required_without'          => 'Unesite JMBG ili datum rođenja.',
            'datum_rodj.required_without'    => 'Unesite datum rođenja ili JMBG.',
        ]);

        $glasac = new Glasac();
        $glasac->fill([
            'ime'   => $validated['ime'],
            'prezime' => $validated['prezime'],
            'jmbg'    => $validated['jmbg'] ?? null,
            'adresa'  => $validated['adresa'] ?? null,
            'telefon' => $validated['telefon'] ?? null,
            'email'   => $validated['email'] ?? null,
            'datum_rodj' => $validated['datum_rodj'] ?? null,
            'biraliste'  => $validated['biraliste'] ?? null,
            'nosilac_glasova_tip' => $validated['nosilac_glasova_tip'],
            'nosilac_glasova_id'  => $validated['nosilac_glasova_id'] ?? null,
            'poverenistvo_id' => $selectedPovId ?? $validated['poverenistvo_id'],
            'unosio_user_id'  => $user->id,
        ]);

        // opštinski korisnik uvek ima fiksno povereništvo
        if ($user->nivo === 'opstinski') {
            $glasac->poverenistvo_id = $user->poverenistvo_id;
        }

        // Ako je sam glasač nosilac – upiši/ponovi u tabelu nosilaca, jedinstveno po imenu i prezimenu
        if ($validated['nosilac_glasova_tip'] === 'Nosilac') {
            $full = trim($validated['ime'].' '.$validated['prezime']);
            if ($full !== '') {
                $nosioc = NosiocGlasova::firstOrCreate(
                    ['ime_prezime' => $full],
                    ['tip' => 'Nosilac']
                );
                $glasac->nosilac_glasova_id = $nosioc->id;
            }
        }

        $glasac->save();

        return redirect()->route('glasaci.create')->with('success','Glasač je upisan.');
    }

    /** EDIT – forma */
    public function edit(Request $request, int $id)
    {
        $user   = $request->user();
        $glasac = Glasac::with(['poverenistvo.okrug','poverenistvo.opstina','nosilac'])->findOrFail($id);

        if ($user->nivo === 'okruzni') {
            $userOkrugId = optional($user->poverenistvo)->okrug_id;
            abort_unless(optional($glasac->poverenistvo)->okrug_id === $userOkrugId, 403);
        } elseif ($user->nivo === 'opstinski') {
            abort_unless($glasac->poverenistvo_id === $user->poverenistvo_id, 403);
        }

        $okruzi = ($user->nivo === 'admin')
            ? Okrug::orderBy('naziv')->get()
            : Okrug::whereKey(optional($user->poverenistvo)->okrug_id)->get();

        $nosioci = NosiocGlasova::query()
            ->whereNotNull('ime_prezime')->where('ime_prezime','<>','')
            ->selectRaw('MIN(id) as id, ime_prezime')
            ->groupBy('ime_prezime')
            ->orderBy('ime_prezime')
            ->get();

        $userOkrugId = $user->nivo==='okruzni'   ? optional($user->poverenistvo)->okrug_id : null;
        $userPovId   = $user->nivo==='opstinski' ? $user->poverenistvo_id : null;

        $okForList = optional($glasac->poverenistvo)->okrug_id ?: $userOkrugId;
        $poverenistva = collect();
        if ($okForList) {
            $poverenistva = Poverenistvo::with('opstina')
                ->where('okrug_id', $okForList)
                ->orderBy('id')->get();
        }

        return view('glasaci.edit', compact('glasac','okruzi','nosioci','userOkrugId','userPovId','poverenistva'));
    }

    /** UPDATE */
    public function update(Request $request, int $id)
    {
        $user = $request->user();
        $glasac = Glasac::findOrFail($id);

        $selectedOkrugId = $request->integer('okrug_id')
            ?: optional($glasac->poverenistvo)->okrug_id
            ?: optional($user->poverenistvo)->okrug_id;

        $validated = $request->validate([
            'ime'       => ['required','string','max:255','regex:/^[\p{L}\p{M}\s\-]+$/u'],
            'prezime'   => ['required','string','max:255','regex:/^[\p{L}\p{M}\s\-]+$/u'],

            'jmbg'        => ['nullable','digits:13','required_without:datum_rodj', Rule::unique('glasaci','jmbg')->whereNotNull('jmbg')->ignore($id)],
            'datum_rodj'  => ['nullable','date','required_without:jmbg'],

            'adresa'    => ['nullable','string','max:255'],
            'telefon'   => ['nullable','string','max:30','regex:/^[0-9\/\-]+$/'],
            'email'     => ['nullable','email:rfc,dns','max:255', Rule::unique('glasaci','email')->whereNotNull('email')->ignore($id)],
            'biraliste' => ['nullable','string','max:255'],

            'nosilac_glasova_tip' => ['required', Rule::in(['Nosilac','Ima nosioca','Nije nosilac'])],
            'nosilac_glasova_id'  => ['nullable','integer','exists:nosioci_glasova,id',
                Rule::requiredIf(fn() => $request->input('nosilac_glasova_tip') === 'Ima nosioca')],

            'okrug_id'        => [Rule::requiredIf($user->nivo==='admin'),'integer','exists:okruzi,id'],
            'poverenistvo_id' => ['nullable','integer','exists:poverenistvo,id', function($attr,$val,$fail) use ($selectedOkrugId,$user) {
                if (($user->nivo!=='opstinski') && $val && $selectedOkrugId) {
                    $ok = Poverenistvo::where('id',$val)->where('okrug_id',$selectedOkrugId)->exists();
                    if (!$ok) $fail('Povereništvo ne pripada izabranom okrugu.');
                }
            }],
        ],[
            'ime.regex'                   => 'Ime može sadržati samo slova, razmak i crtu (-).',
            'prezime.regex'               => 'Prezime može sadržati samo slova, razmak i crtu (-).',
            'telefon.regex'               => 'Telefon može sadržati samo cifre, / ili -.',
            'jmbg.required_without'       => 'Unesite JMBG ili datum rođenja.',
            'datum_rodj.required_without' => 'Unesite datum rođenja ili JMBG.',
        ]);

        $glasac->fill([
            'ime'   => $validated['ime'],
            'prezime' => $validated['prezime'],
            'jmbg'    => $validated['jmbg'] ?? null,
            'adresa'  => $validated['adresa'] ?? null,
            'telefon' => $validated['telefon'] ?? null,
            'email'   => $validated['email'] ?? null,
            'datum_rodj' => $validated['datum_rodj'] ?? null,
            'biraliste'  => $validated['biraliste'] ?? null,
            'nosilac_glasova_tip' => $validated['nosilac_glasova_tip'],
            'nosilac_glasova_id'  => $validated['nosilac_glasova_id'] ?? null,
        ]);

        if ($user->nivo === 'opstinski') {
            $glasac->poverenistvo_id = $user->poverenistvo_id;
        } else {
            $glasac->poverenistvo_id = $validated['poverenistvo_id'] ?? $glasac->poverenistvo_id;
        }

        if ($validated['nosilac_glasova_tip'] === 'Nosilac') {
            $full = trim($validated['ime'].' '.$validated['prezime']);
            if ($full !== '') {
                $nosioc = NosiocGlasova::firstOrCreate(
                    ['ime_prezime' => $full],
                    ['tip' => 'Nosilac']
                );
                $glasac->nosilac_glasova_id = $nosioc->id;
            }
        } elseif ($validated['nosilac_glasova_tip'] === 'Nije nosilac') {
            $glasac->nosilac_glasova_id = null;
        }

        $glasac->save();

        return redirect()->route('glasaci.index')->with('success','Glasač je ažuriran.');
    }

    /** DELETE (soft delete) */
    public function destroy(Request $request, int $id)
    {
        $user = $request->user();
        $glasac = Glasac::with('poverenistvo')->findOrFail($id);

        if ($user->nivo === 'okruzni') {
            $userOkrugId = optional($user->poverenistvo)->okrug_id;
            abort_unless(optional($glasac->poverenistvo)->okrug_id === $userOkrugId, 403);
        } elseif ($user->nivo === 'opstinski') {
            abort_unless($glasac->poverenistvo_id === $user->poverenistvo_id, 403);
        }

        $glasac->delete();
        return back()->with('success','Glasač je obrisan.');
    }

    /** API: sva povereništva jednog okruga (ne samo “slobodna”) */
    public function apiPoverenistvaByOkrug(Request $request)
    {
        $okrugId = $request->integer('okrug_id');
        if (!$okrugId) return response()->json([]);

        $items = Poverenistvo::with('opstina:id,naziv')
            ->where('okrug_id', $okrugId)
            ->orderBy('id')
            ->get()
            ->map(fn($pv) => [
                'id'    => $pv->id,
                'label' => $pv->opstina->naziv ?? ('#'.$pv->id),
            ]);

        return response()->json($items);
    }

    /** API: nosioci – jedinstvena imena; po potrebi filtrirani po povereništvu */
   public function apiNosioci(Request $request)
{
    $pvId = (int) $request->integer('poverenistvo_id');
    $q    = trim((string) $request->get('q', ''));

    $base = NosiocGlasova::query()
        ->whereNotNull('ime_prezime')
        ->where('ime_prezime', '<>', '');

    if ($pvId) {
        // Ako NosiocGlasova ima kolonu `poverenistvo_id` -> koristimo je
        $nosioc = new NosiocGlasova();
        $table  = $nosioc->getTable();

        if (Schema::hasColumn($table, 'poverenistvo_id')) {
            $base->where('poverenistvo_id', $pvId);
        } else {
            // Fallback: tvoja postojeća logika preko tabela glasača
            $ids = Glasac::where('poverenistvo_id', $pvId)
                ->where('nosilac_glasova_tip', 'Nosilac')
                ->whereNotNull('nosilac_glasova_id')
                ->pluck('nosilac_glasova_id')
                ->unique()
                ->filter();

            // Ako nema pogodaka -> vrati prazan skup, a ne sve
            if ($ids->isEmpty()) {
                return response()->json([]);
            }
            $base->whereIn('id', $ids);
        }
    }

    if ($q !== '') {
        $base->where('ime_prezime', 'like', "%{$q}%");
    }

    // Ako želiš striktno jedinstvena imena (kao do sada)
    $items = $base->selectRaw('MIN(id) as id, ime_prezime')
        ->groupBy('ime_prezime')
        ->orderBy('ime_prezime')
        ->get();

    return response()->json($items);
}

}
