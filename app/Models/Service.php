<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'nombre', 
        'precio', 
        'duracion_minutos'
    ];
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
