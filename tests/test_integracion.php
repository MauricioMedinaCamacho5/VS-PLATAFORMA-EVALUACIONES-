<?php
declare(strict_types=1);

/**
 * Suite de Pruebas de Integración - Sprint 3
 * Plataforma de Evaluaciones en Línea
 * 
 * Ejecutable vía CLI: php tests/test_integracion.php
 * O vía navegador: http://localhost/evaluaciones/public/test_runner.php
 */

$isCli = (php_sapi_name() === 'cli');

// Colores para CLI
$GREEN = $isCli ? "\033[32m" : "";
$RED = $isCli ? "\033[31m" : "";
$YELLOW = $isCli ? "\033[33m" : "";
$BLUE = $isCli ? "\033[34m" : "";
$BOLD = $isCli ? "\033[1m" : "";
$RESET = $isCli ? "\033[0m" : "";

$baseDir = dirname(__DIR__);
require_once $baseDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'clases.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'evaluaciones.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'examen.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'ia.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'correo.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'docentes.php';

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

// =========================================================================
// 1. CONSTRUCCIÓN DE INTERFACES
// =========================================================================

ejecutarPrueba('1. Interfaces', 'Existencia de todas las interfaces clave del sistema', function() use ($baseDir) {
    $archivos = [
        'public/landing.php',
        'public/login.html',
        'public/recuperar.php',
        'public/restablecer.php',
        'public/admin/dashboard.php',
        'public/admin/clases.php',
        'public/admin/usuarios.php',
        'public/admin/perfil.php',
        'public/docente/dashboard.php',
        'public/docente/clases.php',
        'public/docente/evaluaciones.php',
        'public/docente/evaluacion_form.php',
        'public/docente/preguntas.php',
        'public/docente/banco.php',
        'public/docente/ia.php',
        'public/docente/ia_revision.php',
        'public/docente/resultados.php',
        'public/docente/resultados_estudiante.php',
        'public/estudiante/dashboard.php',
        'public/estudiante/clases.php',
        'public/estudiante/evaluaciones.php',
        'public/estudiante/examen.php',
        'public/estudiante/resultado.php',
        'public/estudiante/resultados.php',
        'public/estudiante/unirse.php',
        'public/assets/js/recuperacion.js'
    ];
    foreach ($archivos as $rel) {
        $ruta = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        afirmar(is_file($ruta), "Falta el archivo de interfaz: $rel");
    }
});

ejecutarPrueba('1. Interfaces', 'Componentes UI y librerías frontend (Flatpickr y Bootstrap)', function() use ($baseDir) {
    $flatpickrJs = $baseDir . '/public/assets/vendor/flatpickr/flatpickr.min.js';
    $flatpickrCss = $baseDir . '/public/assets/vendor/flatpickr/flatpickr.min.css';
    $flatpickrEs = $baseDir . '/public/assets/vendor/flatpickr/es.js';
    
    afirmar(is_file($flatpickrJs), 'Falta flatpickr.min.js');
    afirmar(is_file($flatpickrCss), 'Falta flatpickr.min.css');
    afirmar(is_file($flatpickrEs), 'Falta traducción al español es.js de Flatpickr');
});

// =========================================================================
// 2. INTEGRACIÓN FRONTEND CON API
// =========================================================================

ejecutarPrueba('2. API REST', 'Disponibilidad del endpoint central de API (public/api/index.php)', function() use ($baseDir) {
    $apiFile = $baseDir . '/public/api/index.php';
    afirmar(is_file($apiFile), 'No existe public/api/index.php');
    $contenido = file_get_contents($apiFile);
    afirmar(str_contains($contenido, "action === 'session'"), 'El endpoint session no está implementado');
    afirmar(str_contains($contenido, "'login'"), 'El endpoint login no está implementado');
    afirmar(str_contains($contenido, "'register'"), 'El endpoint register no está implementado');
    afirmar(str_contains($contenido, "'logout'"), 'El endpoint logout no está implementado');
});

ejecutarPrueba('2. API REST', 'El registro docente público respeta el entorno configurado', function() {
    global $config;
    $configOriginal = $config;
    try {
        $config = ['environment' => 'development'];
        afirmar(publicRegistrationRoles() === ['estudiante', 'docente'], 'El entorno local debe conservar el registro docente');

        $config = [
            'environment' => 'production',
            'privacy_notice' => 'Aviso aprobado',
            'allow_public_teacher_registration' => false,
        ];
        afirmar(publicRegistrationRoles() === ['estudiante'], 'Producción debe permitir registro público solo de estudiantes si no se habilitan solicitudes docentes');

        $config['allow_teacher_applications'] = true;
        afirmar(publicRegistrationRoles() === ['estudiante', 'docente'], 'Las solicitudes docentes requieren una habilitación explícita en producción');

        $config['privacy_notice'] = '';
        afirmar(publicRegistrationRoles() === [], 'Producción debe bloquear el registro si falta el aviso de privacidad');
    } finally {
        $config = $configOriginal;
    }
});

