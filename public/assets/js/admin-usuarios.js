'use strict';

(() => {
    const dialogo = document.getElementById('dialogo-eliminar-usuario');
    const formulario = document.getElementById('form-eliminar-usuario');
    const id = document.getElementById('eliminar-id');
    const nombre = document.getElementById('eliminar-nombre');
    const confirmacion = document.getElementById('eliminar-confirmacion');
    const cancelar = document.getElementById('eliminar-cancelar');
    const enviar = document.getElementById('eliminar-enviar');

    if (!dialogo || !formulario || !id || !nombre ||
        !confirmacion || !cancelar || !enviar) {
        return;
    }

    if (typeof dialogo.showModal !== 'function') {
        return;
    }

    document.querySelectorAll('[data-eliminar-id]').forEach(boton => {
        boton.disabled = false;

        boton.addEventListener('click', () => {
            formulario.reset();

            id.value = boton.dataset.eliminarId;
            nombre.textContent = boton.dataset.eliminarNombre;

            enviar.disabled = true;

            dialogo.showModal();
            confirmacion.focus();
        });
    });

    confirmacion.addEventListener('input', () => {
        enviar.disabled = confirmacion.value !== 'ELIMINAR';
    });

    cancelar.addEventListener('click', () => {
        dialogo.close();
    });

    formulario.addEventListener('submit', evento => {
        if (confirmacion.value !== 'ELIMINAR' || !id.value) {
            evento.preventDefault();
            return;
        }

        enviar.disabled = true;
    });

    dialogo.addEventListener('close', () => {
        formulario.reset();
        nombre.textContent = '';
        enviar.disabled = true;
    });
})();