<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

function requerirRol(string $rol): array
{
    header('Cache-Control: no-store, private');
    try {
        $usuario = currentUser();
    } catch (Throwable $exception) {
        error_log('Error al verificar el acceso: ' . $exception);
        http_response_code(503);
        exit('No se pudo verificar el acceso. Inténtalo más tarde.');
    }
    $solicitudNoAprobada = $usuario !== null && $usuario['rol'] === 'solicitante_docente';
    if ($solicitudNoAprobada && $rol === 'estudiante') {
        header('Location: ../docente/solicitud.php', true, 303);
        exit;
    }
    if ($solicitudNoAprobada && $rol === 'docente') {
        header('Location: solicitud.php', true, 303);
        exit;
    }
    if ($usuario === null || $usuario['rol'] !== $rol) {
        $_SESSION['mensaje_acceso'] = $usuario === null
            ? 'Inicia sesión con una cuenta autorizada para acceder.'
            : 'No tienes permiso para acceder a ese panel.';
        // El panel de administración vuelve a su propio acceso (admin/index.html).
        header('Location: ' . ($rol === 'administrador' ? 'index.html' : '../login.html'), true, 303);
        exit;
    }
    return $usuario;
}

function requerirSolicitudDocente(): array
{
    header('Cache-Control: no-store, private');
    try {
        $usuario = currentUser();
    } catch (Throwable $exception) {
        error_log('Error al verificar el acceso a la solicitud docente: ' . $exception);
        http_response_code(503);
        exit('No se pudo verificar el acceso. Inténtalo más tarde.');
    }
    if ($usuario === null) {
        header('Location: ../login.html', true, 303);
        exit;
    }
    if ($usuario['rol'] === 'solicitante_docente') {
        return $usuario;
    }
    header('Location: ' . (dashboardPath($usuario) ?? '../login.html'), true, 303);
    exit;
}