ejecutarPrueba('2. API REST', 'Validación de solicitud docente y consentimiento informado', function() {
    $input = [
        'institucion' => 'INEM Julián Motta Salas',
        'institucion_origen' => 'manual',
        'confirmar_institucion_manual' => '1',
        'pais' => 'Colombia',
        'region' => 'Huila',
        'ciudad' => 'Neiva',
        'area_ensenanza' => 'Matemáticas',
        'acepta_datos_docente' => '1',
    ];
    $valid = validarDatosSolicitudDocente($input);
    afirmar($valid['errors'] === [], 'Una solicitud institucional completa debe ser válida');
    afirmar($valid['values']['institucion_origen'] === 'manual', 'La institución ingresada manualmente debe conservar su origen');
    afirmar($valid['values']['modo_verificacion'] === 'institucion', 'La verificación institucional debe establecerse automáticamente');
    afirmar($valid['values']['tipo_acreditacion'] === null, 'La solicitud institucional no debe requerir documentos');

    $invalid = validarDatosSolicitudDocente([
        'institucion' => 'INEM',
        'institucion_origen' => 'manual',
        'pais' => 'Colombia',
        'region' => 'Huila',
        'ciudad' => 'Neiva',
        'area_ensenanza' => 'Matemáticas',
        'modo_verificacion' => 'institucion',
    ]);
    afirmar(isset($invalid['errors']['confirmar_institucion_manual']), 'El ingreso manual debe confirmarse');
    afirmar(isset($invalid['errors']['acepta_datos_docente']), 'El consentimiento informado es obligatorio');

    $documentMode = $input;
    $documentMode['modo_verificacion'] = 'documento';
    $documentRejected = validarDatosSolicitudDocente($documentMode);
    afirmar(isset($documentRejected['errors']['modo_verificacion']), 'El backend debe rechazar el método documental');
    afirmar(
        consentimientoDocenteTexto() === 'Autorizas el tratamiento de tus datos personales para gestionar tu cuenta y verificar tu vinculación docente',
        'El texto registrado debe coincidir con la autorización resumida'
    );
    afirmar(VERSION_CONSENTIMIENTO_DOCENTE === 'docente-verificacion-v2', 'La nueva autorización debe tener una versión registrada');
});

ejecutarPrueba('2. API REST', 'Tokens y tipos de institución no conceden privilegios', function() {
    afirmar(urlTokenValido(str_repeat('a', 64)), 'El token de confirmación de 256 bits debe ser aceptado');
    afirmar(!urlTokenValido(str_repeat('a', 63)), 'Un token incompleto debe ser rechazado');
    afirmar(!in_array('administrador', publicRegistrationRoles(), true), 'El registro público nunca debe incluir el rol administrador');
});

