<?php
declare(strict_types=1);

// Enlace para compartir: /unirse.php?codigo=AB12CD
//  - Sin sesión: guarda el código y manda al login/registro; al entrar se une automáticamente.
//  - Estudiante con sesión: va a la página de confirmación de su panel.
//  - Docente o administrador: vuelve a su panel con un aviso.

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'clases.php';
header('Cache-Control: no-store, private');

$codigo = normalizarCodigo($_GET['codigo'] ?? null);
try {
    $usuario = currentUser();
} catch (Throwable $exception) {
    error_log('Error al verificar la sesión en unirse.php: ' . $exception);
    http_response_code(503);
    exit('No se pudo verificar la sesión. Inténtalo más tarde.');
}

if ($usuario === null) {
    if ($codigo !== null) {
        guardarUnionPendiente($codigo);
    }
    header('Location: login.html?unirse=1', true, 303);
    exit;
}
if ($usuario['rol'] === 'estudiante') {
    if ($codigo !== null) {
        $resultado = unirEstudianteAClase(db(), (int)$usuario['id'], $codigo);
        if ($resultado['ok'] && isset($resultado['clase']['id'])) {
            redirigirConMensaje('estudiante/clase.php?id=' . (int)$resultado['clase']['id'], $resultado['mensaje'], $resultado['tipo']);
        }
        redirigirConMensaje('estudiante/clases.php', $resultado['mensaje'], $resultado['tipo']);
    }
    header('Location: estudiante/unirse.php', true, 303);
    exit;
}
$_SESSION['mensaje_evaluaciones'] = ['texto' => 'Has iniciado sesión como ' . ucfirst($usuario['rol']) . '. Para unirte a una clase debes usar una cuenta con rol de Estudiante (puedes crear una en una ventana de incógnito).', 'tipo' => 'info'];
header('Location: ' . (dashboardPath($usuario['rol']) ?? 'index.php'), true, 303);
exit;
