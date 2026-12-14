document.addEventListener("DOMContentLoaded", () => {
    const csrfToken =
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute("content") ?? "";
    let tarjetaArrastrada = null;
    let origenDropzone = null;
    let siguienteHermanoOriginal = null;

    function actualizarPlaceholderVacio(dropzone) {
        if (!dropzone) return;

        const tarjetas = dropzone.querySelectorAll(".tarea-card");
        const placeholder = dropzone.querySelector(".empty-placeholder");

        if (tarjetas.length === 0 && !placeholder) {
            const vacio = document.createElement("div");
            vacio.className =
                "empty-placeholder flex-1 flex items-center justify-center p-4";
            vacio.innerHTML =
                '<p class="font-cuerpo text-base text-gray-500">¡Sin tareas!</p>';
            dropzone.appendChild(vacio);
        } else if (tarjetas.length > 0 && placeholder) {
            placeholder.remove();
        }
    }

    document.querySelectorAll(".kanban-dropzone").forEach((dropzone) => {
        actualizarPlaceholderVacio(dropzone);
    });

    document.querySelectorAll(".tarea-card").forEach((card) => {
        card.addEventListener("dragstart", (e) => {
            if (e.target.closest("button, a, form")) {
                e.preventDefault();
                return;
            }
            tarjetaArrastrada = card;
            origenDropzone = card.closest(".kanban-dropzone");
            siguienteHermanoOriginal = card.nextElementSibling;
            card.classList.add("opacity-50");
            e.dataTransfer.effectAllowed = "move";
            e.dataTransfer.setData("text/plain", card.dataset.tareaId ?? "");
        });

        card.addEventListener("dragend", () => {
            card.classList.remove("opacity-50");
            tarjetaArrastrada = null;
            origenDropzone = null;
            siguienteHermanoOriginal = null;
            document.querySelectorAll(".kanban-dropzone").forEach((zone) => {
                zone.classList.remove("ring-4", "ring-mostaza");
            });
        });
    });

    document.querySelectorAll(".kanban-dropzone").forEach((dropzone) => {
        dropzone.addEventListener("dragover", (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = "move";
        });

        dropzone.addEventListener("dragleave", (e) => {
            if (!dropzone.contains(e.relatedTarget)) {
                dropzone.classList.remove("ring-4", "ring-mostaza");
            }
        });

        dropzone.addEventListener("drop", async (e) => {
            e.preventDefault();
            dropzone.classList.remove("ring-4", "ring-mostaza");

            if (!tarjetaArrastrada) return;

            const tarjetaMovida = tarjetaArrastrada;
            const contenedorAnterior = origenDropzone;
            const siguienteHermano = siguienteHermanoOriginal;
            const nuevoEstadoId = dropzone.dataset.dropzone;
            const estadoAnteriorId = tarjetaMovida.dataset.estadoActual;
            const tareaId = tarjetaMovida.dataset.tareaId;

            if (!nuevoEstadoId || nuevoEstadoId === estadoAnteriorId) return;

            dropzone.appendChild(tarjetaMovida);
            tarjetaMovida.dataset.estadoActual = nuevoEstadoId;
            actualizarPlaceholderVacio(dropzone);
            actualizarPlaceholderVacio(contenedorAnterior);

            try {
                const response = await fetch(`/tareas/${tareaId}/estado`, {
                    method: "PATCH",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                    },
                    body: JSON.stringify({ id_estado: Number(nuevoEstadoId) }),
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                // Recargar para que salga el mensaje 'success' de la sesión
                window.location.reload();
            } catch (error) {
                if (contenedorAnterior && tarjetaMovida) {
                    if (
                        siguienteHermano &&
                        siguienteHermano.parentNode === contenedorAnterior
                    ) {
                        contenedorAnterior.insertBefore(
                            tarjetaMovida,
                            siguienteHermano,
                        );
                    } else {
                        contenedorAnterior.appendChild(tarjetaMovida);
                    }
                    tarjetaMovida.dataset.estadoActual = estadoAnteriorId;
                    actualizarPlaceholderVacio(contenedorAnterior);
                    actualizarPlaceholderVacio(dropzone);
                }
                console.error("Error al guardar el cambio de estado:", error);

                if (error.message === "HTTP 403") {
                    window.location.reload();
                }
            }
        });
    });
});
