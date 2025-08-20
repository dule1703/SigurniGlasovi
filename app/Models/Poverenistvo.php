<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Poverenistvo extends Model
{
    use HasFactory;

    protected $table = 'poverenistvo';
    public $timestamps = false;

    protected $fillable = [
        'opstina_id',
        'okrug_id'
    ];

    // Relacija ka opštini
    public function opstina()
    {
        return $this->belongsTo(Opstina::class, 'opstina_id');
    }

    public function okrug()
    {
        return $this->belongsTo(Okrug::class, 'okrug_id');
    }


    
}
