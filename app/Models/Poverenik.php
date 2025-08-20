<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable; 


class Poverenik extends Authenticatable
{
    use Notifiable; 
    protected $table = 'poverenici';

    protected $fillable = [
        'ime',
        'prezime',
        'jmbg',
        'adresa',
        'telefon',
        'email',
        'datum_rodj',
        'biraliste',
        'username',
        'password',
        'nivo',
        'poverenistvo_id',
    ];

    protected $hidden = ['password','remember_token'];

    protected $casts = [
        'datum_rodj' => 'date',
    ];

    public function poverenistvo()
    {
        return $this->belongsTo(\App\Models\Poverenistvo::class, 'poverenistvo_id');
    }

        public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\ResetPoverenikPassword($token, $this->username));
    }
}
