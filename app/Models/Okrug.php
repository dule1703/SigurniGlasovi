<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Okrug extends Model
{
    protected $table = 'okruzi';
    protected $fillable = ['naziv'];

    public function poverenistva()
    {
        return $this->hasMany(Poverenistvo::class, 'okrug_id');
    }
}
