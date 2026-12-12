<?php
declare(strict_types=1);

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'solicitudes_docentes.php';

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$token = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['token'] ?? '')
    : ($_GET['token'] ?? '');
$token = is_string($token) ? $token : '';
$error = '';
$success = false;
$adminNotified = false;

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método no permitido.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!is_string($csrf) || !verificarCsrf($csrf)) {
        http_response_code(403);
        $error = 'La sesión de confirmación venció. Abre nuevamente el enlace del correo.';
    } elseif (!urlTokenValido($token)) {
        http_response_code(400);
        $error = 'El enlace no es válido o ya venció. Solicita una nueva verificación.';
    } else {
        $conexion = db();
        try {
            $conexion->beginTransaction();
            $consulta = $conexion->prepare(
                'SELECT id FROM solicitudes_docentes
                 WHERE correo_token_hash = ? AND correo_token_expira_en > CURRENT_TIMESTAMP
                   AND correo_verificado_en IS NULL AND estado = \'correo_pendiente\'
                 FOR UPDATE'
            );
            $consulta->execute([hash('sha256', $token)]);
            $solicitudId = $consulta->fetchColumn();
            if ($solicitudId === false) {
                $conexion->rollBack();
                http_response_code(400);
                $error = 'El enlace no es válido o ya venció. Solicita una nueva verificación.';
            } else {
                $actualizar = $conexion->prepare(
                    'UPDATE solicitudes_docentes
                     SET estado = \'pendiente\', correo_token_hash = NULL,
                         correo_token_expira_en = NULL, correo_verificado_en = CURRENT_TIMESTAMP
                     WHERE id = ?'
                );
                $actualizar->execute([(int)$solicitudId]);
                registrarHistorialSolicitudDocente(
                    $conexion,
                    (int)$solicitudId,
                    null,
                    'correo_confirmado'
                );
                $conexion->commit();
                $success = true;
            }
        } catch (Throwable $exception) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            error_log('Error al confirmar el correo de una solicitud docente: ' . $exception);
            http_response_code(500);
            $error = 'No se pudo confirmar el correo. Inténtalo nuevamente más tarde.';
        }

        if ($success) {
            global $config, $envPath;
            try {
                $mailConfig = configuracionCorreoRecuperacion($config, $envPath);
                $adminNotified = notificarAdministradoresSolicitudDocente(
                    $conexion,
                    (int)$solicitudId,
                    $mailConfig['smtp'],
                    $mailConfig['app_url']
                );
            } catch (Throwable $exception) {
                error_log('No se pudo enviar la notificación de revisión docente al administrador.');
            }
        }
    }
} elseif (!urlTokenValido($token)) {
    http_response_code(400);
    $error = 'El enlace no es válido o ya venció. Solicita una nueva verificación.';
} else {
    $consulta = db()->prepare(
        'SELECT 1 FROM solicitudes_docentes
         WHERE correo_token_hash = ? AND correo_token_expira_en > CURRENT_TIMESTAMP
           AND correo_verificado_en IS NULL AND estado = \'correo_pendiente\''
    );
    $consulta->execute([hash('sha256', $token)]);
    if ($consulta->fetchColumn() === false) {
        http_response_code(400);
        $error = 'El enlace no es válido o ya venció. Solicita una nueva verificación.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Confirmar correo · EvaluaEdu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/estilos.css?v=docente-sin-documentos-20261204-v2" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/navidad.css?v=12"><script src="/assets/js/navidad.js?v=12" defer></script><link rel="icon" type="image/svg+xml" href="/assets/img/navidad-copo.svg?v=11.2"><link rel="stylesheet" href="/assets/css/responsive-publico-v13.css?v=13.4">
</head>
<body>
<main class="teacher-verify-page">
    <section class="auth-card teacher-verify-card" aria-labelledby="verify-title">
        <span class="teacher-status-icon" aria-hidden="true"><i class="bi bi-patch-check"></i></span>
        <?php if ($success): ?>
            <h1 id="verify-title">Correo confirmado</h1>
            <p>Tu solicitud quedó pendiente de revisión. No tendrás acceso a las funciones docentes hasta que un administrador verifique tu vinculación.</p>
            <?php if ($adminNotified): ?>
                <p class="teacher-inline-success">El administrador fue notificado por correo.</p>
            <?php else: ?>
                <p class="teacher-inline-warning">No se pudo enviar el aviso al administrador. La solicitud está visible en su panel para revisión.</p>
            <?php endif; ?>
            <a class="btn btn-primary btn-submit" href="login.html">Ir a iniciar sesión</a>
        <?php elseif ($error !== ''): ?>
            <h1 id="verify-title">No se pudo confirmar</h1>
            <p class="teacher-inline-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <a class="btn btn-outline-primary btn-submit" href="login.html">Volver a EvaluaEdu</a>
        <?php else: ?>
            <h1 id="verify-title">Confirma tu correo</h1>
            <p>Al confirmar, tu solicitud docente se enviará a revisión. La aprobación requiere una verificación institucional.</p>
            <form method="post" action="confirmar-docente.php">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn-primary btn-submit" type="submit">Confirmar correo y enviar solicitud</button>
            </form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
