<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NosiocGlasova extends Model
{
    protected $table = 'nosioci_glasova';
    public $timestamps = false;

    protected $fillable = ['ime_prezime','tip'];
}
