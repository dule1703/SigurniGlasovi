<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Okrug;
use App\Models\Poverenistvo;
use App\Models\Poverenik;

class OkrugController extends Controller
{
    // Lista svih okruga (id, naziv)
    public function lista()
    {
        return Okrug::select('id', 'naziv')->orderBy('naziv')->get();
    }

    // Detalji okruga + opštine
    public function show($id)
    {
        $okrug = Okrug::findOrFail($id);

        $opstine_ids = Poverenistvo::where('okrug_id', $id)->pluck('opstina_id')->toArray();

        return response()->json([
            'id' => $okrug->id,
            'naziv' => $okrug->naziv,
            'opstine_ids' => $opstine_ids
        ]);
    }

    // Kreiranje okruga
    public function store(Request $request)
    {
        $validated = $request->validate([
            'naziv' => 'required|string|max:255',
            'opstine' => 'required|array|min:1',
            'opstine.*' => 'exists:opstine,id'
        ]);

        DB::transaction(function () use ($validated) {
            $okrug = Okrug::create(['naziv' => $validated['naziv']]);

            foreach ($validated['opstine'] as $opstinaId) {
                Poverenistvo::create([
                    'opstina_id' => $opstinaId,
                    'okrug_id' => $okrug->id
                ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Okrug kreiran uspešno.']);
    }

    // Editovanje okruga
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'naziv' => 'required|string|max:255',
            'opstine' => 'array',
            'opstine.*' => 'exists:opstine,id',
        ]);

        $okrug = Okrug::findOrFail($id);
        $okrug->naziv = $validated['naziv'];
        $okrug->save();

        // Uklanjamo sve stare veze i dodajemo nove (osim opština sa adminom)
        DB::transaction(function () use ($id, $validated) {
            // Prvo pronalazimo opštine koje imaju admina iz tog okruga
            $opstineSaAdminom = DB::table('poverenici')
                ->join('poverenistvo', 'poverenici.poverenistvo_id', '=', 'poverenistvo.id')
                ->where('poverenistvo.okrug_id', $id)
                ->where('poverenici.nivo', 'admin')
                ->pluck('poverenistvo.opstina_id')
                ->toArray();

            // Brišemo sve postojeće veze koje nisu adminske
            Poverenistvo::where('okrug_id', $id)
                ->whereNotIn('opstina_id', $opstineSaAdminom)
                ->delete();

            // Upisujemo nove koje nisu već adminske
            $noveOpstine = collect($validated['opstine'] ?? [])->diff($opstineSaAdminom);

            $insertData = $noveOpstine->map(function ($opstina_id) use ($id) {
                return [
                    'okrug_id' => $id,
                    'opstina_id' => $opstina_id
                ];
            })->toArray();

            if (!empty($insertData)) {
                DB::table('poverenistvo')->insert($insertData);
            }
        });

        return response()->json(['message' => 'Okrug uspešno ažuriran.']);
    }

    // Brisanje okruga + povezanih povereništava i poverenika osim ako postoji admin
    public function destroy($id)
    {
        // Proveravamo da li postoji admin za dati okrug
        $imaAdmina = DB::table('poverenici')
            ->join('poverenistvo', 'poverenici.poverenistvo_id', '=', 'poverenistvo.id')
            ->where('poverenistvo.okrug_id', $id)
            ->where('poverenici.nivo', 'admin')
            ->exists();

        if ($imaAdmina) {
            return response()->json(['success' => false, 'message' => 'Okrug ne može biti obrisan jer postoji admin iz tog okruga.']);
        }

        DB::transaction(function () use ($id) {
            // Brišu se svi poverenici u tom okrugu
            DB::table('poverenici')
                ->join('poverenistvo', 'poverenici.poverenistvo_id', '=', 'poverenistvo.id')
                ->where('poverenistvo.okrug_id', $id)
                ->delete();

            // Brišu se povereništva i okrug
            DB::table('poverenistvo')->where('okrug_id', $id)->delete();
            DB::table('okruzi')->where('id', $id)->delete();
        });

        return response()->json(['success' => true, 'message' => 'Okrug i povezani podaci obrisani.']);
    }
}
