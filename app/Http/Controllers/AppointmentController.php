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

        // Traemos todas las citas del usuario
        $todasLasCitas = Appointment::where('user_id', $user->id)
            ->with(['service', 'worker']) 
            ->orderBy('dia_cita', 'desc') 
            ->orderBy('hora_cita', 'desc')
            ->get();

        $ahora = now();

        // Filtra las citas próximas
        $proximas = $todasLasCitas->filter(function($cita) use ($ahora) {
            $fechaCita = Carbon::parse($cita->dia_cita . ' ' . $cita->hora_cita);
            // Es próxima si es en el futuro Y además su estado no es 'cancelada'
            return $fechaCita->isAfter($ahora) && $cita->estado !== 'cancelada';
        })->values(); // resetea los índices del array para que Nuxt no se líe

        // Filtra el HISTORIAL (citas pasadas O citas que han sido canceladas)
        $historial = $todasLasCitas->filter(function($cita) use ($ahora) {
            $fechaCita = Carbon::parse($cita->dia_cita . ' ' . $cita->hora_cita);
            // Va al historial si ya pasó la fecha O si está marcada como cancelada
            return $fechaCita->isBefore($ahora) || $cita->estado === 'cancelada';
        })->values();

        // Devolvemos ambos bloques bien ordenados
        return response()->json([
            'proximas' => $proximas,
            'historial' => $historial
        ]);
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
                'error' => 'Debes pedir la cita con al menos 2 horas de antelación. Por favor, elige otra hora.'
            ], 422); 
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
                'error' => 'Ya tienes otra cita reservada para ti en ese mismo horario.'
            ], 409);  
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
                'error' => 'El peluquero ya tiene una cita en ese horario.'
            ], 409); 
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
        $cita = Appointment::find($id);
        
        if (!$cita) {
            return response()->json(['error' => 'La cita no existe'], 404);
        }

        // Validamos de forma flexible. Todo es opcional
        // así que sirve tanto para cambiar el estado como para cambiar el día/hora.
        $validatedData = $request->validate([
            'worker_id' => 'nullable|exists:workers,id', 
            'service_id' => 'nullable|exists:services,id', 
            'dia_cita' => 'nullable|date|after_or_equal:today', 
            'hora_cita' => 'nullable',
            'observaciones' => 'nullable|string',
            'estado' => 'nullable|in:pendiente,completada,cancelada,no_asistido' 
        ]);

        // Si el administrador cambia la hora o el servicio, recalculamos la hora de fin
        if (isset($validatedData['hora_cita']) || isset($validatedData['service_id'])) {
            $serviceId = $validatedData['service_id'] ?? $cita->service_id;
            $horaCita = $validatedData['hora_cita'] ?? $cita->hora_cita;
            
            $service = Service::find($serviceId);
            $inicio = Carbon::parse($horaCita);
            $fin = $inicio->copy()->addMinutes($service->duracion_minutos);
            
            $validatedData['hora_fin'] = $fin->format('H:i:s');
        }

        $cita->update($validatedData);
        
        return response()->json([
            'mensaje' => 'Cita actualizada con éxito',
            'cita' => $cita
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        $cita = Appointment::find($id);
        
        if (!$cita) {
            return response()->json(['error' => 'La cita no existe'], 404);
        }
        
        if ($cita->user_id !== $request->user()->id) {
            return response()->json(['error' => 'No tienes permiso para cancelar esta cita'], 403);
        }

        $fechaHoraCita = Carbon::parse($cita->dia_cita . ' ' . $cita->hora_cita);
        $limiteCancelacion = now()->addDay();

        if ($fechaHoraCita < $limiteCancelacion) {
            return response()->json([
                'error' => 'No se puede cancelar con menos de 24 horas de antelación. Por favor, contacta por teléfono.'
            ], 422);
        }

        // $cita->delete();
        $cita->update(['estado' => 'cancelada']);
        
        return response()->json(['mensaje' => 'Cita cancelada correctamente']);
    }

    public function horasOcupadas(Request $request)
    {
        $worker_id = $request->query('worker_id');
        $dia = $request->query('dia_cita');

        $citas = Appointment::where('worker_id', $worker_id)
                            ->where('dia_cita', $dia)
                            ->where('estado', '!=', 'cancelada') 
                            ->get(['hora_cita', 'hora_fin']);

        return response()->json($citas);
    }

    public function indexAdmin()
    {
        // Trae todas las citas de la base de datos cruzando sus relaciones
        $appointments = Appointment::with(['user', 'worker', 'service'])->get();

        return response()->json($appointments);
    }
}
