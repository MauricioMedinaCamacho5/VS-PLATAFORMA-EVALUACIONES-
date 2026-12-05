'use strict';

(() => {
    const form = document.getElementById('teacher-correction-form');
    if (!form) return;
    const feedback = document.getElementById('teacher-correction-feedback');
    const submit = form.querySelector('button[type="submit"]');

    form.addEventListener('submit', async event => {
        event.preventDefault();
        feedback.textContent = '';
        if (!form.reportValidity()) return;

        submit.disabled = true;
        try {
            const response = await fetch('../api/solicitudes-docentes.php?action=corregir', {
                method: 'POST',
                headers: {'X-CSRF-Token': form.elements.csrf.value},
                body: new FormData(form),
            });
            const type = response.headers.get('content-type') || '';
            if (!type.includes('application/json')) {
                throw new Error('El servidor no respondió correctamente.');
            }
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'No se pudieron enviar las correcciones.');
            feedback.textContent = data.mensaje;
            window.setTimeout(() => window.location.reload(), 1200);
        } catch (error) {
            feedback.textContent = error.message || 'No se pudieron enviar las correcciones.';
        } finally {
            submit.disabled = false;
        }
    });
})();
