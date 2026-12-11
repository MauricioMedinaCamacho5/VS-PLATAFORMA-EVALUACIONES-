<?php
declare(strict_types=1);
// Solo se activa por sesión del servidor; jamás por GET, cookie de rol o formulario público.
function modoPruebasActivo(): bool {
    return isset($_SESSION['v9_pruebas']);
}
function configuracionPruebasValida(): bool {
    global $config;
    $p = $config['db_pruebas'] ?? null;
    $r = $config['db'] ?? null;
    return ($config['modo_pruebas_habilitado'] ?? false) === true
        && ($config['environment'] ?? '') === 'production'
        && requestUsesHttps($_SERVER)
        && is_int($config['modo_pruebas_admin_id'] ?? null)
        && $config['modo_pruebas_admin_id'] > 0
        && is_array($p) && is_array($r)
        && ($r['name'] ?? '') === 'if0_43600022_evaluaedu'
        && ($p['name'] ?? '') === 'if0_43600022_evaluaedu_pruebas'
        && ($p['host'] ?? '') === ($r['host'] ?? null)
        && isset($p['port'], $p['user'], $p['password']);
}
function puedeAbrirPruebas(array $u): bool {
    global $config;
    return !modoPruebasActivo() && configuracionPruebasValida()
        && ($u['rol'] ?? '') === 'administrador'
        && (int)($u['id'] ?? 0) === $config['modo_pruebas_admin_id'];
}
function conexionPruebasDirecta(array $s): PDO {
    $p = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $s['host'], $s['port'], $s['name']), $s['user'], $s['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    if ($p->query('SELECT DATABASE()')->fetchColumn() !== $s['name']) throw new RuntimeException('Base incorrecta');
    return $p;
}
function administradorPruebasVigente(int $id): bool {
    global $config;
    if (!configuracionPruebasValida() || $id !== $config['modo_pruebas_admin_id']) return false;
    $p = conexionPruebasDirecta($config['db']);
    $q = $p->prepare("SELECT 1 FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.id=? AND u.activo=1 AND r.nombre='administrador'");
    $q->execute([$id]);
    return (bool)$q->fetchColumn();
}
function cerrarPruebas(): never {
    destroySession();
    header('Location: /admin/index.html', true, 303); exit;
}
function validarEntornoPruebas(): void {
    if (!modoPruebasActivo()) return;
    header('Cache-Control: no-store, private');
    $s = $_SESSION['v9_pruebas'];
    try {
        if (!is_array($s) || !is_int($s['admin'] ?? null) || !is_int($s['vence'] ?? null)
            || time() >= $s['vence'] || !in_array($s['rol'] ?? '', ['docente','estudiante'], true)
            || (int)($_SESSION['usuario_id'] ?? 0) !== ($s['usuario'] ?? null)
            || !administradorPruebasVigente($s['admin'])) cerrarPruebas();
        $u = currentUser();
        if (!$u || $u['rol'] !== $s['rol'] || $u['correo'] !== 'evaluaedu.pruebas.' . $s['rol'] . '@example.test') cerrarPruebas();
    } catch (Throwable $e) { error_log('V9: validación de sesión de pruebas fallida'); cerrarPruebas(); }
    // Lista cerrada de scripts académicos; no correo, registro, archivos de perfil ni IA externa.
    $base = realpath(__DIR__ . '/../public');
    $script = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    $ruta = $base && $script && str_starts_with($script, $base . DIRECTORY_SEPARATOR)
        ? str_replace(DIRECTORY_SEPARATOR, '/', substr($script, strlen($base)+1)) : '';
    $permitidos = ['admin/pruebas.php','logout.php','index.php','unirse.php',
        'docente/banco.php','docente/clase.php','docente/clase_form.php','docente/clases.php','docente/dashboard.php',
        'docente/evaluacion_form.php','docente/evaluaciones.php','docente/preguntas.php','docente/resultados.php','docente/resultados_estudiante.php',
        'estudiante/clase.php','estudiante/clases.php','estudiante/dashboard.php','estudiante/evaluaciones.php','estudiante/examen.php','estudiante/examen_api.php','estudiante/presentar.php','estudiante/resultado.php','estudiante/resultados.php','estudiante/unirse.php'];
    if ($ruta === 'api/index.php' && in_array($_GET['action'] ?? '', ['session','clases','unirse','unir','clase','verificar_codigo','logout'], true)) return;
    if (!in_array($ruta, $permitidos, true)) {
        http_response_code(403);
        exit('Función no disponible en pruebas. <a href="/admin/pruebas.php">Cambiar perfil o salir</a>');
    }
}
function obtenerCuentaPruebas(string $rol): int {
    global $config;
    if (!configuracionPruebasValida() || !in_array($rol,['docente','estudiante'],true)) throw new RuntimeException('Configuración inválida');
    $p = conexionPruebasDirecta($config['db_pruebas']);
    $correo = 'evaluaedu.pruebas.' . $rol . '@example.test';
    $marca = 'EvaluaEdu V9 - cuenta exclusiva de pruebas';
    $p->beginTransaction();
    try {
        $q=$p->prepare('SELECT u.id,u.activo,u.aviso_privacidad,r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.correo=? FOR UPDATE');
        $q->execute([$correo]); $u=$q->fetch(); $q->closeCursor();
        if ($u) {
            if ($u['rol'] !== $rol || (int)$u['activo'] !== 1 || $u['aviso_privacidad'] !== $marca) throw new RuntimeException('Cuenta incompatible');
            $id=(int)$u['id'];
        } else {
            $q=$p->prepare('SELECT id FROM roles WHERE nombre=?'); $q->execute([$rol]); $rid=$q->fetchColumn();
            if (!$rid) throw new RuntimeException('Rol faltante');
            $q=$p->prepare('INSERT INTO usuarios (rol_id,nombre,correo,password_hash,activo,aviso_privacidad) VALUES (?,?,?,?,1,?)');
            $q->execute([$rid,ucfirst($rol).' de prueba',$correo,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),$marca]);
            $id=(int)$p->lastInsertId();
        }
        $p->commit(); return $id;
    } catch (Throwable $e) { if ($p->inTransaction()) $p->rollBack(); throw $e; }
}
