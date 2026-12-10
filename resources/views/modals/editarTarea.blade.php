@php $id = $tarea->id_tarea; @endphp
<div id="editar-tarea-modal-{{ $id }}" tabindex="-1" aria-hidden="true"
    class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative w-full max-w-3xl max-h-full">
        <div class="relative bg-nieve border-3 border-carbon rounded-lg p-8 shadow-[6px_6px_0px_#C693FF]">

            <button type="button" data-modal-hide="editar-tarea-modal-{{ $id }}"
                class="absolute top-3 right-4 font-titulo font-bold text-xl hover:text-lavanda">✕</button>

            <div class="mb-6 text-center">
                <p class="block mb-2 font-titulo font-bold text-carbon">Editar tarea</p>
            </div>

            <form action="{{ route('tarea.update', $tarea) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid-cols-1 md:grid-cols-2 gap-4 grid">
                    <div class="flex flex-col gap-5">
                        <div>
                            <label for="titulo-{{ $id }}"
                                class="block mb-2 font-titulo font-bold text-carbon">Nombre de la tarea</label>
                            <input type="text" id="titulo-{{ $id }}" name="titulo"
                                value="{{ old('titulo', $tarea->titulo) }}" required maxlength="150"
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none placeholder:text-lavanda" />
                        </div>

                        <div>
                            <label for="estado-{{ $id }}"
                                class="block mb-2 font-titulo font-bold text-carbon">Estado</label>
                            <select id="estado-{{ $id }}" name="estado_id"
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none text-lavanda">
                                <option value="">Seleccionar estado</option>
                                @foreach ($estados as $estado)
                                    <option value="{{ $estado->id_estado }}"
                                        {{ old('estado_id', $tarea->estado_id) == $estado->id_estado ? 'selected' : '' }}>
                                        {{ $estado->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="descripcion-{{ $id }}"
                                class="block mb-2 font-titulo font-bold text-carbon">Descripción</label>
                            <textarea id="descripcion-{{ $id }}" name="descripcion" maxlength="1000"
                                class="w-full h-[150px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none resize-none text-lavanda">{{ old('descripcion', $tarea->descripcion) }}</textarea>
                        </div>
                    </div>

                    <div class="flex flex-col gap-5">
                        <div>
                            <label for="persona-{{ $id }}"
                                class="block mb-2 font-titulo font-bold text-carbon">Persona asignada</label>
                            <select id="persona-{{ $id }}" name="persona_asignada" required
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none text-lavanda">
                                @if ($esAdmin)
                                    <option value="">Seleccionar persona</option>
                                    @foreach ($miembros as $miembro)
                                        <option value="{{ $miembro->id_usuario }}"
                                            {{ old('persona_asignada', $tarea->asignado_id) == $miembro->id_usuario ? 'selected' : '' }}>
                                            {{ $miembro->nombre_usuario }}
                                        </option>
                                    @endforeach
                                @else
                                    <option value="">Seleccionar persona</option>
                                    <option value="{{ $tarea->asignado_id }}" selected>
                                        {{ optional($tarea->asignado)->nombre_usuario }}
                                    </option>
                                @endif
                            </select>
                            @error('persona_asignada')
                                <p class="mt-1 text-sm font-semibold text-coral">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="inicio-{{ $id }}"
                                class="block mb-2 font-titulo font-bold text-carbon">Fecha de inicio</label>
                            <input type="date" id="inicio-{{ $id }}" name="fecha_inicio"
                                value="{{ old('fecha_inicio', optional($tarea->fecha_inicio ? \Carbon\Carbon::parse($tarea->fecha_inicio) : null)->format('Y-m-d')) }}"
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none text-lavanda" />
                        </div>

                        <div>
                            <label for="entrega-{{ $id }}"
                                class="block mb-2 font-titulo font-bold text-carbon">Fecha de entrega</label>
                            <input type="date" id="entrega-{{ $id }}" name="fecha_vencimiento"
                                value="{{ old('fecha_vencimiento', optional($tarea->fecha_vencimiento ? \Carbon\Carbon::parse($tarea->fecha_vencimiento) : null)->format('Y-m-d')) }}"
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none text-lavanda" />
                        </div>
                    </div>
                </div>

                <button type="submit"
                    class="w-full py-2 bg-verde_hada border-3 border-carbon rounded-md hover:bg-mostaza font-titulo font-bold text-carbon text-2xl">
                    Guardar cambios
                </button>
            </form>
        </div>
    </div>
</div>
