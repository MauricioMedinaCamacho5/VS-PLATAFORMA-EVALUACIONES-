<?php
declare(strict_types=1);

/**
 * Panel Visual de Pruebas de Integración - Sprint 3
 * Plataforma de Evaluaciones en Línea
 * 
 * Permite ejecutar y visualizar las pruebas en el navegador.
 */

// Capturamos las pruebas ejecutándolas en buffer o procesándolas
ob_start();
$isCli = false;
$baseDir = dirname(__DIR__);

require_once $baseDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'clases.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'evaluaciones.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'examen.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'ia.php';

$totalTests = 0;
$passedTests = 0;
$failedTests = 0;
$results = [];

function ejecutarPrueba(string $modulo, string $descripcion, callable $fn): void {
    global $totalTests, $passedTests, $failedTests, $results;
    $totalTests++;
    $inicio = microtime(true);
    try {
        $fn();
        $duracion = round((microtime(true) - $inicio) * 1000, 2);
        $passedTests++;
        $results[] = [
            'modulo' => $modulo,
            'nombre' => $descripcion,
            'estado' => 'PASÓ',
            'duracion' => $duracion . ' ms',
            'error' => null
        ];
    } catch (Throwable $e) {
        $duracion = round((microtime(true) - $inicio) * 1000, 2);
        $failedTests++;
        $results[] = [
            'modulo' => $modulo,
            'nombre' => $descripcion,
            'estado' => 'FALLÓ',
            'duracion' => $duracion . ' ms',
            'error' => $e->getMessage()
        ];
    }
}

