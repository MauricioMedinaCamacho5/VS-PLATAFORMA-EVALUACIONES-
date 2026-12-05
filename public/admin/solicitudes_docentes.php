<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'solicitudes_docentes.php';

$usuario = requerirRol('administrador');
$conexion = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!is_string($csrf) || !verificarCsrf($csrf)) {
        http_response_code(403);
        exit('La sesión del formulario ha vencido. Recarga la página.');
    }

    $id = filter_var($_POST['solicitud_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = $_POST['accion'] ?? null;
    if ($id === false || $id === null || !is_string($action)) {
        http_response_code(400);
        exit('Solicitud o acción no válida.');
    }

    $redirect = 'solicitudes_docentes.php?id=' . (int)$id;
    try {
        if ($action === 'reenviar_notificacion') {
            $solicitud = $conexion->prepare(
                'SELECT id, estado FROM solicitudes_docentes WHERE id = ?'
            );
            $solicitud->execute([$id]);
            $registro = $solicitud->fetch();
            if ($registro === false || $registro['estado'] !== 'pendiente') {
                throw new InvalidArgumentException('Solo se puede reenviar el aviso de solicitudes pendientes.');
            }
            global $config, $envPath;
            $mailConfig = configuracionCorreoRecuperacion($config, $envPath);
            $notificado = notificarAdministradoresSolicitudDocente(
                $conexion,
                (int)$id,
                $mailConfig['smtp'],
                $mailConfig['app_url']
            );
            $_SESSION['mensaje_solicitudes_docentes'] = $notificado
                ? 'Se envió la notificación a los administradores activos.'
                : 'No se pudo enviar el aviso a todos los administradores. La solicitud sigue visible en la fila de revisión.';
        } elseif ($action === 'reintentar_eliminacion') {
            if (($_POST['confirmar_eliminacion'] ?? '') !== '1') {
                throw new InvalidArgumentException('Confirma la eliminación del archivo pendiente.');
            }
            $conexion->beginTransaction();
            $actor = $conexion->prepare(
                "SELECT u.id FROM usuarios u JOIN roles r ON r.id = u.rol_id
                 WHERE u.id = ? AND u.activo = 1 AND r.nombre = 'administrador' FOR UPDATE"
            );
            $actor->execute([(int)$usuario['id']]);
            if ($actor->fetchColumn() === false) {
                throw new InvalidArgumentException('Tu cuenta ya no tiene permisos de administrador.');
            }
            $pendiente = $conexion->prepare(
                'SELECT documento_eliminar_pendiente FROM solicitudes_docentes
                 WHERE id = ? FOR UPDATE'
            );
            $pendiente->execute([(int)$id]);
            if (!is_string($pendiente->fetchColumn())) {
                throw new InvalidArgumentException('La solicitud no tiene archivos pendientes de eliminación.');
            }
            if (!resolverDocumentoPendienteEliminacion($conexion, (int)$id, (int)$usuario['id'])) {
                throw new InvalidArgumentException('No se pudo eliminar el archivo privado. Verifica los permisos del almacenamiento.');
            }
            $auditoria = $conexion->prepare(
                'INSERT INTO auditoria (usuario_id, evaluacion_id, accion, detalle)
                 VALUES (?, NULL, ?, ?)'
            );
            $auditoria->execute([
                (int)$usuario['id'],
                'solicitud_docente_archivo_eliminado',
                json_encode(['solicitud_id' => (int)$id], JSON_UNESCAPED_UNICODE),
            ]);
            $conexion->commit();
            $_SESSION['mensaje_solicitudes_docentes'] = 'El archivo privado pendiente fue eliminado.';
        } elseif (in_array($action, ['aprobar', 'rechazar', 'corregir'], true)) {
            if (($_POST['confirmar_decision'] ?? '') !== '1') {
                throw new InvalidArgumentException('Confirma la decisión antes de continuar.');
            }
            $observacion = $_POST['observacion'] ?? '';
            if (!is_string($observacion) || !mb_check_encoding($observacion, 'UTF-8')) {
                throw new InvalidArgumentException('Escribe una observación válida.');
            }
            $observacion = trim($observacion);
            if (in_array($action, ['rechazar', 'corregir'], true)
                && mb_strlen($observacion, 'UTF-8') < 10) {
                throw new InvalidArgumentException('El motivo debe incluir al menos 10 caracteres.');
            }
            if (mb_strlen($observacion, 'UTF-8') > 2000) {
                throw new InvalidArgumentException('La observación admite como máximo 2000 caracteres.');
            }

            $fuente = null;
            if ($action === 'aprobar') {
                if (($_POST['confirmar_vinculacion'] ?? '') !== '1') {
                    throw new InvalidArgumentException('Confirma que verificaste la vinculación con una fuente institucional fiable.');
                }
                $fuente = normalizarDatoDocente($_POST['fuente_verificacion'] ?? null, 500, 'la fuente institucional');
            }

            $conexion->beginTransaction();
            $actor = $conexion->prepare(
                "SELECT u.id FROM usuarios u JOIN roles r ON r.id = u.rol_id
                 WHERE u.id = ? AND u.activo = 1 AND r.nombre = 'administrador' FOR UPDATE"
            );
            $actor->execute([(int)$usuario['id']]);
            if ($actor->fetchColumn() === false) {
                throw new InvalidArgumentException('Tu cuenta ya no tiene permisos de administrador.');
            }
            $consulta = $conexion->prepare(
                'SELECT s.*, u.id AS solicitante_id, u.nombre, u.correo, u.activo
                 FROM solicitudes_docentes s JOIN usuarios u ON u.id = s.usuario_id
                 WHERE s.id = ? FOR UPDATE'
            );
            $consulta->execute([$id]);
            $solicitud = $consulta->fetch();
            if ($solicitud === false || $solicitud['estado'] !== 'pendiente') {
                throw new InvalidArgumentException('La solicitud ya no está pendiente de revisión.');
            }
            if ((int)$solicitud['solicitante_id'] === (int)$usuario['id']) {
                throw new InvalidArgumentException('No puedes revisar ni decidir tu propia solicitud.');
            }
            if (!empty($solicitud['documento_eliminar_pendiente'])) {
                throw new InvalidArgumentException('Resuelve primero la eliminación pendiente del documento privado.');
            }

            $estadoNuevo = match ($action) {
                'aprobar' => 'aprobada',
                'rechazar' => 'rechazada',
                default => 'correcciones_solicitadas',
            };
            if ($action === 'aprobar') {
                $rolDocente = $conexion->prepare("SELECT id FROM roles WHERE nombre = 'docente'");
                $rolDocente->execute();
                $rolDocenteId = $rolDocente->fetchColumn();
                if ($rolDocenteId === false || (int)$solicitud['activo'] !== 1) {
                    throw new InvalidArgumentException('No se puede activar una cuenta docente inactiva.');
                }
                $activar = $conexion->prepare(
                    'UPDATE usuarios SET rol_id = ? WHERE id = ? AND activo = 1'
                );
                $activar->execute([(int)$rolDocenteId, (int)$solicitud['solicitante_id']]);
                if ($activar->rowCount() !== 1) {
                    throw new RuntimeException('No se pudo activar el rol docente.');
                }
            }

            $actualizar = $conexion->prepare(
                'UPDATE solicitudes_docentes
                 SET estado = ?, observacion_admin = ?, fuente_verificacion = ?,
                     decision_por = ?, decision_en = CURRENT_TIMESTAMP,
                     notificacion_admin_en = NULL
                 WHERE id = ?'
            );
            $actualizar->execute([
                $estadoNuevo,
                $observacion !== '' ? $observacion : null,
                $fuente,
                (int)$usuario['id'],
                (int)$id,
            ]);
            if (in_array($estadoNuevo, ['aprobada', 'rechazada'], true)
                && is_string($solicitud['documento_ruta'])) {
                $encolarEliminacion = $conexion->prepare(
                    'UPDATE solicitudes_docentes
                     SET documento_eliminar_pendiente = documento_ruta,
                         documento_ruta = NULL, documento_mime = NULL,
                         documento_sha256 = NULL, documento_bytes = NULL
                     WHERE id = ?'
                );
                $encolarEliminacion->execute([(int)$id]);
                registrarHistorialSolicitudDocente(
                    $conexion,
                    (int)$id,
                    (int)$usuario['id'],
                    'documento_eliminacion_pendiente'
                );
            }
            $accionHistorial = match ($action) {
                'aprobar' => 'aprobada',
                'rechazar' => 'rechazada',
                default => 'correcciones_solicitadas',
            };
            registrarHistorialSolicitudDocente(
                $conexion,
                (int)$id,
                (int)$usuario['id'],
                $accionHistorial,
                $observacion !== '' ? $observacion : null,
                $fuente
            );
            $detalleAuditoria = json_encode([
                'solicitud_id' => (int)$id,
                'estado' => $estadoNuevo,
                'fuente_verificacion' => $fuente,
                'observacion' => $observacion,
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            $auditoria = $conexion->prepare(
                'INSERT INTO auditoria (usuario_id, evaluacion_id, accion, detalle)
                 VALUES (?, NULL, ?, ?)'
            );
            $auditoria->execute([(int)$usuario['id'], 'solicitud_docente_' . $estadoNuevo, $detalleAuditoria]);
            $conexion->commit();

            $resultadoCorreo = true;
            try {
                global $config, $envPath;
                $mailConfig = configuracionCorreoRecuperacion($config, $envPath);
                notificarSolicitanteDecisionDocente(
                    $mailConfig['smtp'],
                    (string)$solicitud['correo'],
                    (string)$solicitud['nombre'],
                    $estadoNuevo,
                    $observacion,
                    $mailConfig['app_url']
                );
            } catch (Throwable $exception) {
                error_log('No se pudo notificar al solicitante sobre la decisión docente.');
                $resultadoCorreo = false;
            }

            $resultadoEliminacion = true;
            if (in_array($estadoNuevo, ['aprobada', 'rechazada'], true)) {
                try {
                    $resultadoEliminacion = resolverDocumentoPendienteEliminacion(
                        $conexion,
                        (int)$id,
                        (int)$usuario['id']
                    );
                } catch (Throwable) {
                    $resultadoEliminacion = false;
                }
                if (!$resultadoEliminacion) {
                    error_log('No se pudo eliminar un documento docente después de la decisión.');
                }
            }

            $mensajes = [
                'aprobada' => 'La solicitud fue aprobada y el rol docente quedó activado.',
                'rechazada' => 'La solicitud fue rechazada y los permisos docentes permanecen bloqueados.',
                'correcciones_solicitadas' => 'Se solicitaron correcciones; el solicitante fue notificado si el SMTP está disponible.',
            ];
            $mensaje = $mensajes[$estadoNuevo];
            if (!$resultadoCorreo) {
                $mensaje .= ' No se pudo enviar el correo al solicitante.';
            }
            if (!$resultadoEliminacion) {
                $mensaje .= ' No se pudo eliminar el documento privado; requiere revisión técnica.';
            }
            $_SESSION['mensaje_solicitudes_docentes'] = $mensaje;
        } else {
            throw new InvalidArgumentException('La acción solicitada no es válida.');
        }
    } catch (InvalidArgumentException $exception) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        $_SESSION['error_solicitudes_docentes'] = $exception->getMessage();
    } catch (Throwable $exception) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        error_log('Error al procesar una decisión docente: ' . $exception);
        $_SESSION['error_solicitudes_docentes'] = 'No se pudo guardar la acción. Inténtalo más tarde.';
    }
    header('Location: ' . $redirect, true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método no permitido.');
}

$page = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
if ($page === false) {
    http_response_code(400);
    exit('Página no válida.');
}
$page = $page ?? 1;
$queryText = $_GET['q'] ?? '';
$stateFilter = $_GET['estado'] ?? '';
$dateFrom = $_GET['desde'] ?? '';
$dateTo = $_GET['hasta'] ?? '';
$allowedStates = ['', 'correo_pendiente', 'pendiente', 'correcciones_solicitadas', 'aprobada', 'rechazada'];
if (!is_string($queryText) || mb_strlen($queryText, 'UTF-8') > 160
    || !is_string($stateFilter) || !in_array($stateFilter, $allowedStates, true)) {
    http_response_code(400);
    exit('El filtro de búsqueda no es válido.');
}
foreach (['desde' => $dateFrom, 'hasta' => $dateTo] as $label => $date) {
    if ($date !== '' && (!is_string($date) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date))) {
        http_response_code(400);
        exit('La fecha de filtro no es válida.');
    }
    if ($date !== '') {
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        if (!checkdate($month, $day, $year)) {
            http_response_code(400);
            exit('La fecha de filtro no es válida.');
        }
    }
}
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    http_response_code(400);
    exit('El rango de fechas no es válido.');
}

