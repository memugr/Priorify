<div id="eliminar-proyecto-modal" tabindex="-1" aria-hidden="true"
    class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative w-full max-w-md max-h-full">
        <div class="relative bg-nieve border-3 border-carbon rounded-lg p-8 shadow-[6px_6px_0px_#C693FF] text-center">

            <button type="button" data-modal-hide="eliminar-proyecto-modal"
                class="absolute top-3 right-4 font-titulo font-bold text-xl hover:text-lavanda">✕</button>

            <p class="mb-2 font-titulo font-bold text-carbon text-xl">¿Eliminar proyecto?</p>
            <p class="mb-6 font-cuerpo text-carbon">
                Vas a eliminar <span class="font-bold">{{ $proyecto->nombre }}</span>. Esta acción no se puede deshacer.
            </p>

            <form action="{{ route('proyectos.destroy', $proyecto) }}" method="POST" class="flex gap-3">
                @csrf
                @method('DELETE')

                <button type="button" data-modal-hide="eliminar-proyecto-modal"
                    class="w-1/2 py-2 bg-nieve border-3 border-carbon rounded-md hover:bg-mostaza font-titulo font-bold text-carbon cursor-pointer">
                    Cancelar
                </button>
                <button type="submit"
                    class="w-1/2 py-2 bg-red-300 border-3 border-carbon rounded-md hover:bg-red-400 font-titulo font-bold text-carbon cursor-pointer">
                    Eliminar
                </button>
            </form>
        </div>
    </div>
</div>