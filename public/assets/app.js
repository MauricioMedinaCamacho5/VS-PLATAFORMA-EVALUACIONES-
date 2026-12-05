'use strict';

let csrf = '';
let registrationEnabled = false;
let registrationReady = false;
let registrationRoles = new Set();
const registrationDisabledMessage = 'El registro está deshabilitado hasta que el administrador configure el aviso de privacidad.';
const status = document.getElementById('status');
const registerForm = document.getElementById('register');
const registerSubmit = document.getElementById('register-submit');
const privacyBox = document.getElementById('privacy-box');
const teacherFields = document.getElementById('teacher-fields');
// Destinos permitidos tras iniciar sesión (estudiante/clases.php: después de unirse con un enlace).
const panels = new Set(['admin/dashboard.php', 'docente/dashboard.php', 'docente/solicitud.php', 'estudiante/dashboard.php', 'estudiante/clases.php']);

function openDashboard(panel, registroCompletado = false) {
    if (!panels.has(panel)) throw new Error('Tu cuenta no tiene un panel válido. Contacta al administrador.');
    window.location.replace(registroCompletado ? `${panel}?registro=ok` : panel);
}

async function request(action, body) {
    const options = body === undefined ? {} : {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrf},
        body: JSON.stringify(body)
    };
    const response = await fetch(`api/index.php?action=${encodeURIComponent(action)}`, options);
    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('application/json')) {
        throw new Error('El servidor no respondió correctamente. Comprueba que Apache y PHP estén activos.');
    }
    const data = await response.json();
    if (!response.ok) {
        const error = new Error(data.error || 'Error al procesar la solicitud.');
        error.errores = data.errores && typeof data.errores === 'object' ? data.errores : null;
        throw error;
    }
    return data;
}

async function requestTeacher(action, formData) {
    const response = await fetch(`api/solicitudes-docentes.php?action=${encodeURIComponent(action)}`, {
        method: 'POST',
        headers: {'X-CSRF-Token': csrf},
        body: formData
    });
    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('application/json')) {
        throw new Error('El servidor no respondió correctamente. Comprueba que Apache y PHP estén activos.');
    }
    const data = await response.json();
    if (!response.ok) {
        const error = new Error(data.error || 'Error al procesar la solicitud docente.');
        error.errores = data.errores && typeof data.errores === 'object' ? data.errores : null;
        throw error;
    }
    return data;
}

// ---- Validación del registro: un mensaje bajo cada campo ----

const camposRegistro = {
    nombre: () => registerForm.elements.nombre,
    correo: () => registerForm.elements.correo,
    rol: () => registerForm.elements.rol,
    password: () => registerForm.elements.password,
    acepta_privacidad: () => registerForm.elements.acepta_privacidad,
};
const camposRegistroDocente = {
    institucion: () => registerForm.elements.institucion,
    pais: () => registerForm.elements.pais,
    region: () => registerForm.elements.region,
    ciudad: () => registerForm.elements.ciudad,
    area_ensenanza: () => registerForm.elements.area_ensenanza,
    modo_verificacion: () => registerForm.querySelector('input[name="modo_verificacion"]:checked')
        || registerForm.querySelector('input[name="modo_verificacion"]'),
    tipo_acreditacion: () => registerForm.elements.tipo_acreditacion,
    documento: () => registerForm.elements.documento,
    confirmar_password: () => registerForm.elements.confirmar_password,
    acepta_datos_docente: () => registerForm.elements.acepta_datos_docente,
    confirmar_institucion_manual: () => registerForm.elements.confirmar_institucion_manual,
};
let registroIntentado = false;

function esRegistroDocente() {
    return registerForm.elements.rol.value === 'docente' && registrationRoles.has('docente');
}

function camposActivosRegistro() {
    return esRegistroDocente()
        ? {...camposRegistro, ...camposRegistroDocente}
        : camposRegistro;
}

