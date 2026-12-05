<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'solicitudes_docentes.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        respond(405, ['error' => 'Método no permitido.']);
    }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 2621440) {
        respond(413, ['error' => 'La solicitud excede el límite permitido.']);
    }
    requireCsrf();

    $action = $_GET['action'] ?? '';
    $conexion = db();
    if ($action === 'registrar') {
        if (currentUser() !== null) {
            respond(409, ['error' => 'Cierra la sesión antes de crear otra cuenta.']);
        }
        if (!in_array('docente', publicRegistrationRoles(), true)) {
            respond(403, ['error' => 'Las solicitudes docentes no están habilitadas.']);
        }

        $nombre = normalizarDatoDocente($_POST['nombre'] ?? null, 150, 'el nombre completo');
        $correo = $_POST['correo'] ?? null;
        if (!is_string($correo) || strlen(trim($correo)) > 254
            || filter_var(trim($correo), FILTER_VALIDATE_EMAIL) === false) {
            respond(422, ['error' => 'Escribe un correo electrónico válido.', 'errores' => ['correo' => 'Escribe un correo electrónico válido.']]);
        }
        $correo = mb_strtolower(trim($correo), 'UTF-8');
        $password = $_POST['password'] ?? null;
        $confirmation = $_POST['confirmar_password'] ?? null;
        if (!is_string($password) || !mb_check_encoding($password, 'UTF-8')
            || mb_strlen($password, 'UTF-8') < 8 || strlen($password) > 72) {
            respond(422, ['error' => 'La contraseña debe tener al menos 8 caracteres y no superar 72 bytes.']);
        }
        if (!is_string($confirmation) || !hash_equals($password, $confirmation)) {
            respond(422, ['error' => 'Las contraseñas no coinciden.', 'errores' => ['confirmar_password' => 'Las contraseñas no coinciden.']]);
        }
        $validation = validarDatosSolicitudDocente($_POST);
        if ($validation['errors']) {
            respond(422, ['error' => 'Revisa los datos de la solicitud.', 'errores' => $validation['errors']]);
        }
        if (!in_array($_POST['acepta_privacidad'] ?? null, ['1', 'true', 'on'], true)) {
            respond(422, [
                'error' => 'Debes aceptar el aviso de tratamiento de datos.',
                'errores' => ['acepta_privacidad' => 'Debes aceptar el aviso de tratamiento de datos.'],
            ]);
        }
        $privacyNotice = (!empty($config['privacy_notice']) && trim((string)$config['privacy_notice']) !== '')
            ? trim((string)$config['privacy_notice'])
            : 'Al registrarte en la plataforma de evaluaciones, autorizas el tratamiento de tus datos personales '
                . '(nombre y correo electrónico) para la gestión académica, presentación de pruebas y registro de evaluaciones.';
        $values = $validation['values'];
        $archivo = $_FILES['documento'] ?? [];
        if ($values['modo_verificacion'] === 'documento' && $archivo === []) {
            respond(422, ['error' => 'Adjunta el documento de acreditación.', 'errores' => ['documento' => 'Adjunta el documento de acreditación.']]);
        }

        global $config, $envPath;
        try {
            $mailConfig = configuracionCorreoRecuperacion($config, $envPath);
        } catch (Throwable $exception) {
            error_log('No está disponible el correo para confirmar una solicitud docente.');
            respond(503, ['error' => 'El correo de confirmación no está disponible. Inténtalo más tarde.']);
        }

        $documento = null;
        if ($values['modo_verificacion'] === 'documento') {
            $documento = validarYGuardarDocumentoDocente($archivo);
            if ($documento === null) {
                respond(422, ['error' => 'Adjunta un documento PDF, JPG o PNG válido.']);
            }
        } elseif ($archivo !== [] && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            respond(422, ['error' => 'No adjuntes un archivo al elegir la confirmación institucional directa.']);
        }

        $token = generarTokenSolicitudDocente();
        $hashToken = hash('sha256', $token);
        $solicitudId = null;
        try {
            $conexion->beginTransaction();
            $crearUsuario = $conexion->prepare(
                "INSERT INTO usuarios
                    (rol_id, nombre, correo, password_hash, activo, privacidad_aceptada_en, aviso_privacidad)
                 SELECT id, ?, ?, ?, 1, CURRENT_TIMESTAMP, ? FROM roles WHERE nombre = 'estudiante'"
            );
            $crearUsuario->execute([
                $nombre,
                $correo,
                password_hash($password, PASSWORD_DEFAULT),
                $privacyNotice,
            ]);
            if ($crearUsuario->rowCount() !== 1) {
                throw new RuntimeException('Falta el rol de estudiante en la base de datos.');
            }
            $usuarioId = (int)$conexion->lastInsertId();
            $crearSolicitud = $conexion->prepare(
                'INSERT INTO solicitudes_docentes
                    (usuario_id, estado, institucion_nombre, institucion_origen, institucion_osm_id,
                     pais, region, ciudad, area_ensenanza, modo_verificacion, tipo_acreditacion,
                     documento_ruta, documento_mime, documento_sha256, documento_bytes,
                     correo_token_hash, correo_token_expira_en, consentimiento_en,
                     consentimiento_version, consentimiento_texto)
                 VALUES (?, \'correo_pendiente\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                         ?, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 24 HOUR), CURRENT_TIMESTAMP,
                         ?, ?)'
            );
            $crearSolicitud->execute([
                $usuarioId,
                $values['institucion'],
                $values['institucion_origen'],
                $values['institucion_osm_id'],
                $values['pais'],
                $values['region'],
                $values['ciudad'],
                $values['area_ensenanza'],
                $values['modo_verificacion'],
                $values['tipo_acreditacion'],
                $documento['ruta'] ?? null,
                $documento['mime'] ?? null,
                $documento['sha256'] ?? null,
                $documento['bytes'] ?? null,
                $hashToken,
                VERSION_CONSENTIMIENTO_DOCENTE,
                consentimientoDocenteTexto(),
            ]);
            $solicitudId = (int)$conexion->lastInsertId();
            registrarHistorialSolicitudDocente($conexion, $solicitudId, $usuarioId, 'solicitud_creada');
            enviarCorreoConfirmacionDocente(
                $mailConfig['smtp'],
                $mailConfig['app_url'],
                $correo,
                $nombre,
                $token
            );
            registrarHistorialSolicitudDocente($conexion, $solicitudId, $usuarioId, 'correo_confirmacion_enviado');
            $conexion->commit();
        } catch (PDOException $exception) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            if ($documento !== null) {
                eliminarDocumentoPrivadoDocente($documento['ruta']);
            }
            if ($exception->getCode() === '23000' && (int)($exception->errorInfo[1] ?? 0) === 1062) {
                respond(409, ['error' => 'El correo ya está registrado. Inicia sesión o usa otro.']);
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            if ($documento !== null) {
                eliminarDocumentoPrivadoDocente($documento['ruta']);
            }
            throw $exception;
        }

        respond(201, [
            'mensaje' => 'Enviamos un enlace para confirmar tu correo. La solicitud se revisará después de confirmar.',
            'correo_enviado' => true,
        ]);
    }

    if ($action === 'corregir') {
        $usuario = currentUser();
        if ($usuario === null || $usuario['rol'] !== 'solicitante_docente') {
            respond(403, ['error' => 'No tienes una solicitud docente que pueda actualizarse.']);
        }
        $nombre = normalizarDatoDocente($_POST['nombre'] ?? null, 150, 'el nombre completo');
        $validation = validarDatosSolicitudDocente($_POST);
        if ($validation['errors']) {
            respond(422, ['error' => 'Revisa los datos de la solicitud.', 'errores' => $validation['errors']]);
        }
        $values = $validation['values'];
        $mailConfig = null;
        try {
            $mailConfig = configuracionCorreoRecuperacion($config, $envPath);
        } catch (Throwable $exception) {
            error_log('No está disponible el correo para notificar una corrección docente.');
        }

        $newDocument = null;
        $oldDocument = null;
        if (($archivo = $_FILES['documento'] ?? []) !== []
            && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($values['modo_verificacion'] !== 'documento') {
                respond(422, ['error' => 'No adjuntes un archivo al elegir la confirmación institucional directa.']);
            }
            $newDocument = validarYGuardarDocumentoDocente($archivo);
        }

        try {
            $conexion->beginTransaction();
            $solicitud = cargarSolicitudDocente($conexion, (int)$usuario['id'], true);
            if ($solicitud === false || $solicitud['estado'] !== 'correcciones_solicitadas') {
                $conexion->rollBack();
                if ($newDocument !== null) {
                    eliminarDocumentoPrivadoDocente($newDocument['ruta']);
                }
                respond(409, ['error' => 'La solicitud no está esperando correcciones.']);
            }
            if (!empty($solicitud['documento_eliminar_pendiente'])) {
                $conexion->rollBack();
                if ($newDocument !== null) {
                    eliminarDocumentoPrivadoDocente($newDocument['ruta']);
                }
                respond(409, ['error' => 'La solicitud tiene un documento privado pendiente de eliminación. Contacta al administrador antes de enviar correcciones.']);
            }
            if ($values['modo_verificacion'] === 'documento'
                && $newDocument === null
                && empty($solicitud['documento_ruta'])) {
                $conexion->rollBack();
                respond(422, ['error' => 'Adjunta un documento PDF, JPG o PNG válido.']);
            }
            $actualizarNombre = $conexion->prepare('UPDATE usuarios SET nombre = ? WHERE id = ?');
            $actualizarNombre->execute([$nombre, (int)$usuario['id']]);
            $oldDocument = $solicitud['documento_ruta'];
            $documentPath = $values['modo_verificacion'] === 'institucion'
                ? null
                : ($newDocument['ruta'] ?? $oldDocument);
            $documentMime = $values['modo_verificacion'] === 'institucion'
                ? null
                : ($newDocument['mime'] ?? $solicitud['documento_mime']);
            $documentHash = $values['modo_verificacion'] === 'institucion'
                ? null
                : ($newDocument['sha256'] ?? $solicitud['documento_sha256']);
            $documentBytes = $values['modo_verificacion'] === 'institucion'
                ? null
                : ($newDocument['bytes'] ?? $solicitud['documento_bytes']);
            $documentToDelete = $oldDocument !== null && $oldDocument !== $documentPath
                ? $oldDocument
                : null;
            $actualizar = $conexion->prepare(
                'UPDATE solicitudes_docentes
                 SET estado = \'pendiente\', institucion_nombre = ?, institucion_origen = ?,
                     institucion_osm_id = ?, pais = ?, region = ?, ciudad = ?, area_ensenanza = ?,
                     modo_verificacion = ?, tipo_acreditacion = ?, documento_ruta = ?,
                     documento_mime = ?, documento_sha256 = ?, documento_bytes = ?,
                     documento_eliminar_pendiente = ?,
                     consentimiento_en = CURRENT_TIMESTAMP, consentimiento_version = ?,
                     consentimiento_texto = ?,
                     observacion_admin = NULL, fuente_verificacion = NULL, decision_por = NULL,
                     decision_en = NULL, notificacion_admin_en = NULL
                 WHERE id = ?'
            );
            $actualizar->execute([
                $values['institucion'],
                $values['institucion_origen'],
                $values['institucion_osm_id'],
                $values['pais'],
                $values['region'],
                $values['ciudad'],
                $values['area_ensenanza'],
                $values['modo_verificacion'],
                $values['tipo_acreditacion'],
                $documentPath,
                $documentMime,
                $documentHash,
                $documentBytes,
                $documentToDelete,
                VERSION_CONSENTIMIENTO_DOCENTE,
                consentimientoDocenteTexto(),
                $solicitud['id'],
            ]);
            registrarHistorialSolicitudDocente($conexion, (int)$solicitud['id'], (int)$usuario['id'], 'correcciones_enviadas');
            if ($documentToDelete !== null) {
                registrarHistorialSolicitudDocente(
                    $conexion,
                    (int)$solicitud['id'],
                    (int)$usuario['id'],
                    'documento_eliminacion_pendiente'
                );
            }
            $conexion->commit();
        } catch (Throwable $exception) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            if ($newDocument !== null) {
                eliminarDocumentoPrivadoDocente($newDocument['ruta']);
            }
            throw $exception;
        }

        $documentCleanupWarning = false;
        if ($documentToDelete !== null) {
            try {
                $documentCleanupWarning = !resolverDocumentoPendienteEliminacion(
                    $conexion,
                    (int)$solicitud['id'],
                    (int)$usuario['id']
                );
            } catch (Throwable $exception) {
                error_log('No se pudo completar la eliminación de un documento docente reemplazado.');
                $documentCleanupWarning = true;
            }
        }
        $notified = false;
        if ($mailConfig !== null) {
            $notified = notificarAdministradoresSolicitudDocente(
                $conexion,
                (int)$solicitud['id'],
                $mailConfig['smtp'],
                $mailConfig['app_url']
            );
        }
        $message = $notified
            ? 'La solicitud corregida volvió a la fila de revisión.'
            : 'La solicitud se actualizó, pero el aviso por correo no se pudo enviar. El administrador la verá en el panel.';
        if ($documentCleanupWarning) {
            $message .= ' El archivo anterior quedó marcado para eliminación y el administrador verá la tarea pendiente en el panel.';
        }
        respond(200, [
            'mensaje' => $message,
            'notificacion_enviada' => $notified,
        ]);
    }

    respond(404, ['error' => 'Operación no encontrada.']);
} catch (InvalidArgumentException $exception) {
    respond(422, ['error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('Error al procesar solicitud docente: ' . $exception);
    respond(500, ['error' => 'No se pudo procesar la solicitud docente. Inténtalo más tarde.']);
}
