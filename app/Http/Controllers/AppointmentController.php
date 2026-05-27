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
            ->orderBy('dia_cita', 'asc')
            ->orderBy('hora_cita', 'asc')
            ->get();
        return response()->json($citas);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Valida los datos básicos enviados desde el formulario
        $validatedData = $request->validate([
            'worker_id' => 'nullable|exists:workers,id', 
            'service_id' => 'required|exists:services,id', 
            'dia_cita' => 'required|date|after_or_equal:today', 
            'hora_cita' => 'required',
            'observaciones' => 'nullable|string'
        ]);

        // Establece el margen de seguridad de 2 horas desde el momento actual
        $fechaHoraCita = Carbon::parse($validatedData['dia_cita'] . ' ' . $validatedData['hora_cita']);
        $margenMinimo = now()->addHours(2); 

        // Bloquea la reserva si no cumple con la antelación mínima
        if ($fechaHoraCita->isBefore($margenMinimo)) {
            return response()->json([
                'message' => 'Debes pedir la cita con al menos 2 horas de antelación. Por favor, elige otra hora.'
            ]);
        }

        // Calcula la hora de finalización sumando la duración del servicio
        $service = Service::find($validatedData['service_id']);
        $inicio = Carbon::parse($validatedData['hora_cita']);
        $fin = $inicio->copy()->addMinutes($service->duracion_minutos);

        $validatedData['hora_fin'] = $fin->format('H:i:s');
        $validatedData['user_id'] = $request->user()->id;

        // Comprueba que el cliente no tenga otra reserva propia en ese mismo bloque de tiempo
        $solapamientoCliente = Appointment::where('user_id', $validatedData['user_id'])
            ->where('dia_cita', $validatedData['dia_cita'])
            ->where(function($query) use ($inicio, $fin) {
                $query->where('hora_cita', '<', $fin->format('H:i:s'))
                    ->where('hora_fin', '>', $inicio->format('H:i:s'));
            })
            ->exists();

        if ($solapamientoCliente) {
            return response()->json([
                'message' => 'Ya tienes otra cita reservada para ti en ese mismo horario.'
            ]);
        }

        // Comprueba que el trabajador no tenga asignada otra cita en ese mismo bloque de tiempo
        $solapamientoTrabajador = Appointment::where('worker_id', $validatedData['worker_id'])
            ->where('dia_cita', $validatedData['dia_cita'])
            ->where(function($query) use ($inicio, $fin) {
                $query->where('hora_cita', '<', $fin->format('H:i:s'))
                    ->where('hora_fin', '>', $inicio->format('H:i:s'));
            })
            ->exists();

        if ($solapamientoTrabajador) {
            return response()->json([
                'message' => 'El peluquero ya tiene una cita en ese horario.'
            ]); 
        }
        
        // Almacena el registro final en la base de datos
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
    public function destroy(Request $request, string $id)
    {
        
        $cita = Appointment::find($id);
        
        if (!$cita) {
            return response()->json(['error' => 'La cita no existe']);
        }
        
        // Verifica que el usuario que intenta borrar sea el dueño real de la cita
        if ($cita->user_id !== $request->user()->id) {
            return response()->json(['error' => 'No tienes permiso para cancelar esta cita']);
        }

        // Fusiona el día y la hora de la cita para que teng el formato.
        $fechaHoraCita = Carbon::parse($cita->dia_cita . ' ' . $cita->hora_cita);

        // Calcula el momento límite, la hora actual más 24 horas exactas
        $limiteCancelacion = now()->addDay();

        // Bloquea la cancelación si la cita ocurre antes de ese límite de 24 horas
        if ($fechaHoraCita < $limiteCancelacion) {
            return response()->json([
                'error' => 'No se puede cancelar con menos de 24 horas de antelación. Por favor, contacta por teléfono.'
            ]);
        }

        // Ejecuta el borrado definitivo si el usuario supera todas las barreras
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

    public function indexAdmin()
    {
        // Trae todas las citas de la base de datos cruzando sus relaciones
        $appointments = Appointment::with(['user', 'worker', 'service'])->get();

        return response()->json($appointments);
    }
}
