<?php
declare(strict_types=1);

const TAMANO_MAXIMO_EVIDENCIA_DOCENTE = 2097152;
const VERSION_CONSENTIMIENTO_DOCENTE = 'docente-verificacion-v1';

function cargasDocumentosDocentesHabilitadas(): bool
{
    global $config;
    $environment = $config['environment'] ?? 'development';
    $produccion = is_string($environment) && strtolower(trim($environment)) === 'production';
    if ($produccion) {
        return ($config['teacher_document_storage_enabled'] ?? false) === true
            && class_exists('finfo');
    }
    return ($config['teacher_document_storage_enabled'] ?? true) === true && class_exists('finfo');
}

function consentimientoDocenteTexto(): string
{
    return 'Autorizo el tratamiento de mis datos personales y, si adjunto un documento, de su contenido '
        . 'estrictamente para verificar mi vinculacion docente. El acceso queda limitado al personal '
        . 'administrador autorizado; no se enviara el documento a servicios externos ni a inteligencia '
        . 'artificial y se eliminara al concluir la revision. He ocultado numeros de identificacion, '
        . 'codigos de acceso, informacion salarial y cualquier dato no necesario.';
}

function esSolicitudDocentePendienteDeRevision(?string $estado): bool
{
    return in_array($estado, ['correo_pendiente', 'pendiente', 'correcciones_solicitadas', 'rechazada'], true);
}

function cargarSolicitudDocente(PDO $conexion, int $usuarioId, bool $bloquear = false): array|false
{
    $sql = 'SELECT * FROM solicitudes_docentes WHERE usuario_id = ?' . ($bloquear ? ' FOR UPDATE' : '');
    $consulta = $conexion->prepare($sql);
    $consulta->execute([$usuarioId]);
    return $consulta->fetch();
}

function registrarHistorialSolicitudDocente(
    PDO $conexion,
    int $solicitudId,
    ?int $actorId,
    string $accion,
    ?string $observacion = null,
    ?string $fuente = null
): void {
    $consulta = $conexion->prepare(
        'INSERT INTO solicitudes_docentes_historial
            (solicitud_id, actor_usuario_id, accion, observacion, fuente_verificacion)
         VALUES (?, ?, ?, ?, ?)'
    );
    $consulta->execute([$solicitudId, $actorId, $accion, $observacion, $fuente]);
}