function validarCampo(nombre) {
    const campos = {...camposRegistro, ...camposRegistroDocente};
    const campo = campos[nombre]();
    const valor = campo.type === 'checkbox' ? campo.checked : campo.value;
    switch (nombre) {
        case 'nombre':
            if (!valor.trim()) return 'Escribe tu nombre completo.';
            if (valor.trim().length > 150) return 'El nombre admite como máximo 150 caracteres.';
            return '';
        case 'correo':
            if (!valor.trim()) return 'Escribe tu correo electrónico.';
            if (campo.validity.typeMismatch || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor.trim())) {
                return 'Escribe un correo válido, por ejemplo nombre@dominio.com.';
            }
            return '';
        case 'rol':
            return registrationRoles.has(valor) ? '' : 'Selecciona un rol público disponible.';
        case 'password': {
            if (!valor) return 'Escribe una contraseña.';
            const caracteres = [...valor].length;
            if (caracteres < 8) return `La contraseña debe tener al menos 8 caracteres (llevas ${caracteres}).`;
            if (new TextEncoder().encode(valor).length > 72) return 'La contraseña es demasiado larga (máximo 72 bytes).';
            return '';
        }
        case 'acepta_privacidad':
            return valor ? '' : 'Debes aceptar el aviso de tratamiento de datos.';
        case 'institucion':
        case 'pais':
        case 'region':
        case 'ciudad':
        case 'area_ensenanza':
            return valor.trim() ? '' : 'Completa este campo.';
        case 'modo_verificacion':
            return registerForm.querySelector('input[name="modo_verificacion"]:checked') ? '' : 'Selecciona un método de verificación.';
        case 'tipo_acreditacion':
            if (registerForm.elements.modo_verificacion.value !== 'documento') return '';
            return valor ? '' : 'Selecciona el tipo de acreditación.';
        case 'documento': {
            if (registerForm.elements.modo_verificacion.value !== 'documento') return '';
            const file = campo.files?.[0];
            if (!file) return 'Adjunta el documento de acreditación.';
            if (file.size > 2 * 1024 * 1024) return 'El documento debe pesar como máximo 2 MB.';
            return ['application/pdf', 'image/jpeg', 'image/png'].includes(file.type)
                || /\.(pdf|jpe?g|png)$/i.test(file.name)
                ? ''
                : 'Adjunta un documento PDF, JPG o PNG.';
        }
        case 'confirmar_password':
            if (!valor) return 'Confirma tu contraseña.';
            return valor === registerForm.elements.password.value ? '' : 'Las contraseñas no coinciden.';
        case 'acepta_datos_docente':
            return valor ? '' : 'Debes autorizar el tratamiento de datos para verificar la solicitud.';
        case 'confirmar_institucion_manual':
            return document.getElementById('institution-source').value === 'photon' || valor
                ? ''
                : 'Confirma que escribiste el nombre de la institución manualmente.';
    }
    return '';
}

function mostrarError(nombre, mensaje) {
    const contenedor = document.getElementById(`error-${nombre}`);
    contenedor.textContent = mensaje;
    contenedor.hidden = !mensaje;
    const campo = (camposRegistro[nombre] ?? camposRegistroDocente[nombre])?.();
    if (campo) {
        if (mensaje) campo.setAttribute('aria-invalid', 'true');
        else campo.removeAttribute('aria-invalid');
    }
}

function mostrarErrorFormulario(mensaje) {
    const contenedor = document.getElementById('error-formulario');
    contenedor.textContent = mensaje;
    contenedor.hidden = !mensaje;
}

function validarRegistro() {
    const errores = {};
    for (const nombre of Object.keys(camposActivosRegistro())) {
        const mensaje = validarCampo(nombre);
        mostrarError(nombre, mensaje);
        if (mensaje) errores[nombre] = mensaje;
    }
    return errores;
}

function limpiarErroresRegistro() {
    registroIntentado = false;
    for (const nombre of Object.keys({...camposRegistro, ...camposRegistroDocente})) mostrarError(nombre, '');
    mostrarErrorFormulario('');
}

