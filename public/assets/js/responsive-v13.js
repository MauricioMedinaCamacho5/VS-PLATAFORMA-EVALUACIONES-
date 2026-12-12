"use strict";

(() => {
    function adaptarTablas() {
        document.querySelectorAll(".app .content table.table-ui").forEach(tabla => {
            if (!tabla.tHead || tabla.tHead.rows.length !== 1) return;

            const encabezados = Array.from(tabla.tHead.rows[0].cells);

            const filas = Array.from(tabla.tBodies)
                .flatMap(cuerpo => Array.from(cuerpo.rows));

            const compatible = filas.every(fila =>
                fila.cells.length === encabezados.length &&
                Array.from(fila.cells).every(celda =>
                    celda.colSpan === 1 && celda.rowSpan === 1
                )
            );

            if (!compatible) return;

            tabla.classList.add("v13-table-mobile");

            tabla.setAttribute("role", "table");
            tabla.tHead.setAttribute("role", "rowgroup");

            encabezados.forEach(celda => {
                celda.setAttribute("role", "columnheader");
            });

            tabla.tHead.rows[0].setAttribute("role", "row");

            Array.from(tabla.tBodies).forEach(cuerpo => {
                cuerpo.setAttribute("role", "rowgroup");
            });

            filas.forEach(fila => {
                fila.setAttribute("role", "row");

                Array.from(fila.cells).forEach((celda, indice) => {
                    const etiqueta = encabezados[indice].textContent.trim() || "Acciones";

                    celda.dataset.label = etiqueta;

                    celda.setAttribute("role",
                        celda.tagName === "TH" ? "rowheader" : "cell"
                    );

                    if (indice === 0) {
                        celda.classList.add("v13-table-title");
                    }

                    if (etiqueta.toLowerCase() === "acciones") {
                        celda.classList.add("v13-table-actions");
                    }
                });
            });

            const contenedor = tabla.closest(".table-responsive");

            if (contenedor) {
                contenedor.classList.add("v13-table-container");
            }
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", adaptarTablas);
    } else {
        adaptarTablas();
    }
})();