function directorioPrivadoDocumentosDocentes(bool $crear = false, bool $paraEliminar = false): ?string
{
    global $config, $configPath;
    $environment = $config['environment'] ?? 'development';
    $produccion = is_string($environment) && strtolower(trim($environment)) === 'production';
    if ($produccion
        && ($config['teacher_document_storage_enabled'] ?? false) !== true
        && !$paraEliminar) {
        return null;
    }

    $configured = $config['teacher_documents_dir'] ?? null;
    $directory = is_string($configured) && trim($configured) !== ''
        ? trim($configured)
        : dirname($configPath) . DIRECTORY_SEPARATOR . 'documentos-docentes';
    if (!is_dir($directory) && $crear && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        return null;
    }
    $resolved = realpath($directory);
    if ($resolved === false || !is_dir($resolved) || !is_writable($resolved)) {
        return null;
    }

    $documentRoot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($produccion && $documentRoot !== false) {
        $root = rtrim(strtolower($documentRoot), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $path = rtrim(strtolower($resolved), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($path === $root || str_starts_with($path, $root)) {
            $protectionTested = ($config['teacher_document_protection_tested'] ?? false) === true;
            $protected = false;
            $candidate = $resolved;
            while (str_starts_with(strtolower($candidate), $root)) {
                $rules = $candidate . DIRECTORY_SEPARATOR . '.htaccess';
                if (is_file($rules)) {
                    $contents = file_get_contents($rules);
                    if (is_string($contents)
                            && preg_match('/(?:Require\s+all\s+denied|Deny\s+from\s+all|RewriteRule\s+\^\s+-\s+\[F(?:,|\])/i', $contents)) {
                        $protected = true;
                        break;
                    }
                }
                $parent = dirname($candidate);
                if ($parent === $candidate) {
                    break;
                }
                $candidate = $parent;
            }
            if (!$protectionTested || !$protected) {
                return null;
            }
        }
    }
    return $resolved;
}

function validarYGuardarDocumentoDocente(array $archivo): ?array
{
    if ($archivo === [] || !isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (!cargasDocumentosDocentesHabilitadas()) {
        throw new RuntimeException('La carga de documentos está deshabilitada en este alojamiento. Selecciona la verificación institucional directa.');
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_string($archivo['tmp_name'] ?? null)) {
        throw new InvalidArgumentException('No se pudo recibir el documento. Intenta adjuntarlo nuevamente.');
    }
    if (!is_uploaded_file($archivo['tmp_name'])) {
        throw new InvalidArgumentException('El archivo recibido no es una carga válida.');
    }
    $size = filter_var($archivo['size'] ?? null, FILTER_VALIDATE_INT);
    if ($size === false || $size < 1 || $size > TAMANO_MAXIMO_EVIDENCIA_DOCENTE) {
        throw new InvalidArgumentException('El documento debe pesar como máximo 2 MB.');
    }
    if (!class_exists('finfo')) {
        throw new RuntimeException('El servidor no permite validar el tipo real del documento.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($archivo['tmp_name']);
    $tipos = [
        'application/pdf' => ['extension' => 'pdf', 'tipo' => 'pdf'],
        'image/jpeg' => ['extension' => 'jpg', 'tipo' => IMAGETYPE_JPEG],
        'image/png' => ['extension' => 'png', 'tipo' => IMAGETYPE_PNG],
    ];
    if (!is_string($mime) || !isset($tipos[$mime])) {
        throw new InvalidArgumentException('Adjunta un documento PDF, JPG o PNG válido.');
    }
    if ($mime === 'application/pdf') {
        $handle = fopen($archivo['tmp_name'], 'rb');
        $firma = $handle === false ? false : fread($handle, 5);
        if (is_resource($handle)) {
            fclose($handle);
        }
        if ($firma !== '%PDF-') {
            throw new InvalidArgumentException('El archivo no contiene un PDF válido.');
        }
    } else {
        $imagen = getimagesize($archivo['tmp_name']);
        if (!is_array($imagen) || ($imagen[2] ?? null) !== $tipos[$mime]['tipo']) {
            throw new InvalidArgumentException('El archivo de imagen no es válido.');
        }
    }

    $directory = directorioPrivadoDocumentosDocentes(true);
    if ($directory === null) {
        throw new RuntimeException('La carga de documentos no está habilitada en este alojamiento. Selecciona la verificación institucional directa.');
    }
    $filename = bin2hex(random_bytes(24)) . '.' . $tipos[$mime]['extension'];
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($archivo['tmp_name'], $destination)) {
        throw new RuntimeException('No se pudo almacenar el documento de forma privada.');
    }
    if (DIRECTORY_SEPARATOR !== '\\' && !chmod($destination, 0600)) {
        unlink($destination);
        throw new RuntimeException('No se pudieron limitar los permisos del documento privado.');
    }
    $sha256 = hash_file('sha256', $destination);
    if (!is_string($sha256)) {
        unlink($destination);
        throw new RuntimeException('No se pudo verificar el documento privado.');
    }

    return [
        'ruta' => $filename,
        'mime' => $mime,
        'sha256' => $sha256,
        'bytes' => (int)$size,
    ];
}

function eliminarDocumentoPrivadoDocente(?string $filename): bool
{
    if ($filename === null || $filename === '') {
        return true;
    }
    if (!is_string($filename) || !preg_match('/\A[a-f0-9]{48}\.(?:pdf|jpg|png)\z/', $filename)) {
        return false;
    }
    $directory = directorioPrivadoDocumentosDocentes(false, true);
    if ($directory === null) {
        return false;
    }
    $path = $directory . DIRECTORY_SEPARATOR . $filename;
    if (is_link($path)) {
        return false;
    }
    if (!file_exists($path)) {
        return true;
    }
    if (!is_file($path)) {
        return false;
    }
    return unlink($path);
}

function normalizarDatoDocente(mixed $value, int $maxLength, string $field): string
{
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new InvalidArgumentException('Revisa los datos de la solicitud docente.');
    }
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    if ($value === '' || mb_strlen($value, 'UTF-8') > $maxLength) {
        throw new InvalidArgumentException('El campo ' . $field . ' es obligatorio y admite hasta ' . $maxLength . ' caracteres.');
    }
    return $value;
}

function validarDatosSolicitudDocente(array $input): array
{
    $values = [];
    $errors = [];
    foreach ([
        'institucion' => ['institucion', 200, 'la institución'],
        'pais' => ['pais', 100, 'el país'],
        'region' => ['region', 120, 'el departamento, estado o provincia'],
        'ciudad' => ['ciudad', 120, 'la ciudad'],
        'area_ensenanza' => ['area_ensenanza', 160, 'el área de enseñanza'],
    ] as $key => [$field, $limit, $label]) {
        try {
            $values[$key] = normalizarDatoDocente($input[$field] ?? null, $limit, $label);
        } catch (InvalidArgumentException $exception) {
            $errors[$field] = $exception->getMessage();
        }
    }

    $mode = $input['modo_verificacion'] ?? null;
    if (!is_string($mode) || !in_array($mode, ['documento', 'institucion'], true)) {
        $errors['modo_verificacion'] = 'Selecciona un método de verificación.';
    } else {
        $values['modo_verificacion'] = $mode;
    }

    $institutionSource = $input['institucion_origen'] ?? null;
    $osmId = $input['institucion_osm_id'] ?? '';
    $manualConfirmed = in_array($input['confirmar_institucion_manual'] ?? null, ['1', 'true', 'on'], true);
    if ($institutionSource === 'photon' && is_string($osmId) && preg_match('/\A[0-9A-Za-z:_-]{1,80}\z/', $osmId)) {
        $values['institucion_origen'] = 'photon';
        $values['institucion_osm_id'] = $osmId;
    } elseif ($manualConfirmed) {
        $values['institucion_origen'] = 'manual';
        $values['institucion_osm_id'] = null;
    } else {
        $errors['confirmar_institucion_manual'] = 'Confirma que escribiste el nombre de la institución manualmente.';
    }

    $types = [
        'carne_institucional',
        'certificado_laboral_docente',
        'constancia_vinculacion',
        'carta_autorizacion',
    ];
    if (($values['modo_verificacion'] ?? null) === 'documento') {
        $type = $input['tipo_acreditacion'] ?? null;
        if (!is_string($type) || !in_array($type, $types, true)) {
            $errors['tipo_acreditacion'] = 'Selecciona el tipo de acreditación.';
        } else {
            $values['tipo_acreditacion'] = $type;
        }
    } else {
        $values['tipo_acreditacion'] = null;
    }

    $accepted = in_array($input['acepta_datos_docente'] ?? null, ['1', 'true', 'on'], true);
    if (!$accepted) {
        $errors['acepta_datos_docente'] = 'Debes autorizar el tratamiento de datos para verificar la solicitud.';
    }

    return ['values' => $values, 'errors' => $errors];
}

function generarTokenSolicitudDocente(): string
{
    return bin2hex(random_bytes(32));
}

function urlTokenValido(string $token): bool
{
    return preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
}

function resolverDocumentoPendienteEliminacion(PDO $conexion, int $solicitudId, ?int $actorId = null): bool
{
    $ownsTransaction = !$conexion->inTransaction();
    if ($ownsTransaction) {
        $conexion->beginTransaction();
    }
    try {
        $consulta = $conexion->prepare(
            'SELECT documento_eliminar_pendiente FROM solicitudes_docentes WHERE id = ? FOR UPDATE'
        );
        $consulta->execute([$solicitudId]);
        $filename = $consulta->fetchColumn();
        if ($filename === false || $filename === null) {
            if ($ownsTransaction) {
                $conexion->commit();
            }
            return true;
        }
        if (!is_string($filename) || !eliminarDocumentoPrivadoDocente($filename)) {
            if ($ownsTransaction) {
                $conexion->rollBack();
            }
            return false;
        }
        $actualizar = $conexion->prepare(
            'UPDATE solicitudes_docentes SET documento_eliminar_pendiente = NULL WHERE id = ?'
        );
        $actualizar->execute([$solicitudId]);
        registrarHistorialSolicitudDocente(
            $conexion,
            $solicitudId,
            $actorId,
            'documento_eliminado'
        );
        if ($ownsTransaction) {
            $conexion->commit();
        }
        return true;
    } catch (Throwable $exception) {
        if ($ownsTransaction && $conexion->inTransaction()) {
            $conexion->rollBack();
        }
        throw $exception;
    }
}
