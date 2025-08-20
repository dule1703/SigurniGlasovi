<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Opstina;
use Illuminate\Support\Facades\DB;

class OpstinaController extends Controller
{
    // ✅ API: Slobodne opštine (one koje nisu u tabeli poverenistva)
    public function getSlobodne()
    {
        // Uzimamo sve opštine koje se već nalaze u poverenistva
        $opstineSaPoverenistvom = DB::table('poverenistvo')->pluck('opstina_id')->toArray();

        // Vraćamo samo one koje nisu zauzete
        $slobodne = Opstina::whereNotIn('id', $opstineSaPoverenistvom)
            ->select('id', 'naziv')
            ->orderBy('naziv')
            ->get();

        return response()->json($slobodne);
    }

    public function getSve()
    {
        return Opstina::select('id', 'naziv')->orderBy('naziv')->get();
    }

}