$conditions = [];
$parameters = [];
if ($queryText !== '') {
    $search = '%' . $queryText . '%';
    $conditions[] = '(u.nombre LIKE :nombre OR u.correo LIKE :correo OR s.institucion_nombre LIKE :institucion)';
    $parameters[':nombre'] = $search;
    $parameters[':correo'] = $search;
    $parameters[':institucion'] = $search;
}
if ($stateFilter !== '') {
    $conditions[] = 's.estado = :estado';
    $parameters[':estado'] = $stateFilter;
}
if ($dateFrom !== '') {
    $conditions[] = 's.creado_en >= :desde';
    $parameters[':desde'] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '') {
    $conditions[] = 's.creado_en < :hasta';
    $parameters[':hasta'] = (new DateTimeImmutable($dateTo))->modify('+1 day')->format('Y-m-d 00:00:00');
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$listar = $conexion->prepare(
    'SELECT s.id, s.estado, s.institucion_nombre, s.creado_en, s.correo_verificado_en,
            u.nombre, u.correo
     FROM solicitudes_docentes s JOIN usuarios u ON u.id = s.usuario_id '
        . $where . ' ORDER BY s.creado_en DESC, s.id DESC LIMIT 26 OFFSET :offset'
);
foreach ($parameters as $key => $value) {
    $listar->bindValue($key, $value);
}
$listar->bindValue(':offset', ($page - 1) * 25, PDO::PARAM_INT);
$listar->execute();
$solicitudes = $listar->fetchAll();
$haySiguiente = count($solicitudes) > 25;
if ($haySiguiente) {
    array_pop($solicitudes);
}

$selectedId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($selectedId === false) {
    http_response_code(400);
    exit('Solicitud no válida.');
}
$solicitudSeleccionada = null;
$historial = [];
if ($selectedId !== null) {
    $detalle = $conexion->prepare(
        'SELECT s.*, u.nombre, u.correo, u.activo
         FROM solicitudes_docentes s JOIN usuarios u ON u.id = s.usuario_id
         WHERE s.id = ?'
    );
    $detalle->execute([$selectedId]);
    $solicitudSeleccionada = $detalle->fetch();
    if ($solicitudSeleccionada === false) {
        http_response_code(404);
        exit('No se encontró la solicitud.');
    }
    $consultaHistorial = $conexion->prepare(
        'SELECT h.accion, h.observacion, h.fuente_verificacion, h.creado_en, u.nombre AS actor
         FROM solicitudes_docentes_historial h
         LEFT JOIN usuarios u ON u.id = h.actor_usuario_id
         WHERE h.solicitud_id = ? ORDER BY h.creado_en DESC'
    );
    $consultaHistorial->execute([(int)$selectedId]);
    $historial = $consultaHistorial->fetchAll();
}

$mensaje = $_SESSION['mensaje_solicitudes_docentes'] ?? null;
$error = $_SESSION['error_solicitudes_docentes'] ?? null;
unset($_SESSION['mensaje_solicitudes_docentes'], $_SESSION['error_solicitudes_docentes']);
$titulo = 'Solicitudes docentes';
$subtitulo = 'Verifica la vinculación antes de habilitar permisos docentes';
$seccion = 'solicitudes_docentes';
$vista = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
    . 'vistas' . DIRECTORY_SEPARATOR . 'admin_solicitudes_docentes.php';
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'dashboard.php';
