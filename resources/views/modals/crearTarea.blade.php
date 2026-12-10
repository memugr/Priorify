<div id="crear-tarea-modal" tabindex="-1" aria-hidden="true"
    class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative w-full max-w-3xl max-h-full">
        <div class="relative bg-nieve border-3 border-carbon rounded-lg p-8 shadow-[6px_6px_0px_#C693FF]">

            <!-- Cerrar -->
            <button type="button" data-modal-hide="crear-tarea-modal"
                class="absolute top-3 right-4 font-titulo font-bold text-xl hover:text-lavanda">✕
            </button>

            <div class="mb-6 text-center">
                <p id = "modal-tarea-titulo" class="block mb-2 font-titulo font-bold text-carbon">
                    Añadir tarea
                </p>

            </div>
            <form id="form-tarea" action="{{ route('tareas.store', $proyecto) }}" method="POST" class="space-y-5"
                data-create-action="{{ route('tareas.store', $proyecto) }}">
                @csrf
                <input type="hidden" name="_method" value="PUT" id="tarea-method" disabled>

                <!-- Títol -->
                <div class="grid-cols-1 md:grid-cols-2 gap-4 grid">
                    <div class="flex flex-col gap-5">
                        <div class="col-span-2 sm:col-span-1">
                            <label for="nombre_tarea" class="block mb-2 font-titulo font-bold text-carbon">Nombre de la
                                tarea</label>
                            <input type="text" id="titulo" name="titulo" value="{{ old('titulo') }}"
                                placeholder="Nombre de la tarea" required maxlength="150"
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none placeholder:text-lavanda" />
                            @error('nombre_tarea')
                                <p class="mt-1 text-sm font-semibold text-coral">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-2 sm:col-span-1">
                            <label for="estado_tarea"
                                class="block mb-2 font-titulo font-bold text-carbon">Estado</label>
                            <select id="estado_id" name="estado_id"
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none text-lavanda">
                                <option value="">Seleccionar estado</option>
                                @foreach ($estados as $estado)
                                    <option value="{{ $estado->id_estado }}"
                                        {{ old('estado_id') == $estado->id_estado ? 'selected' : '' }}>
                                        {{ $estado->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('estado_tarea')
                                <p class="mt-1 text-sm font-semibold text-coral">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Descripción -->
                        <div class="col-span-2 sm:col-span-1">
                            <label for="descripcion"
                                class="block mb-2 font-titulo font-bold text-carbon">Descripción</label>
                            <textarea id="descripcion" name="descripcion" value="{{ old('descripcion') }}" placeholder="Descripción del proyecto"
                                maxlength="1000"
                                class="w-full h-[150px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none resize-none text-lavanda">{{ old('descripcion') }}</textarea>
                            @error('descripcion')
                                <p class="mt-1 text-sm font-semibold text-coral">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>

                    <div class="flex flex-col gap-5">

                        <!-- Persona asignada -->
                        <div class="col-span-2 sm:col-span-1">
                            <label for="persona_asignada" class="block mb-2 font-titulo font-bold text-carbon">Persona
                                asignada</label>
                            <select id="persona_asignada" name="persona_asignada" required
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none text-lavanda">
                                @if ($esAdmin)
                                    <!-- Si es admin, mostrar tots els membres del projecte -->
                                    <option value="">Seleccionar persona</option>
                                    @foreach ($miembros as $miembro)
                                        <option value="{{ $miembro->id_usuario }}"
                                            {{ old('persona_asignada') == $miembro->id_usuario ? 'selected' : '' }}>
                                            {{ $miembro->nombre_usuario }}
                                        </option>
                                    @endforeach
                                @else
                                    <!-- Si no es admin, només es pot assignar a si mateix -->
                                    <option value="">Seleccionar persona</option>
                                    <option value="{{ auth()->id() }}" selected>
                                        {{ auth()->user()->nombre_usuario }}
                                    </option>
                                @endif
                            </select>
                            @error('persona_asignada')
                                <p class="mt-1 text-sm font-semibold text-coral">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Fecha de inicio -->
                        <div>
                            <label for="fecha_inicio" class="block mb-2 font-titulo font-bold text-carbon">Fecha de
                                inicio</label>
                            <input type="date" id="fecha_inicio" name="fecha_inicio"
                                value="{{ old('fecha_inicio') }}"
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none text-lavanda" />
                            @error('fecha_inicio')
                                <p class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <!-- Fecha de entrega -->
                        <div>
                            <label for="fecha_entrega" class="block mb-2 font-titulo font-bold text-carbon">Fecha de
                                entrega</label>
                            <input type="date" id="fecha_entrega" name="fecha_vencimiento"
                                value="{{ old('fecha_vencimiento') }}"
                                class="w-full h-[50px] px-4 py-2 border-3 border-carbon rounded-md bg-nieve focus:outline-none text-lavanda" />
                            @error('fecha_vencimiento')
                                <p class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>

                </div>

                <button id = "modal-tarea-submit" type="submit"
                    class="w-full py-2 bg-verde_hada border-3 border-carbon rounded-md hover:bg-mostaza font-titulo font-bold text-carbon text-2xl">
                    Añadir
                </button>
            </form>
        </div>
    </div>
</div>

{{-- Si falla la validación, reabrir el modal --}}
@if ($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            FlowbiteInstances.getInstance('Modal', 'crear-tarea-modal').show();
        });
    </script>
@endif
