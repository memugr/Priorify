<?php

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\Usuario_proyecto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TareaController extends Controller
{

    public function cambiarEstado(Request $request, Tarea $tarea)
    {
        $proyecto = $tarea->proyecto;
        $esCreador = $tarea->creador_tarea_id == Auth::id();
        $esAsignado = $tarea->asignado_id == Auth::id();
        $esAdminProyecto = $this->esAdmin($proyecto);

        if (!$esCreador && !$esAsignado && !$esAdminProyecto) {
            session()->flash('error', 'Solo puedes mover tareas que tengas asignadas.');

            return response()->json(['ok' => false], 403);
        }

        $datos = $request->validate([
            'id_estado' => 'required|integer|exists:estados,id_estado',
        ]);

        $tarea->estado_id = $datos['id_estado'];
        $tarea->save();
        session()->flash('success', '¡Estado de la tarea actualizado!');

        return response()->json([
            'ok' => true,
            'estado_id' => $tarea->estado_id,
        ]);
    }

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
        $tarea->tarea_proyecto_id = $proyecto->id_proyecto;
        $tarea->creador_tarea_id = Auth::id();
        $tarea->titulo = $request->input('titulo');
        $tarea->descripcion = $request->input('descripcion');
        $tarea->estado_id = $request->input('estado_id');

        $esAdmin = $this->esAdmin($proyecto);
        if ($esAdmin) {
            // La persona assignada ha de ser membre del projecte (Rule::exists amb where)
            $request->validate([
                'persona_asignada' => [
                    'required',
                    Rule::exists('usuarios_proyecto', 'id_usuario_proyecto')
                        ->where('id_proyecto_usuario', $proyecto->id_proyecto),
                ],
            ]);
            $asignado = $request->input('persona_asignada');
        } else {
            // Un membre només pot assignar-se a si mateix
            $asignado = Auth::id();
        }
        $tarea->asignado_id = $asignado;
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
        $esCreador = $tarea->creador_tarea_id == Auth::id();
        $esAdminProyecto = $this->esAdmin($proyecto);

        if (!$esCreador && !$esAdminProyecto) {
            return redirect()->route('proyectos.show', $proyecto)->with('error', 'No tienes permisos para editar esta tarea.');
        }

        return view('modals.editarTarea', compact('tarea'));
    }

    /**
     * Verifica si el usuario autenticado es administrador del proyecto especificado
     * 
     * @param Proyecto $proyecto
     * @return bool
     */
    private function esAdmin(Proyecto $proyecto): bool
    {
        $usuarioProyecto = Usuario_proyecto::where('id_usuario_proyecto', Auth::id())
            ->where('id_proyecto_usuario', $proyecto->id_proyecto)
            ->first();

        return $usuarioProyecto && $usuarioProyecto->id_rol_proyecto == 1;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Tarea $tarea)
    {
        $proyecto = $tarea->proyecto;
        $esCreador = $tarea->creador_tarea_id == Auth::id();
        $esAdminProyecto = $this->esAdmin($proyecto);

        if (!$esCreador && !$esAdminProyecto) {
            return redirect()
                ->route('proyectos.show', $proyecto)
                ->with('error', 'No tienes permisos para editar esta tarea.');
        }

        $request->validate([
            'titulo' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'estado_id' => 'required|exists:estados,id_estado',
            'fecha_inicio' => 'nullable|date',
            'fecha_vencimiento' => 'nullable|date',
            'persona_asignada' => [
                'nullable',
                Rule::exists('usuarios_proyecto', 'id_usuario_proyecto')
                    ->where('id_proyecto_usuario', $proyecto->id_proyecto),
            ],
        ]);

        $tarea->titulo = Str::ucfirst(trim($request->input('titulo')));
        $tarea->descripcion = Str::ucfirst(trim($request->input('descripcion', '')));
        $tarea->estado_id = $request->input('estado_id');
        $tarea->fecha_inicio = $request->input('fecha_inicio') ?: null;
        $tarea->fecha_vencimiento = $request->input('fecha_vencimiento') ?: null;

        // Només l'admin pot canviar l'assignat; per als membres s'ignora el camp
        if ($esAdminProyecto && $request->filled('persona_asignada')) {
            $tarea->asignado_id = $request->input('persona_asignada');
        }

        $tarea->save();

        return redirect()
            ->route('proyectos.show', $proyecto)
            ->with('success', '¡Tarea actualizada!');
    }

    /**
     * Remove the specified resource from storage.
     */

    public function destroy(Tarea $tarea)
    {
        $proyecto = $tarea->proyecto;

        if (!$this->esAdmin($proyecto) && $tarea->creador_tarea_id != Auth::id()) {
            $respuesta = redirect()
                ->route('proyectos.show', $proyecto)
                ->with('error', 'No tienes permisos para eliminar esta tarea.');
        } else {
            $tarea->etiquetas()->detach();
            $tarea->delete();

            $respuesta = redirect()
                ->route('proyectos.show', $proyecto)
                ->with('success', '¡Tarea eliminada!');
        }

        return $respuesta;
    }
}