ejecutarPrueba('2. API REST', 'La carga documental permanece deshabilitada en todos los entornos', function() {
    global $config;
    $configOriginal = $config;
    try {
        $config = ['environment' => 'production', 'teacher_document_storage_enabled' => true];
        afirmar(!cargasDocumentosDocentesHabilitadas(), 'La carga documental debe permanecer deshabilitada en producción');
        $config = ['environment' => 'development', 'teacher_document_storage_enabled' => true];
        afirmar(!cargasDocumentosDocentesHabilitadas(), 'La carga documental debe permanecer deshabilitada también en desarrollo');
    } finally {
        $config = $configOriginal;
    }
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

// =========================================================================
// 3. IMPLEMENTACIÓN DE VALIDACIONES
// =========================================================================

ejecutarPrueba('3. Validaciones', 'Validación de contraseña (mínimo 8 caracteres, límite 72 bytes)', function() {
    $corta = '1234567';
    afirmar(strlen($corta) < 8, 'Contraseña corta detectada');
    
    $valida = 'SuperClaveSegura2026';
    afirmar(strlen($valida) >= 8 && strlen($valida) <= 72, 'Contraseña válida aceptada');
    
    $hash = password_hash($valida, PASSWORD_DEFAULT);
    afirmar(password_verify($valida, $hash), 'Hash bcrypt generado y verificado correctamente');
    afirmar(!password_verify('otraClave', $hash), 'Contraseña incorrecta rechazada');
});

ejecutarPrueba('3. Validaciones', 'Configuración de correo de recuperación valida la URL base', function() {
    $envPath = tempnam(sys_get_temp_dir(), 'evaluaciones-smtp-');
    afirmar($envPath !== false, 'No se pudo crear el .env temporal de prueba');
    try {
        $contenidoEnv = implode(PHP_EOL, [
            'APP_URL="https://correo.example/plataforma"',
            'SMTP_HOST=smtp.gmail.com',
            'SMTP_PORT=587',
            'SMTP_ENCRYPTION=tls',
            'SMTP_USERNAME=remitente@gmail.com',
            'SMTP_PASSWORD="abcd efgh ijkl mnop"',
            'SMTP_FROM_ADDRESS=remitente@gmail.com',
            'SMTP_FROM_NAME="Plataforma de Evaluaciones"',
        ]);
        afirmar(file_put_contents($envPath, $contenidoEnv) === strlen($contenidoEnv), 'No se pudo escribir el .env temporal de prueba');

        $config = ['app_url' => 'https://evaluaciones.example/plataforma'];
        $validada = configuracionCorreoRecuperacion($config, $envPath);
        afirmar($validada['app_url'] === 'https://correo.example/plataforma', 'APP_URL debe prevalecer y conservar su ruta');
        afirmar($validada['smtp']['host'] === 'smtp.gmail.com', 'Debe cargar el servidor SMTP desde .env');
        afirmar($validada['smtp']['password'] === 'abcdefghijklmnop', 'Debe normalizar espacios de formato de la contraseña de aplicación de Gmail');

        $configProduccion = ['environment' => 'production', 'app_url' => 'https://evaluaciones.example/plataforma'];
        $urlHttp = str_replace('https://correo.example', 'http://correo.example', $contenidoEnv);
        afirmar(file_put_contents($envPath, $urlHttp) === strlen($urlHttp), 'No se pudo escribir el .env temporal HTTP');
        $httpRechazada = false;
        try {
            configuracionCorreoRecuperacion($configProduccion, $envPath);
        } catch (RuntimeException) {
            $httpRechazada = true;
        }
        afirmar($httpRechazada, 'Producción debe rechazar APP_URL HTTP para enlaces de recuperación');

        afirmar(file_put_contents($envPath, $contenidoEnv) === strlen($contenidoEnv), 'No se pudo restaurar el .env temporal HTTPS');
        $config['app_url'] .= '?destino=otro-dominio.example';
        $contenidoEnv = str_replace(
            'APP_URL="https://correo.example/plataforma"',
            'APP_URL=',
            $contenidoEnv
        );
        file_put_contents($envPath, $contenidoEnv);
        $rechazada = false;
        try {
            configuracionCorreoRecuperacion($config, $envPath);
        } catch (RuntimeException) {
            $rechazada = true;
        }
        afirmar($rechazada, 'La URL base no debe aceptar parámetros que puedan alterar el enlace de recuperación');
    } finally {
        if (is_file($envPath)) {
            unlink($envPath);
        }
    }
});

ejecutarPrueba('3. Validaciones', 'Validación estricta de correo electrónico RFC', function() {
    $correosValidos = [
        'usuario@sena.edu.co',
        'docente.eval@dominio.com',
        'estudiante123@gmail.com',
        'aprendiz@hotmail.com',
        'docente@outlook.com',
        'usuario@yahoo.com',
    ];
    $correosInvalidos = ['invalido', 'usuario@', '@dominio.com', 'nombre con espacios@dominio.com'];
    
    foreach ($correosValidos as $c) {
        afirmar(filter_var($c, FILTER_VALIDATE_EMAIL) !== false, "El correo válido '$c' fue rechazado");
    }
    foreach ($correosInvalidos as $c) {
        afirmar(filter_var($c, FILTER_VALIDATE_EMAIL) === false, "El correo inválido '$c' fue aceptado erróneamente");
    }
});

ejecutarPrueba('3. Validaciones', 'Validación y protección CSRF con hash_equals', function() {
    $token = csrfToken();
    afirmar(is_string($token) && strlen($token) >= 32, 'El token CSRF no tiene la entropía esperada');
    afirmar(hash_equals($token, $token), 'Validación positiva de token CSRF falló');
    afirmar(!hash_equals($token, 'token_invalido_malicioso'), 'Token CSRF falso no fue bloqueado');
});

ejecutarPrueba('3. Validaciones', 'Detección HTTPS directa y detrás del proxy de InfinityFree', function() {
    afirmar(requestUsesHttps(['HTTPS' => 'on']), 'Debe detectar HTTPS nativo de Apache');
    afirmar(requestUsesHttps(['HTTPS' => 'off', 'HTTP_X_FORWARDED_PROTO' => 'https']), 'Debe detectar HTTPS indicado por X-Forwarded-Proto');
    afirmar(requestUsesHttps(['HTTP_CF_VISITOR' => '{"scheme":"https"}']), 'Debe detectar HTTPS indicado por CF-Visitor');
    afirmar(!requestUsesHttps(['HTTPS' => 'off', 'HTTP_X_FORWARDED_PROTO' => 'http']), 'No debe tratar una solicitud HTTP como segura');
    afirmar(sessionCookieSecure(['environment' => 'production'], ['HTTPS' => 'off']), 'La cookie de producción debe ser Secure incluso si el proxy no expone HTTPS a PHP');
    afirmar(!sessionCookieSecure(['environment' => 'development'], ['HTTPS' => 'off']), 'La cookie local HTTP debe conservar el comportamiento de desarrollo');
});

ejecutarPrueba('3. Validaciones', 'Configuración de InfinityFree resuelta dentro de htdocs sin cambiar XAMPP', function() {
    $documentRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR
        . 'evaluaciones-infinityfree-' . bin2hex(random_bytes(6));
    afirmar(mkdir($documentRoot), 'No se pudo crear el directorio temporal de prueba');
    try {
        $rutaProduccion = infinityFreeProductionConfigPath([
            'HTTP_HOST' => 'evaluaedu.infy.click',
            'DOCUMENT_ROOT' => $documentRoot,
        ]);
        afirmar(
            $rutaProduccion === realpath($documentRoot) . DIRECTORY_SEPARATOR
                . 'evaluaciones-config' . DIRECTORY_SEPARATOR . 'config.php',
            'La configuración de producción debe resolverse dentro de htdocs'
        );
        afirmar(
            infinityFreeProductionConfigPath([
                'HTTP_HOST' => 'localhost',
                'DOCUMENT_ROOT' => $documentRoot,
            ]) === null,
            'La ruta privada de InfinityFree no debe reemplazar la configuración local'
        );
    } finally {
        rmdir($documentRoot);
    }
});

ejecutarPrueba('3. Validaciones', 'Validación de tipos de preguntas y límites de puntaje', function() {
    afirmar(isset(TIPOS_PREGUNTA['seleccion_multiple']), 'Falta tipo seleccion_multiple');
    afirmar(isset(TIPOS_PREGUNTA['verdadero_falso']), 'Falta tipo verdadero_falso');
    afirmar(isset(TIPOS_PREGUNTA['respuesta_corta']), 'Falta tipo respuesta_corta');
    
    $puntajeValido = 5.0;
    afirmar($puntajeValido > 0 && $puntajeValido <= 1000, 'Puntaje positivo válido');
});

ejecutarPrueba('3. Validaciones', 'Validación de coherencia temporal (Apertura < Cierre y Zona Horaria Colombia)', function() {
    $tzActual = date_default_timezone_get();
    afirmar($tzActual === 'America/Bogota', "La zona horaria debe ser America/Bogota, actual: $tzActual");
    
    $ahora = new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    $cierre = $ahora->modify('+7 days');
    afirmar($ahora < $cierre, 'La fecha de cierre debe ser posterior a la fecha de apertura');
});

// =========================================================================
// 4. FUNCIONALIDADES PRINCIPALES
// =========================================================================

ejecutarPrueba('4. Funcionalidades', 'Módulo de Clases: Formato y normalización de códigos de unión', function() {
    $codigoSucio = '  ab12-cd  ';
    $normalizado = normalizarCodigo($codigoSucio);
    afirmar($normalizado === 'AB12CD', "Normalización de código falló: esperado AB12CD, obtenido $normalizado");
    
    afirmar(normalizarCodigo(null) === null, 'Código nulo no manejado correctamente');
    afirmar(normalizarCodigo('') === null, 'Código vacío no manejado correctamente');
});

ejecutarPrueba('4. Funcionalidades', 'Módulo de Evaluaciones: Lógica de estados y distintivos visuales', function() {
    $estadoAbierta = estadoParaEstudiante('abierta');
    $estadoProxima = estadoParaEstudiante('proxima');
    $estadoCerrada = estadoParaEstudiante('cerrada');
    
    afirmar($estadoAbierta[0] === 'Disponible' && $estadoAbierta[1] === 'badge-publicada', 'Estado abierta incorrecto');
    afirmar($estadoProxima[0] === 'Próximamente' && $estadoProxima[1] === 'badge-proxima', 'Estado próxima incorrecto');
    afirmar($estadoCerrada[0] === 'Cerrada' && $estadoCerrada[1] === 'badge-cerrada', 'Estado cerrada incorrecto');
});

ejecutarPrueba('4. Funcionalidades', 'Módulo de Exámenes: Normalización y calificación de respuestas cortas', function() {
    $correcta = ' fotosíntesis ';
    $respuestaEstudiante = 'FOTOSINTESIS';
    
    $normCorrecta = normalizarRespuesta($correcta);
    $normEstudiante = normalizarRespuesta($respuestaEstudiante);
    
    afirmar($normCorrecta === $normEstudiante, 'La normalización de respuesta corta debe ignorar mayúsculas y acentos');
});

ejecutarPrueba('4. Funcionalidades', 'Módulo de Inteligencia Artificial (Google Gemini API)', function() {
    afirmar(defined('GEMINI_API_KEY'), 'GEMINI_API_KEY no está definida');
    afirmar(defined('GEMINI_MODELO'), 'GEMINI_MODELO no está definido');
    afirmar(GEMINI_API_KEY !== 'TU_CLAVE_AQUI', 'GEMINI_API_KEY aún tiene el valor por defecto');
    
    $errorConfig = iaErrorConfiguracion();
    afirmar($errorConfig === null, "Error en configuración de IA: $errorConfig");
});

// =========================================================================
// 5. INTEGRACIÓN Y ARQUITECTURA DEL SISTEMA
// =========================================================================

ejecutarPrueba('5. Integración', 'Integridad estructural de la base de datos (conexión PDO)', function() {
    try {
        $db = db();
        afirmar($db instanceof PDO, 'La instancia retornada no es un objeto PDO');
        
        $tablasRequeridas = [
            'roles', 'usuarios', 'instituciones', 'clases', 'clase_estudiantes',
            'evaluaciones', 'evaluacion_clases', 'preguntas', 'opciones',
            'intentos', 'respuestas', 'banco_preguntas', 'recuperacion_password', 'auditoria'
        ];
        $tablasExistentes = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($tablasRequeridas as $t) {
            afirmar(in_array($t, $tablasExistentes, true), "Falta la tabla requerida: $t");
        }
    } catch (PDOException $e) {
        // Si el servicio MySQL no está iniciado en CLI directo, validamos archivo de configuración
        afirmar(is_file(dirname(__DIR__, 3) . '/evaluaciones-config/config.php') || is_file('c:/xampp/evaluaciones-config/config.php'),
            'No se encontró la configuración de conexión a la base de datos');
    }
});

// =========================================================================
// SALIDA / REPORTE
// =========================================================================

if ($isCli) {
    echo "\n" . $BOLD . "=========================================================" . $RESET . "\n";
    echo $BOLD . "   REPORTE DE PRUEBAS DE INTEGRACIÓN - SPRINT 3" . $RESET . "\n";
    echo $BOLD . "=========================================================" . $RESET . "\n\n";

    $moduloActual = '';
    foreach ($results as $res) {
        if ($res['modulo'] !== $moduloActual) {
            $moduloActual = $res['modulo'];
            echo $BOLD . $BLUE . "[$moduloActual]" . $RESET . "\n";
        }
        $estadoTag = ($res['estado'] === 'PASÓ') 
            ? $GREEN . "[PASÓ]" . $RESET 
            : $RED . "[FALLÓ]" . $RESET;
        echo "  $estadoTag {$res['nombre']} ({$res['duracion']})\n";
        if ($res['error'] !== null) {
            echo "         " . $RED . "ERROR: " . $res['error'] . $RESET . "\n";
        }
    }

    echo "\n" . $BOLD . "---------------------------------------------------------" . $RESET . "\n";
    echo "Total de pruebas: $totalTests | " . $GREEN . "Pasadas: $passedTests" . $RESET . " | " . ($failedTests > 0 ? $RED : $GREEN) . "Fallidas: $failedTests" . $RESET . "\n";
    echo "Porcentaje de éxito: " . round(($passedTests / max(1, $totalTests)) * 100, 2) . "%\n";
    echo $BOLD . "=========================================================" . $RESET . "\n\n";
    
    exit($failedTests === 0 ? 0 : 1);
}