// Tras el primer intento, cada campo se revalida mientras el usuario lo corrige.
for (const nombre of Object.keys({...camposRegistro, ...camposRegistroDocente})) {
    const campo = (camposRegistro[nombre] ?? camposRegistroDocente[nombre])();
    const evento = campo.tagName === 'SELECT' || campo.type === 'checkbox' ? 'change' : 'input';
    campo.addEventListener(evento, () => {
        if (registroIntentado && nombre in camposActivosRegistro()) mostrarError(nombre, validarCampo(nombre));
    });
    campo.addEventListener('blur', () => {
        if (nombre in camposActivosRegistro() && (registroIntentado || campo.value)) {
            mostrarError(nombre, validarCampo(nombre));
        }
    });
}

function actualizarFormularioDocente() {
    const teacher = esRegistroDocente();
    teacherFields.hidden = !teacher;
    teacherFields.disabled = !teacher;
    const buttonIcon = registerSubmit.querySelector('i');
    registerSubmit.lastChild.textContent = teacher ? ' Enviar solicitud docente' : ' Crear cuenta';
    buttonIcon?.classList.toggle('bi-person-plus', !teacher);
    buttonIcon?.classList.toggle('bi-send-check', teacher);
    if (!teacher) limpiarErroresRegistro();
    window.evaluaEduActualizarFormularioDocente?.(teacher);
}
registerForm.elements.rol.addEventListener('change', actualizarFormularioDocente);
registerForm.addEventListener('reset', () => window.setTimeout(actualizarFormularioDocente, 0));

registerForm.addEventListener('submit', async event => {
    event.preventDefault();
    if (!registrationEnabled) return;
    registroIntentado = true;
    status.textContent = '';
    mostrarErrorFormulario('');
    actualizarFormularioDocente();
    const teacherRegistration = esRegistroDocente();
    const errores = validarRegistro();
    const primero = Object.keys(errores)[0];
    if (primero) {
        camposActivosRegistro()[primero]().focus();
        return;
    }
    const values = Object.fromEntries(new FormData(registerForm));
    values.acepta_privacidad = registerForm.elements.acepta_privacidad.checked;
    registerSubmit.disabled = true;
    try {
        let result;
        if (teacherRegistration) {
            const formData = new FormData(registerForm);
            formData.set('acepta_privacidad', registerForm.elements.acepta_privacidad.checked ? '1' : '');
            result = await requestTeacher('registrar', formData);
        } else {
            result = await request('register', values);
        }
        registerForm.reset();
        if (teacherRegistration) {
            document.getElementById('auth-tabs').hidden = true;
            document.getElementById('login-panel').hidden = true;
            document.getElementById('register-panel').hidden = true;
            document.getElementById('teacher-registration-complete').hidden = false;
            document.getElementById('teacher-registration-message').textContent = result.mensaje;
        } else {
            openDashboard(result.panel, true);
        }
    } catch (error) {
        if (error.errores) {
            for (const [nombre, mensaje] of Object.entries(error.errores)) {
                if (nombre in camposRegistro || nombre in camposRegistroDocente) {
                    mostrarError(nombre, String(mensaje));
                }
            }
            const camposActivos = camposActivosRegistro();
            const primeroServidor = Object.keys(error.errores).find(nombre => nombre in camposActivos);
            if (primeroServidor) camposActivos[primeroServidor]().focus();
            else mostrarErrorFormulario(error.message);
        } else {
            mostrarErrorFormulario(error.message || 'No se pudo conectar con el servidor.');
        }
    } finally {
        registerSubmit.disabled = false;
    }
});

// ---- Pestañas y sesión ----

function showPanel(panel) {
    const login = panel === 'login';
    document.getElementById('login-panel').hidden = !login;
    document.getElementById('register-panel').hidden = login;
    for (const [id, active] of [['show-login', login], ['show-register', !login]]) {
        const button = document.getElementById(id);
        button.classList.toggle('active', active);
        if (active) button.setAttribute('aria-current', 'page');
        else button.removeAttribute('aria-current');
    }
}

