<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'correo.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'docentes.php';

function enviarCorreoConfirmacionDocente(
    array $smtp,
    string $appUrl,
    string $correo,
    string $nombre,
    string $token
): void
{
    $nombreHtml = htmlspecialchars($nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $enlace = rtrim($appUrl, '/') . '/confirmar-docente.php?token=' . rawurlencode($token);
    $enlaceHtml = htmlspecialchars($enlace, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    enviarCorreoAplicacion(
        $smtp,
        $correo,
        $nombre,
        'Confirma tu correo para la solicitud docente',
        '<!doctype html><html lang="es"><body>'
            . '<h1>Confirma tu correo electrónico</h1>'
            . '<p>Hola ' . $nombreHtml . ', confirma tu dirección para enviar tu solicitud de verificación docente.</p>'
            . '<p><a href="' . $enlaceHtml . '">Confirmar correo</a></p>'
            . '<p>El enlace vence en 24 horas. Si no solicitaste esta verificación, puedes ignorar este mensaje.</p>'
            . '</body></html>',
        "Hola {$nombre}, confirma tu correo para enviar tu solicitud docente:\n{$enlace}\n\n"
            . 'El enlace vence en 24 horas. Si no solicitaste esta verificación, ignora este mensaje.'
    );
}

function notificarAdministradoresSolicitudDocente(
    PDO $conexion,
    int $solicitudId,
    array $smtp,
    string $appUrl
): bool {
    $consulta = $conexion->prepare(
        'SELECT s.id, u.nombre, s.institucion_nombre
         FROM solicitudes_docentes s JOIN usuarios u ON u.id = s.usuario_id
         WHERE s.id = ?'
    );
    $consulta->execute([$solicitudId]);
    $solicitud = $consulta->fetch();
    if ($solicitud === false) {
        throw new RuntimeException('La solicitud docente no existe para notificar.');
    }

    $administradores = $conexion->query(
        "SELECT u.nombre, u.correo
         FROM usuarios u JOIN roles r ON r.id = u.rol_id
         WHERE r.nombre = 'administrador' AND u.activo = 1"
    )->fetchAll();
    if (!$administradores) {
        error_log('No hay administradores activos para notificar solicitudes docentes.');
        return false;
    }

    $url = rtrim($appUrl, '/') . '/admin/solicitudes_docentes.php?id=' . (int)$solicitud['id'];
    $nombreHtml = htmlspecialchars((string)$solicitud['nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $institucionHtml = htmlspecialchars((string)$solicitud['institucion_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlHtml = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $todoEnviado = true;
    foreach ($administradores as $administrador) {
        try {
            enviarCorreoAplicacion(
                $smtp,
                (string)$administrador['correo'],
                (string)$administrador['nombre'],
                'Nueva solicitud de verificación docente',
                '<!doctype html><html lang="es"><body>'
                    . '<h1>Solicitud docente pendiente</h1>'
                    . '<p>' . $nombreHtml . ' solicitó verificación para ' . $institucionHtml . '.</p>'
                    . '<p><a href="' . $urlHtml . '">Revisar solicitud en EvaluaEdu</a></p>'
                    . '</body></html>',
                "Hay una nueva solicitud de verificación docente de {$solicitud['nombre']} "
                    . "para {$solicitud['institucion_nombre']}.\nRevisar: {$url}"
            );
        } catch (Throwable $exception) {
            error_log('No se pudo enviar una notificación de solicitud docente al administrador.');
            $todoEnviado = false;
        }
    }
    if ($todoEnviado) {
        $actualizar = $conexion->prepare(
            'UPDATE solicitudes_docentes SET notificacion_admin_en = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $actualizar->execute([$solicitudId]);
    }
    return $todoEnviado;
}

function notificarSolicitanteDecisionDocente(
    array $smtp,
    string $correo,
    string $nombre,
    string $estado,
    string $observacion,
    string $appUrl
): void {
    $detalles = htmlspecialchars($observacion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $panelUrl = rtrim($appUrl, '/') . '/login.html';
    $panelUrlHtml = htmlspecialchars($panelUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $nombreHtml = htmlspecialchars($nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $mensajes = [
        'aprobada' => [
            'asunto' => 'Tu solicitud docente fue aprobada',
            'titulo' => 'Cuenta docente verificada',
            'texto' => 'Tu solicitud fue aprobada. Ya puedes ingresar al panel docente.',
        ],
        'rechazada' => [
            'asunto' => 'Actualización sobre tu solicitud docente',
            'titulo' => 'Solicitud no aprobada',
            'texto' => 'Tu solicitud no fue aprobada. El motivo registrado es:',
        ],
        'correcciones_solicitadas' => [
            'asunto' => 'Se requieren correcciones en tu solicitud docente',
            'titulo' => 'Completa las correcciones solicitadas',
            'texto' => 'Revisa las observaciones y actualiza tu solicitud:',
        ],
    ];
    if (!isset($mensajes[$estado])) {
        throw new InvalidArgumentException('Estado de notificación docente no válido.');
    }
    $mensaje = $mensajes[$estado];
    $html = '<!doctype html><html lang="es"><body><h1>' . $mensaje['titulo'] . '</h1>'
        . '<p>Hola ' . $nombreHtml . ', ' . $mensaje['texto'] . '</p>';
    $texto = "Hola {$nombre}, {$mensaje['texto']}\n";
    if ($observacion !== '') {
        $html .= '<p>' . $detalles . '</p>';
        $texto .= $observacion . "\n";
    }
    $html .= '<p><a href="' . $panelUrlHtml . '">Ingresar a EvaluaEdu</a></p></body></html>';
    $texto .= "Ingresar a EvaluaEdu: {$panelUrl}";
    enviarCorreoAplicacion($smtp, $correo, $nombre, $mensaje['asunto'], $html, $texto);
}
