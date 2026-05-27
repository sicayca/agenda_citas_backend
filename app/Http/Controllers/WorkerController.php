<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Worker;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class WorkerController extends Controller
{
    public function index(){
        return Worker::all();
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
}
