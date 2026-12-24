<?php

namespace App\Http\Controllers;

use App\Models\Estado;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Models\Usuario_proyecto;
use App\Utils\Validacio;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProyectoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Usuario_proyecto::with('proyecto')->where('id_usuario_proyecto', Auth::id());

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->whereHas('proyecto', function ($q) use ($search) {
                $q->where(function ($subQuery) use ($search) {
                    $subQuery->where('nombre', 'like', '%'.$search.'%')
                        ->orWhere('descripcion', 'like', '%'.$search.'%');
                });
            });
        }

        $proyectos = $query->get();

        return view('proyectos', compact('proyectos', 'request'));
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
    public function store(Request $request)
    {
        //
        try {
            //  Transacció: si falla el segon save, no es queda el projecte sense admin
            DB::transaction(function () use ($request) {
                $proyecto = new Proyecto;
                $proyecto->nombre = Str::ucfirst(trim($request->input('nombre')));
                $proyecto->descripcion = Str::ucfirst(trim($request->input('descripcion', '')));
                $proyecto->fecha_creacion = now();
                $proyecto->fecha_entrega = $request->input('fecha_entrega');
                $proyecto->save();

                $usuarioProyecto = new Usuario_proyecto;
                $usuarioProyecto->id_usuario_proyecto = Auth::id();
                $usuarioProyecto->id_proyecto_usuario = $proyecto->id_proyecto;
                $usuarioProyecto->id_rol_proyecto = 1; // Asignar el rol de administrador (1) al usuario que crea el proyecto
                $usuarioProyecto->save();
            });

            $resposta = redirect()->route('proyectos.index')->with('success', '¡Proyecto creado!');

        } catch (QueryException $e) {
            $missatge = Validacio::missatgeError($e);
            $resposta = redirect()->route('proyectos.index')->with('error', $missatge);
        }

        return $resposta;
    }

    /**
     * Display the specified resource.
     */
    public function show(Proyecto $proyecto)
    {
        // SECCIÓN "CREADO POR" (View de un proyecto)
        // Buscar el id del admin por el id del proyecto (Tabla Usuario_proyecto) SELECT
        $idAdmin = Usuario_proyecto::where('id_proyecto_usuario', $proyecto->id_proyecto)
            ->where('id_rol_proyecto', 1)
            ->value('id_usuario_proyecto');

        // Buscar el nom del admin
        $admin = Usuario::find($idAdmin)?->nombre_usuario;

        // MODAL: Gestionar Miembros (Admin)
        // Buscar todos los usuarios de la BDD
        $usuarios = Usuario::orderBy('nombre_usuario')->get();

        // Listado de miembros
        $miembros = Usuario::join(
            'usuarios_proyecto',
            'usuarios.id_usuario',
            '=',
            'usuarios_proyecto.id_usuario_proyecto'
        )->where('usuarios_proyecto.id_proyecto_usuario', $proyecto->id_proyecto)
            ->select('usuarios.*')
            ->get();

        // Saber si es admin y mostrar el botón de gestionar los miembros
        $esAdmin = $this->esAdmin($proyecto);

        // Estados de tareas
        $estados = Estado::orderBy('orden', 'asc')->get();

        $tareasPorEstado = Tarea::with(['etiquetas', 'asignado'])
            ->where('tarea_proyecto_id', $proyecto->id_proyecto)
            ->get()
            ->groupBy('estado_id');

        // Retorna el proyecto i quien es su admin
        return view('proyecto', compact('proyecto', 'admin', 'usuarios', 'miembros', 'esAdmin', 'estados', 'tareasPorEstado'));
    }

    /**
     * Agregar miembros en el proyecto (Admin)
     *
     * @return $missatge: Error si no es admin, éxito si se añade el miembro correctamente
     */
    public function agregarMiembro(Request $request, Proyecto $proyecto)
    {
        if (! $this->esAdmin($proyecto)) {
            $missatge = back()->with('error', 'No tienes permisos.');
        } else {
            try {
                // Comprovem si el usuario forma parte del proyecto
                $existe = Usuario_proyecto::where('id_usuario_proyecto', $request->usuario)
                    ->where('id_proyecto_usuario', $proyecto->id_proyecto)
                    ->exists();

                // Añadir miembro
                if (! $existe) {
                    $nuevoMiembro = new Usuario_proyecto;
                    $nuevoMiembro->id_usuario_proyecto = $request->usuario;
                    $nuevoMiembro->id_proyecto_usuario = $proyecto->id_proyecto;
                    $nuevoMiembro->id_rol_proyecto = 2; // Rol de membre normal
                    $nuevoMiembro->save();
                }

                $missatge = back()->with('success', 'Miembro añadido.');

            } catch (QueryException $e) {
                $missatge = back()->with('error', Validacio::missatgeError($e));
            }
        }

        return $missatge;
    }

    /**
     * Eliminar miembros del proyecto (Admin)
     *
     * @param  int  $id_usuario  El ID del usuario a eliminar del proyecto
     * @return $missatge: error si no es admin, éxito si se elimina el miembro correctamente
     */
    public function eliminarMiembro(Proyecto $proyecto, $id_usuario)
    {
        if (! $this->esAdmin($proyecto)) {
            $missatge = back()->with('error', 'No tienes permisos.');
        } else {
            try {
                Usuario_proyecto::where('id_usuario_proyecto', $id_usuario)
                    ->where(
                        'id_proyecto_usuario',
                        $proyecto->id_proyecto
                    )->where(
                        'id_rol_proyecto',
                        '!=',
                        1
                    )->delete();

                $missatge = back()->with('success', 'Miembro eliminado.');
            } catch (QueryException $e) {
                $missatge = back()->with('error', Validacio::missatgeError($e));
            }

        }

        return $missatge;
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Proyecto $proyecto)
    {
        //
    }

    /**
     * Verifica si el usuario autenticado es administrador del proyecto especificado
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
    public function update(Request $request, Proyecto $proyecto)
    {
        //
        if (! $this->esAdmin($proyecto)) {
            $resposta = redirect()->route('proyectos.show', $proyecto)->with('error', 'No tienes permisos para editar este proyecto.');
        } else {
            try {
                $proyecto->nombre = Str::ucfirst(trim($request->input('nombre')));
                $proyecto->descripcion = Str::ucfirst(trim($request->input('descripcion', '')));
                $proyecto->fecha_entrega = $request->input('fecha_entrega');
                $proyecto->save();

                $resposta = redirect()->route('proyectos.show', $proyecto)->with('success', '¡Proyecto actualizado!');
            } catch (QueryException $e) {
                $resposta = redirect()->route('proyectos.show', $proyecto)->with('error', Validacio::missatgeError($e));
            }
        }

        return $resposta;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Proyecto $proyecto)
    {
        //
        if (! $this->esAdmin($proyecto)) {
            $resposta = redirect()->route('proyectos.show', $proyecto)->with('error', 'No tienes permisos para eliminar este proyecto.');
        } else {
            try {
                DB::transaction(function () use ($proyecto) {
                    Usuario_proyecto::where('id_proyecto_usuario', $proyecto->id_proyecto)->delete();
                    $proyecto->delete();
                });

                $resposta = redirect()->route('proyectos.index')->with('success', '¡Proyecto eliminado!');
            } catch (QueryException $e) {
                $missatge = Validacio::missatgeError($e);
                $resposta = redirect()->route('proyectos.show', $proyecto)->with('error', $missatge);
            }
        }

        return $resposta;
    }
}
