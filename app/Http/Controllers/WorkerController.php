<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Worker;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class WorkerController extends Controller
{
    public function index(){
        return Worker::where('activo', true)->get();
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'especialidad' => 'required|string|max:255',
        ]);

        $usuario = User::create([
            'name' => $validatedData['nombre'],
            'email' => $validatedData['email'],
            'password' => Hash::make($validatedData['password']),
            'rol' => 'trabajador'
        ]);
        

        $trabajador = Worker::create([
            'nombre' => $validatedData['nombre'],
            'especialidad' => $validatedData['especialidad'],
            'user_id' => $usuario->id
        ]);

        return response()->json([
            'mensaje' => 'Trabajador creado correctamente',
            'trabajador' => $trabajador
        ]);
    }

    public function destroy($id)
    {
        // Busca al barbero por su ID en la tabla workers
        $worker = Worker::findOrFail($id);

        // Cuenta si tiene citas pendientes asociadas para hoy o el futuro
        $citasPendientes = $worker->appointments()
            ->where('estado', 'pendiente')
            ->where('dia_cita', '>=', now()->toDateString())
            ->count();

        // Si tiene trabajo pendiente, bloquea el borrado con un error 422
        if ($citasPendientes > 0) {
            return response()->json([
                'message' => 'No se puede dar de baja. Este barbero tiene ' . $citasPendientes . ' cita(s) futura(s) pendiente(s).'
            ], 422);
        }

        $worker->activo = false;
        $worker->save();

        return response()->json(['message' => 'Trabajador dado de baja correctamente.']);
    }
}
