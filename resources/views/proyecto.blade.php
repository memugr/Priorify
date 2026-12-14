@extends('layouts.plantilla_main')

@section('title', $proyecto->nombre)

@section('content')
    @if (session('success'))
        <div class="mb-6 bg-[#B9E296] border-3 border-carbon rounded-md px-4 py-3 font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 bg-[#FBAABA] border-3 border-carbon rounded-md px-4 py-3 font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <a href="{{ route('proyectos.index') }}"
        class="inline-block mt-4 mb-6 px-4 py-2 bg-nieve border-3 border-carbon rounded-md hover:bg-mostaza font-semibold">
        ← Volver a proyectos
    </a>
    <div class="bg-turquesa border-3 border-carbon rounded-lg p-6 shadow-[6px_6px_0px_#C693FF]">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-2">
            <h1 class="text-3xl font-titulo font-bold">
                {{ $proyecto->nombre }}
            </h1>

            <p class="shrink-0 px-3 py-1 bg-nieve border-2 border-carbon rounded-md text-md font-semibold">
                Creado por: {{ $admin ?? 'Desconocido' }}
            </p>
        </div>

        <p class="font-cuerpo font-medium mb-4">
            {{ $proyecto->descripcion ?: 'Sin descripción' }}
        </p>

        <!-- Iconos -->
        <div class="flex items-center justify-end gap-2">

            <!-- Añadir tarea -->
            <button type="button" title="Añadir tarea" aria-label="Añadir tarea"
                class="p-2 bg-nieve border-2 border-carbon rounded-md hover:bg-mostaza cursor-pointer"
                data-modal-target="crear-tarea-modal" data-modal-toggle="crear-tarea-modal">
                <img src="{{ asset('img/plus.svg') }}" alt="Plus" class="w-6 h-6">
            </button>

            <!-- Editar -->
            <button type="button" title="Editar" aria-label="Editar"
                class="p-2 bg-nieve border-2 border-carbon rounded-md hover:bg-mostaza cursor-pointer"
                data-modal-target="modificar-proyecto-modal" data-modal-toggle="modificar-proyecto-modal">
                <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round">
                    <path d="M12 20h9" />
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z" />
                </svg>
            </button>


            <!-- Gestionar Miembros (Admin)-->
            @if ($esAdmin)
                <button type="button" title="Miembros" aria-label="Miembros"
                    class="p-2 bg-nieve border-2 border-carbon rounded-md hover:bg-mostaza cursor-pointer"
                    data-modal-target="gestionar-miembros-modal" data-modal-toggle="gestionar-miembros-modal">
                    <svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="8" r="4" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 20c0-3.5 3-6 7-6s7 2.5 7 6" />
                    </svg>
                </button>
            @endif

            <!-- Eliminar -->
            <form method="POST" action="{{ route('proyectos.destroy', $proyecto) }}"
                onsubmit="return confirm('¿Seguro que quieres eliminar este proyecto?');">
                @csrf
                @method('DELETE')
                <button type="submit" title="Eliminar" aria-label="Eliminar"
                    class="p-2 bg-nieve border-2 border-carbon rounded-md hover:bg-red-300 cursor-pointer">
                    <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M3 6h18" />
                        <path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2" />
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                        <path d="M10 11v6M14 11v6" />
                    </svg>
                </button>
            </form>
        </div>
    </div>


    <!-- =======KANBAN======= -->
    <div id="kanban-board" class="flex flex-row gap-8 overflow-x-auto pb-4">
        @foreach ($estados as $estado)
            @php
                $tareasColumna = $tareasPorEstado->get($estado->id_estado, collect());
            @endphp

            <div data-estado-id="{{ $estado->id_estado }}"
                class="kanban-column mt-8 flex flex-col w-56 shrink-0 rounded-lg transition-colors">
                <!-- Cabecera de la columna -->
                <div style="background-color: {{ $estado->color ?? '#E5E7EB' }}"
                    class="rounded-t-lg border-3 border-carbon p-4 shadow-[6px_6px_0px_#C693FF] flex items-center justify-center">
                    <h2 class="font-titulo text-xl font-bold">{{ $estado->nombre }}</h2>
                </div>

                <!-- Contenedor de tarjetas (zona de drop) -->
                <div data-dropzone="{{ $estado->id_estado }}"
                    class="kanban-dropzone flex flex-col flex-1 bg-nieve rounded-b-lg border-x-3 border-b-3 border-carbon shadow-[6px_6px_0px_#C693FF] p-3 gap-3 min-h-36">
                    @forelse ($tareasColumna as $tarea)
                        <div draggable="true"
                            data-tarea-id="{{ $tarea->id_tarea }}"
                            data-estado-actual="{{ $estado->id_estado }}"
                            class="tarea-card bg-nieve border-2 border-carbon rounded-md p-3 flex flex-col gap-2 cursor-grab active:cursor-grabbing">
                            <h3 class="font-cuerpo font-bold text-base">
                                {{ $tarea->titulo }}
                            </h3>

                            @if ($tarea->descripcion)
                                <p class="text-sm text-gray-700 line-clamp-2">
                                    {{ $tarea->descripcion }}
                                </p>
                            @endif

                            @if ($tarea->etiquetas->isNotEmpty())
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($tarea->etiquetas as $etiqueta)
                                        <span style="background-color: {{ $etiqueta->color ?? '#C693FF' }}"
                                            class="text-xs font-semibold px-2 py-0.5 border border-carbon rounded">
                                            {{ $etiqueta->nombre }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="flex items-center justify-between text-xs text-gray-600 mt-1 pt-1 border-t border-gray-300">
                                <span>{{ $tarea->asignado->nombre_usuario ?? 'Sin asignar' }}</span>
                                @if ($tarea->fecha_vencimiento)
                                    <span>{{ \Carbon\Carbon::parse($tarea->fecha_vencimiento)->format('d/m/y') }}</span>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" title="Editar" aria-label="Editar"
                                    class="p-2 bg-nieve border-2 border-carbon rounded-md hover:bg-mostaza cursor-pointer"
                                    data-modal-target="editar-tarea-modal-{{ $tarea->id_tarea }}"
                                    data-modal-toggle="editar-tarea-modal-{{ $tarea->id_tarea }}">
                                    <svg class="w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M12 20h9" />
                                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z" />
                                    </svg>
                                </button>

                                <button type="button" title="Eliminar" aria-label="Eliminar"
                                    class="p-2 bg-nieve border-2 border-carbon rounded-md hover:bg-red-300 cursor-pointer"
                                    data-modal-target="eliminar-tarea-modal-{{ $tarea->id_tarea }}"
                                    data-modal-toggle="eliminar-tarea-modal-{{ $tarea->id_tarea }}">
                                    <svg class="w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18" />
                                        <path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2" />
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                                        <path d="M10 11v6M14 11v6" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="empty-placeholder flex-1 flex items-center justify-center p-4">
                            <p class="font-cuerpo text-base text-gray-500">¡Sin tareas!</p>
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    @foreach ($tareasPorEstado->flatten() as $tarea)
        @include('modals.editarTarea', ['tarea' => $tarea, 'estados' => $estados, 'miembros' => $miembros])
        @include('modals.eliminarTarea', ['tarea' => $tarea])
    @endforeach

    @include('modals.modificarProyecto')
    @include('modals.gestionarMiembros')
    @include('modals.crearTarea')
@endsection
