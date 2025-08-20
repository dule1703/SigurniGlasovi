<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Poverenistvo;
use App\Models\Opstina;
use App\Models\Okrug; // Dodato

class PoverenistvoController extends Controller
{
    public function index()
    {
        return view('admin.poverenistva.index');
    }

    public function getLista()
    {
        $poverenistva = Poverenistvo::with(['opstina:id,naziv', 'okrug:id,naziv']) // Dodata relacija sa okrugom
            ->select('id', 'opstina_id', 'okrug_id')
            ->get()
            ->groupBy('okrug_id')
            ->map(function ($group) {
                return [
                    'okrug_id'   => $group->first()->okrug_id,
                    'okrug_naziv'=> optional($group->first()->okrug)->naziv,
                    'opstine'    => $group->pluck('opstina.naziv')->filter()->values()->toArray()
                ];
            })
            ->values();

        return response()->json($poverenistva);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'naziv' => 'required|string|max:255', // naziv okruga
            'opstine' => 'required|array|min:1',
            'opstine.*' => 'exists:opstine,id',
        ]);

        // 1. Kreiramo novi okrug
        $okrug = Okrug::create([
            'naziv' => $validated['naziv']
        ]);

        // 2. Unos svih izabranih opština
        foreach ($validated['opstine'] as $opstinaId) {
            Poverenistvo::create([
                'opstina_id' => $opstinaId,
                'okrug_id'   => $okrug->id
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Povereništvo kreirano uspešno.'
        ]);
    }

    public function destroy($id)
    {
        $poverenistvo = Poverenistvo::findOrFail($id);
        $poverenistvo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Povereništvo obrisano uspešno.'
        ]);
    }
}
