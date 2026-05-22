<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\Worker;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatosInicialesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Service::create(['nombre' => 'Corte de Pelo', 'duracion_minutos' => 30, 'precio' => 15.00]);
        Service::create(['nombre' => 'Arreglo de Barba', 'duracion_minutos' => 20, 'precio' => 10.00]);
        Service::create(['nombre' => 'Tinte', 'duracion_minutos' => 60, 'precio' => 25.00]);

        Worker::create(['nombre' => 'Pedro', 'especialidad' => 'Barbería']);
        Worker::create(['nombre' => 'Ana', 'especialidad' => 'Color']);
    }
}
