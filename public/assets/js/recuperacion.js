'use strict';

let csrf = '';
const status = document.getElementById('status');

async function api(action, body) {
    const options = body === undefined ? {cache: 'no-store'} : {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrf},
        body: JSON.stringify(body),
    };
    const response = await fetch(`api/index.php?action=${encodeURIComponent(action)}`, options);
    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('application/json')) {
        throw new Error('El servidor no respondió correctamente. Inténtalo más tarde.');
    }
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'No se pudo procesar la solicitud.');
    return data;
}

async function iniciarRecuperacion() {
    const data = await api('session');
    csrf = data.csrf;
}

const requestForm = document.getElementById('request-reset-form');
if (requestForm) {
    const submit = document.getElementById('request-reset-submit');
    iniciarRecuperacion().then(() => {
        status.textContent = '';
        submit.disabled = false;
    }).catch(error => {
        status.textContent = error.message;
    });

    requestForm.addEventListener('submit', async event => {
        event.preventDefault();
        submit.disabled = true;
        status.textContent = '';
        try {
            const data = await api('request_password_reset', {
                correo: requestForm.elements.correo.value.trim(),
            });
            status.textContent = data.mensaje;
            requestForm.reset();
        } catch (error) {
            status.textContent = error.message;
        } finally {
            submit.disabled = false;
        }
    });
}

const resetForm = document.getElementById('reset-password-form');
if (resetForm) {
    const submit = document.getElementById('reset-password-submit');
    const token = new URLSearchParams(window.location.hash.slice(1)).get('token') || '';
    const tokenValido = /^[a-f0-9]{64}$/.test(token);
    if (!tokenValido) {
        status.textContent = 'El enlace no es válido o ya venció. Solicita uno nuevo.';
    } else {
        window.history.replaceState(null, '', window.location.pathname);
        iniciarRecuperacion().then(() => {
            status.textContent = '';
            resetForm.hidden = false;
            submit.disabled = false;
        }).catch(error => {
            status.textContent = error.message;
        });

        resetForm.addEventListener('submit', async event => {
            event.preventDefault();
            const password = resetForm.elements.password.value;
            const confirmacion = resetForm.elements.confirmacion.value;
            if ([...password].length < 8) {
                status.textContent = 'La contraseña debe tener al menos 8 caracteres.';
                return;
            }
            if (new TextEncoder().encode(password).length > 72) {
                status.textContent = 'La contraseña es demasiado larga (máximo 72 bytes).';
                return;
            }
            if (password !== confirmacion) {
                status.textContent = 'Las contraseñas no coinciden.';
                return;
            }

            submit.disabled = true;
            status.textContent = '';
            try {
                const data = await api('reset_password', {token, password, confirmacion});
                status.textContent = data.mensaje;
                resetForm.hidden = true;
                document.getElementById('login-link').hidden = false;
            } catch (error) {
                status.textContent = error.message;
            } finally {
                if (!resetForm.hidden) submit.disabled = false;
            }
        });
    }
}
