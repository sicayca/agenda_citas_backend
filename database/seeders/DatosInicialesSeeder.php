<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Service;
use App\Models\Worker;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatosInicialesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'admin',
            'email' => 'admin@barberapp.com',
            'password' => Hash::make('12345678'), 
            'rol' => 'admin'
        ]);

        Service::create(['nombre' => 'Corte de Pelo', 'duracion_minutos' => 20, 'precio' => 15.00]);
        Service::create(['nombre' => 'Arreglo de Barba', 'duracion_minutos' => 20, 'precio' => 10.00]);
        Service::create(['nombre' => 'Tinte', 'duracion_minutos' => 20, 'precio' => 25.00]);

    
    }
}