async function refresh() {
    const data = await request('session');
    csrf = data.csrf;
    const roles = Array.isArray(data.registro_roles)
        ? data.registro_roles.filter(role => role === 'estudiante' || role === 'docente')
        : [];
    registrationRoles = new Set(roles);
    const teacherOption = document.getElementById('register-teacher-role');
    const teacherRegistrationEnabled = registrationRoles.has('docente');
    window.evaluaEduDocenteConCarga = data.carga_documentos_docentes === true;
    teacherOption.hidden = !teacherRegistrationEnabled;
    teacherOption.disabled = !teacherRegistrationEnabled;
    document.getElementById('teacher-registration-note').hidden = teacherRegistrationEnabled;
    if (!teacherRegistrationEnabled && registerForm.elements.rol.value === 'docente') {
        registerForm.elements.rol.value = '';
        registerForm.elements.rol.dispatchEvent(new Event('change', {bubbles: true}));
    }
    actualizarFormularioDocente();
    if (data.usuario && !data.mensaje) {
        openDashboard(data.panel);
        return;
    }
    document.getElementById('guest').hidden = !!data.usuario;
    document.getElementById('authenticated').hidden = !data.usuario;
    document.getElementById('identity').textContent = data.usuario ? `${data.usuario.nombre} (${data.usuario.rol})` : '';
    if (data.usuario) {
        if (!panels.has(data.panel)) throw new Error('Tu cuenta no tiene un panel válido. Contacta al administrador.');
        document.getElementById('dashboard-link').href = data.panel;
    }
    const defaultNotice = 'Al registrarte en la plataforma de evaluaciones, autorizas el tratamiento de tus datos personales (nombre y correo electrónico) para la gestión académica, presentación de pruebas y registro de evaluaciones.';
    const notice = (typeof data.aviso_privacidad === 'string' && data.aviso_privacidad.trim())
        ? data.aviso_privacidad.trim()
        : defaultNotice;
    registrationEnabled = registrationRoles.has('estudiante');
    registrationReady = true;
    document.getElementById('privacy').textContent = notice;
    privacyBox.hidden = !registrationEnabled;
    registerForm.elements.acepta_privacidad.disabled = !registrationEnabled;
    registerForm.elements.acepta_privacidad.required = true;
    registerForm.elements.acepta_privacidad.checked = true;
    registerSubmit.disabled = !registrationEnabled;
    if (!data.usuario && data.union_pendiente) {
        const {clase, docente, codigo} = data.union_pendiente;
        return `Inicia sesión o crea tu cuenta de estudiante para unirte a «${clase}» (${docente}, código ${codigo}).`;
    }
    if (!registrationEnabled) {
        return data.mensaje || registrationDisabledMessage;
    }
    return data.mensaje;
}

if (new URLSearchParams(window.location.search).get('registrar') === '1') showPanel('register');

for (const [id, panel] of [['show-login', 'login'], ['login-link', 'login'], ['show-register', 'register'], ['register-link', 'register']]) {
    document.getElementById(id).addEventListener('click', () => {
        showPanel(panel);
        status.textContent = panel === 'register' && registrationReady && !registrationEnabled
            ? registrationDisabledMessage
            : '';
        limpiarErroresRegistro();
    });
}

document.getElementById('login').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const values = Object.fromEntries(new FormData(form));
    const submit = form.querySelector('button[type="submit"]');
    submit.disabled = true;
    try {
        const result = await request('login', values);
        form.reset();
        openDashboard(result.panel);
    } catch (error) {
        status.textContent = error.message || 'No se pudo conectar con el servidor.';
    } finally {
        submit.disabled = false;
    }
});

refresh().then(message => {
    status.textContent = message || (new URLSearchParams(window.location.search).has('salida') ? 'Sesión cerrada.' : '');
}).catch(error => {
    status.textContent = error.message || 'No se pudo conectar con el servidor. Comprueba que Apache esté activo.';
});
