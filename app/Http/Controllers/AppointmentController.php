<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $citas = Appointment::all();
        return response()->json($citas);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request -> validate([
            'cliente_nombre' => 'required|string',
            'cliente_tlf' => 'required|unique:appointments,cliente_tlf|digits:9',
            'dia_cita' => 'required|date|after_or_equal:today',
            'hora_cita' => 'required'
        ]);
        $nuevaCita = Appointment::create($request->all());
        return $nuevaCita;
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
            return response()->json(['error' => 'La cita no existe'], 404);
        }
        $cita->delete();
        return response()->json(['mensaje' => 'Cita cancelada correctamente'], 200);
    }
}
