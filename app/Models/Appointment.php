<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'cliente_nombre',
        'cliente_tlf',
        'dia_cita',
        'hora_cita',
        'notas_internas',
        'situacion'
    ];
}
