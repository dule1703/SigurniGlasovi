<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Glasac extends Model
{
    use SoftDeletes;

    protected $table = 'glasaci';

    protected $fillable = [
        'ime','prezime','jmbg','adresa','telefon','email','datum_rodj','biraliste',
        'nosilac_glasova_tip','nosilac_glasova_id',
        'poverenistvo_id','unosio_user_id',
    ];

    protected $dates = ['datum_rodj','deleted_at'];

    public function poverenistvo() { return $this->belongsTo(Poverenistvo::class); }
    public function unosio()       { return $this->belongsTo(Poverenik::class, 'unosio_user_id'); }
    public function nosilac()      { return $this->belongsTo(NosiocGlasova::class, 'nosilac_glasova_id'); }
}
