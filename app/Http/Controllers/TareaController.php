<?php

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Models\Usuario_proyecto;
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
    $tarea = new Tarea();
    $tarea->tarea_proyecto_id = $proyecto instanceof Proyecto ? $proyecto->id_proyecto : $proyecto;
    $tarea->creador_tarea_id = Auth::id();
    $tarea->titulo = $request->input('titulo');
    $tarea->descripcion = $request->input('descripcion');
    $tarea->estado_id = $request->input('estado_id');

    // Resuelve el ID del usuario asignado tanto si llega 'asignado_id' como si llega 'persona_asignada'
    if ($request->filled('asignado_id')) {
        $tarea->asignado_id = $request->input('asignado_id');
    } elseif ($request->filled('persona_asignada')) {
        $tarea->asignado_id = Usuario::where('nombre_usuario', $request->input('persona_asignada'))->value('id_usuario');
    }

    $tarea->fecha_inicio = $request->input('fecha_inicio');
    $tarea->fecha_vencimiento = $request->input('fecha_vencimiento');
    $tarea->fecha_creacion = now();
    $tarea->save();

    // Guardar etiquetas en la tabla pivote etiquetas_tareas
    if ($request->filled('etiqueta_id')) {
        $tarea->etiquetas()->attach($request->input('etiqueta_id'));
    }

    return redirect()->route('proyectos.show', $tarea->tarea_proyecto_id)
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
        $proyecto = $tarea->proyecto;
        $esCreador = $tarea->creador_tarea_id === Auth::id();
        $esAdminProyecto = $this->esAdmin($proyecto);

        if (!$esCreador && !$esAdminProyecto) {
            return redirect()->route('proyectos.show', $proyecto)->with('error', 'No tienes permisos para editar esta tarea.');
        }

        return view('modals.crearTarea', compact('tarea'));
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
        if (!$this->esAdmin($tarea->proyecto) && $tarea->creador_tarea_id !== Auth::id()) {
            $respuesta = redirect()->route('tarea.show', $tarea)->with('error', 'No tienes permisos para eliminar esta tarea.');
        } else {
            Usuario_proyecto::where('id_proyecto_usuario', $tarea->proyecto->id_proyecto)->delete();
            $tarea->delete();

            $respuesta = redirect()->route('proyectos.index')->with('success', '¡Tarea eliminada!');
        }

        return $respuesta;
    }
}
