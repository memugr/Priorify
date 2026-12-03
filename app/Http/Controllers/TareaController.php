<?php

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Models\Tarea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TareaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Proyecto $proyecto)
    {
        $datos = $request->validate([
            'titulo'           => 'required|string|max:150',
            'etiqueta'         => 'nullable|string|max:100',
            'descripcion'      => 'nullable|string|max:1000',
            'estado_id'        => 'required|exists:estados,estado_id',
            'persona_asignada' => 'required|string|max:150',
            'fecha_inicio'     => 'nullable|date',
            'fecha_vencimiento'    => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        $tarea = new Tarea();
        $tarea->nombre           = Str::ucfirst(trim($datos['titulo']));
        $tarea->etiqueta         = $datos['etiqueta'] ?? null;
        $tarea->descripcion      = $datos['descripcion'] ?? null;
        $tarea->estado_id        = $datos['estado_id'];
        $tarea->persona_asignada = $datos['asignado_id'] ?? null;
        $tarea->fecha_inicio     = $datos['fecha_inicio'] ?? null;
        $tarea->fecha_vencimiento    = $datos['fecha_vencimiento'] ?? null;
        $tarea->fecha_creacion    = now();
        $tarea->id_proyecto      = $proyecto->id_proyecto;
        $tarea->save();

        return redirect()->route('proyectos.show', $proyecto)
            ->with('success', '¡Tarea creada!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Tarea $tarea)
    {
        return view('modals.crearTarea', compact('tarea'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Tarea $tarea)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Tarea $tarea)
    {
        $proyecto = $tarea->proyecto;

        $esCreador = $tarea->creador_tarea_id === Auth::id();
        $esAdminProyecto = $this->esAdmin($proyecto);

        if (!$esCreador && !$esAdminProyecto) {
            $respuesta = redirect()
                ->route('proyectos.show', $proyecto)
                ->with('error', 'No tienes permisos para editar esta tarea.');
        } else {
            $request->validate([
                'titulo' => 'required|string|max:255',
                'descripcion' => 'nullable|string',
                'estado_id' => 'required|exists:estados,id_estado',
                'prioridad' => 'nullable|string',
                'fecha_vencimiento' => 'nullable|date',
            ]);

            $tarea->titulo = Str::ucfirst(trim($request->input('titulo')));
            $tarea->descripcion = Str::ucfirst(trim($request->input('descripcion', '')));
            $tarea->estado_id = $request->input('estado_id');
            $tarea->prioridad = $request->input('prioridad');
            $tarea->fecha_vencimiento = $request->input('fecha_vencimiento') ?: null;
            $tarea->save();

            $respuesta = redirect()
                ->route('proyectos.show', $proyecto)
                ->with('success', '¡Tarea actualizada!');
        }
        return $respuesta;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Tarea $tarea)
    {
        //
    }
}