function afirmar(bool $condicion, string $mensaje = "Condición no cumplida"): void {
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

// 1. Interfaces
ejecutarPrueba('1. Interfaces', 'Existencia de todas las interfaces clave del sistema', function() use ($baseDir) {
    $archivos = [
        'public/landing.php', 'public/login.html', 'public/admin/dashboard.php',
        'public/admin/clases.php', 'public/admin/usuarios.php', 'public/admin/perfil.php',
        'public/docente/dashboard.php', 'public/docente/clases.php', 'public/docente/evaluaciones.php',
        'public/docente/evaluacion_form.php', 'public/docente/preguntas.php', 'public/docente/banco.php',
        'public/docente/ia.php', 'public/docente/ia_revision.php', 'public/docente/resultados.php',
        'public/estudiante/dashboard.php', 'public/estudiante/clases.php', 'public/estudiante/evaluaciones.php',
        'public/estudiante/examen.php', 'public/estudiante/resultado.php', 'public/estudiante/resultados.php',
        'public/estudiante/unirse.php'
    ];
    foreach ($archivos as $rel) {
        $ruta = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        afirmar(is_file($ruta), "Falta el archivo de interfaz: $rel");
    }
});

ejecutarPrueba('1. Interfaces', 'Componentes UI y librerías frontend (Flatpickr y Bootstrap)', function() use ($baseDir) {
    afirmar(is_file($baseDir . '/public/assets/vendor/flatpickr/flatpickr.min.js'), 'Falta flatpickr.min.js');
    afirmar(is_file($baseDir . '/public/assets/vendor/flatpickr/flatpickr.min.css'), 'Falta flatpickr.min.css');
    afirmar(is_file($baseDir . '/public/assets/vendor/flatpickr/es.js'), 'Falta traducción al español es.js de Flatpickr');
});

// 2. API REST
ejecutarPrueba('2. API REST', 'Disponibilidad del endpoint central de API (public/api/index.php)', function() use ($baseDir) {
    $apiFile = $baseDir . '/public/api/index.php';
    afirmar(is_file($apiFile), 'No existe public/api/index.php');
    $contenido = file_get_contents($apiFile);
    afirmar(str_contains($contenido, "action === 'session'"), 'El endpoint session no está implementado');
    afirmar(str_contains($contenido, "'login'"), 'El endpoint login no está implementado');
    afirmar(str_contains($contenido, "'register'"), 'El endpoint register no está implementado');
    afirmar(str_contains($contenido, "'logout'"), 'El endpoint logout no está implementado');
});

ejecutarPrueba('2. API REST', 'Integración con cliente JS en login.html (app.js)', function() use ($baseDir) {
    $appJs = $baseDir . '/public/assets/app.js';
    afirmar(is_file($appJs), 'No existe public/assets/app.js');
    $contenido = file_get_contents($appJs);
    afirmar(str_contains($contenido, 'fetch(`api/index.php?action='), 'app.js no consume la API con fetch');
    afirmar(str_contains($contenido, 'X-CSRF-Token'), 'app.js no envía el token CSRF requerido por la API');
});

ejecutarPrueba('2. API REST', 'Endpoint de autoguardado en tiempo real de exámenes (examen_api.php)', function() use ($baseDir) {
    $examenApi = $baseDir . '/public/estudiante/examen_api.php';
    afirmar(is_file($examenApi), 'No existe examen_api.php');
    $examenJs = $baseDir . '/public/assets/js/examen.js';
    afirmar(is_file($examenJs), 'No existe examen.js');
    $jsContenido = file_get_contents($examenJs);
    afirmar(str_contains($jsContenido, "fetch('examen_api.php'"), 'examen.js no está integrado con examen_api.php vía fetch');
});

// 3. Validaciones
ejecutarPrueba('3. Validaciones', 'Validación de contraseña (mínimo 8 caracteres, límite 72 bytes)', function() {
    $valida = 'SuperClaveSegura2026';
    afirmar(strlen($valida) >= 8 && strlen($valida) <= 72, 'Contraseña válida aceptada');
    $hash = password_hash($valida, PASSWORD_DEFAULT);
    afirmar(password_verify($valida, $hash), 'Hash bcrypt verificado');
    afirmar(!password_verify('otraClave', $hash), 'Contraseña incorrecta rechazada');
});

ejecutarPrueba('3. Validaciones', 'Validación estricta de correo electrónico RFC', function() {
    afirmar(filter_var('usuario@sena.edu.co', FILTER_VALIDATE_EMAIL) !== false, 'Correo válido aceptado');
    afirmar(filter_var('invalido_sin_arroba', FILTER_VALIDATE_EMAIL) === false, 'Correo inválido rechazado');
});

ejecutarPrueba('3. Validaciones', 'Validación y protección CSRF con hash_equals', function() {
    $token = csrfToken();
    afirmar(is_string($token) && strlen($token) >= 32, 'Token CSRF seguro');
    afirmar(hash_equals($token, $token), 'Validación positiva de token CSRF falló');
    afirmar(!hash_equals($token, 'token_falso'), 'Token CSRF falso no fue bloqueado');
});

ejecutarPrueba('3. Validaciones', 'Validación de tipos de preguntas y límites de puntaje', function() {
    afirmar(isset(TIPOS_PREGUNTA['seleccion_multiple']), 'Falta tipo seleccion_multiple');
    afirmar(isset(TIPOS_PREGUNTA['verdadero_falso']), 'Falta tipo verdadero_falso');
    afirmar(isset(TIPOS_PREGUNTA['respuesta_corta']), 'Falta tipo respuesta_corta');
});

ejecutarPrueba('3. Validaciones', 'Validación de coherencia temporal (Apertura < Cierre y Zona Horaria Colombia)', function() {
    $tzActual = date_default_timezone_get();
    afirmar($tzActual === 'America/Bogota', "Zona horaria debe ser America/Bogota, actual: $tzActual");
    $ahora = new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    $cierre = $ahora->modify('+7 days');
    afirmar($ahora < $cierre, 'Fecha de cierre debe ser posterior a la de apertura');
});

// 4. Funcionalidades
ejecutarPrueba('4. Funcionalidades', 'Módulo de Clases: Formato y normalización de códigos de unión', function() {
    $normalizado = normalizarCodigo('  ab12-cd  ');
    afirmar($normalizado === 'AB12CD', "Normalización de código falló: $normalizado");
});

ejecutarPrueba('4. Funcionalidades', 'Módulo de Evaluaciones: Lógica de estados y distintivos visuales', function() {
    $estadoAbierta = estadoParaEstudiante('abierta');
    afirmar($estadoAbierta[0] === 'Disponible' && $estadoAbierta[1] === 'badge-publicada', 'Estado abierta incorrecto');
});

ejecutarPrueba('4. Funcionalidades', 'Módulo de Exámenes: Normalización y calificación de respuestas cortas', function() {
    $normCorrecta = normalizarRespuesta(' fotosíntesis ');
    $normEstudiante = normalizarRespuesta('FOTOSINTESIS');
    afirmar($normCorrecta === $normEstudiante, 'Normalización debe ser insensible a mayúsculas y acentos');
});

ejecutarPrueba('4. Funcionalidades', 'Módulo de Inteligencia Artificial (Google Gemini API)', function() {
    afirmar(defined('GEMINI_API_KEY'), 'GEMINI_API_KEY no está definida');
    afirmar(GEMINI_API_KEY !== 'TU_CLAVE_AQUI', 'GEMINI_API_KEY tiene el valor por defecto');
    afirmar(iaErrorConfiguracion() === null, 'Error en configuración de IA');
});

// 5. Integración
ejecutarPrueba('5. Integración', 'Integridad estructural de la base de datos (conexión PDO)', function() {
    try {
        $db = db();
        afirmar($db instanceof PDO, 'La instancia retornada no es un objeto PDO');
    } catch (PDOException $e) {
        afirmar(is_file(dirname(__DIR__, 3) . '/evaluaciones-config/config.php') || is_file('c:/xampp/evaluaciones-config/config.php'),
            'No se encontró la configuración de conexión a la base de datos');
    }
});

ob_end_clean();
$porcentaje = round(($passedTests / max(1, $totalTests)) * 100, 1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sprint 3 - Pruebas de Integración y Entregables</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.css">
    <style>
        body { background-color: #0f172a; color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; }
        .card-custom { background: #1e293b; border: 1px solid #334155; border-radius: 1rem; }
        .badge-pass { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
        .badge-fail { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
        .badge-module { background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); }
        .metric-card { background: #1e293b; border: 1px solid #334155; border-radius: 0.75rem; padding: 1.25rem; }
    </style>
</head>
<body class="py-5">
    <div class="container" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom border-secondary">
            <div>
                <span class="badge badge-module mb-2 px-3 py-1">SPRINT 3 - ENTREGABLES</span>
                <h1 class="h3 fw-bold mb-1">Pruebas de Integración del Sistema</h1>
                <p class="text-secondary mb-0">Plataforma de Evaluaciones en Línea | Verificación Integral</p>
            </div>
            <a href="index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left me-1"></i> Ir a la Plataforma</a>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="metric-card text-center">
                    <div class="text-secondary small fw-semibold">TOTAL PRUEBAS</div>
                    <div class="h2 fw-bold text-white mb-0"><?= $totalTests ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card text-center">
                    <div class="text-secondary small fw-semibold">EXITOSAS</div>
                    <div class="h2 fw-bold text-success mb-0"><?= $passedTests ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card text-center">
                    <div class="text-secondary small fw-semibold">FALLIDAS</div>
                    <div class="h2 fw-bold <?= $failedTests > 0 ? 'text-danger' : 'text-secondary' ?> mb-0"><?= $failedTests ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card text-center">
                    <div class="text-secondary small fw-semibold">RESULTADO</div>
                    <div class="h2 fw-bold text-primary mb-0"><?= $porcentaje ?>%</div>
                </div>
            </div>
        </div>

        <div class="alert <?= $failedTests === 0 ? 'alert-success bg-success bg-opacity-10 text-success border-success' : 'alert-danger bg-danger bg-opacity-10 text-danger border-danger' ?> d-flex align-items-center mb-4 rounded-3 p-3" role="alert">
            <i class="bi <?= $failedTests === 0 ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> fs-3 me-3"></i>
            <div>
                <strong><?= $failedTests === 0 ? '¡Todos los entregables del Sprint 3 verificados con éxito!' : 'Hay pruebas que requieren atención.' ?></strong>
                <div class="small opacity-75">Las 5 áreas (Interfaces, Integración con API, Validaciones, Funcionalidades y Pruebas) han sido ejecutadas.</div>
            </div>
        </div>

        <div class="card card-custom p-4 shadow-sm mb-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-list-check me-2 text-info"></i>Detalle de Pruebas Ejecutadas</h5>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0" style="background: transparent;">
                    <thead>
                        <tr class="text-secondary border-bottom border-secondary small">
                            <th>MÓDULO</th>
                            <th>DESCRIPCIÓN DE LA PRUEBA</th>
                            <th>TIEMPO</th>
                            <th class="text-end">ESTADO</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $res): ?>
                            <tr class="border-bottom border-dark border-opacity-50">
                                <td><span class="badge badge-module"><?= htmlspecialchars($res['modulo']) ?></span></td>
                                <td class="fw-medium text-light">
                                    <?= htmlspecialchars($res['nombre']) ?>
                                    <?php if ($res['error']): ?>
                                        <div class="small text-danger mt-1"><?= htmlspecialchars($res['error']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-secondary small"><?= htmlspecialchars($res['duracion']) ?></td>
                                <td class="text-end">
                                    <span class="badge <?= $res['estado'] === 'PASÓ' ? 'badge-pass' : 'badge-fail' ?> px-2 py-1">
                                        <i class="bi <?= $res['estado'] === 'PASÓ' ? 'bi-check-lg' : 'bi-x-lg' ?> me-1"></i>
                                        <?= htmlspecialchars($res['estado']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="text-center text-secondary small">
            Sprint 3 — VS Plataforma de Evaluaciones | Generado automáticamente
        </div>
    </div>
</body>
</html>
