<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $citas = Appointment::where('user_id', $user->id)
            ->with(['service', 'worker']) 
            ->get();
        return response()->json($citas);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request -> validate([
            'worker_id' => 'nullable|exists:workers,id', 
            'service_id' => 'required|exists:services,id', 
            'dia_cita' => 'required|date|after_or_equal:today', 
            'hora_cita' => 'required',
            'observaciones' => 'nullable|string'
        ]);

        $service = Service::find($validatedData['service_id']);
        $inicio = Carbon::parse($validatedData['hora_cita']);
        $fin = $inicio->copy()->addMinutes($service->duracion_minutos);

        $validatedData['hora_fin'] = $fin->format('H:i:s');

        $validatedData['user_id'] = $request->user()->id;

        $solapamiento = Appointment::where('worker_id', $validatedData['worker_id'])
        ->where('dia_cita', $validatedData['dia_cita'])
        ->where(function($query) use ($inicio, $fin) {
            $query->where('hora_cita', '<', $fin->format('H:i:s'))
                  ->where('hora_fin', '>', $inicio->format('H:i:s'));
        })
        ->exists();

        if ($solapamiento) {
            return response()->json([
                'message' => 'El peluquero ya tiene una cita.'
            ]);
        }
        
        $appointment = Appointment::create($validatedData);
        return response()->json([
            'mensaje' => '¡Cita creada con éxito!',
            'cita' => $appointment
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $cita = Appointment::find($id);
        if (!$cita) {
            return response()->json(['error' => 'La cita no existe']);
        }
        $cita->delete();
        return response()->json(['mensaje' => 'Cita cancelada correctamente']);
    }

    public function horasOcupadas(Request $request)
    {
        $worker_id = $request->query('worker_id');
        $dia = $request->query('dia_cita');

        $citas = Appointment::where('worker_id', $worker_id)
                            ->where('dia_cita', $dia)
                            ->pluck('hora_cita');

        return response()->json($citas);
    }
}
