<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/bootstrap.php';
header('Cache-Control: no-store, private');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
$usuarioActual=currentUser();
if (!$usuarioActual || (!modoPruebasActivo() && !puedeAbrirPruebas($usuarioActual))) { http_response_code(404); exit('No disponible.'); }
$error=''; $role=($_GET['perfil'] ?? '') === 'administrador' ? 'administrador' : 'docente';
$volverAdmin=modoPruebasActivo()?'/admin/pruebas.php?perfil=administrador':'/admin/dashboard.php';
function pruebaEsc(string $s): string { return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $t=$_POST['csrf'] ?? null;
    if (!is_string($t) || !hash_equals(csrfToken(),$t)) { http_response_code(403); exit('Recarga el formulario.'); }
    $role=$_POST['rol'] ?? '';
    if ($role === 'administrador') {
        if (modoPruebasActivo()) cerrarPruebas();
        header('Location: /admin/dashboard.php',true,303); exit;
    }
    if (!in_array($role,['docente','estudiante'],true)) { http_response_code(400); exit('Perfil inválido.'); }
    try {
        $admin=modoPruebasActivo()?$_SESSION['v9_pruebas']['admin']:(int)$usuarioActual['id'];
        if (!administradorPruebasVigente($admin)) throw new RuntimeException('Acceso no autorizado');
        $id=obtenerCuentaPruebas($role);
        $vence=modoPruebasActivo()?$_SESSION['v9_pruebas']['vence']:time()+1800;
        if (!session_regenerate_id(true)) throw new RuntimeException('Sesión no renovada');
        $_SESSION=['usuario_id'=>$id,'v9_pruebas'=>['admin'=>$admin,'usuario'=>$id,'rol'=>$role,'vence'=>$vence]];
        csrfToken();
        header('Location: /'.dashboardPath($role),true,303); exit;
    } catch (Throwable $e) { error_log('V9: no se pudo cambiar el perfil de pruebas'); $error='No se pudo iniciar la prueba. Comprueba la configuración y las tablas.'; }
} elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit; }
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1E3A8A">
    <title>Modo de pruebas | EvaluaEdu</title>


    <link rel="apple-touch-icon" href="/assets/img/logo-180.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/estilos.css?v=evaluaedu-diseno-20261205-v3" rel="stylesheet">




    <style>
        .test-note { font-size: .85rem; line-height: 1.55; margin-top: 1.25rem; }
    </style>
    <script src="/assets/js/custom-select.js?v=evaluaedu-select-menu-20261204" defer></script>
<link rel="stylesheet" href="/assets/css/navidad.css?v=12"><script src="/assets/js/navidad.js?v=12" defer></script><link rel="icon" type="image/svg+xml" href="/assets/img/navidad-copo.svg?v=11.2"><link rel="stylesheet" href="/assets/css/responsive-publico-v13.css?v=13.4">
</head>
<body class="auth-page">
<main class="auth">
    <section class="auth-hero" aria-labelledby="welcome-title">
        <a class="auth-brand" href="<?= pruebaEsc($volverAdmin) ?>" aria-label="EvaluaEdu, volver a administración">
            <img class="brand-logo" src="/assets/img/logo-claro.svg" alt="" width="44" height="44">
            <span>Evaluaciones</span>
        </a>
        <div>
            <h1 id="welcome-title">Prueba cada flujo de EvaluaEdu.</h1>
            <p class="lead">Este espacio de pruebas te permite revisar la experiencia docente y estudiantil de EvaluaEdu en una base de datos independiente.</p>
            <ul class="auth-features">
                <li><i class="bi bi-easel" aria-hidden="true"></i>Ingresa rápido al panel del docente</li>
                <li><i class="bi bi-clipboard-check" aria-hidden="true"></i>Explora el recorrido del estudiante</li>
                <li><i class="bi bi-shield-lock" aria-hidden="true"></i>Acceso exclusivo del administrador autorizado</li>
            </ul>
        </div>
        <p class="auth-hero-footer mb-0">EvaluaEdu · Entorno de pruebas en línea</p>
    </section>
    <section class="auth-side">
        <div class="auth-card" aria-labelledby="login-title">
            <span class="auth-eyebrow"><i class="bi bi-tools me-1" aria-hidden="true"></i> Modo de pruebas</span>
            <h2 id="login-title"><?= $role === 'administrador' ? 'Volver a administración' : 'Bienvenido de nuevo' ?></h2>
            <p class="auth-muted">Selecciona un perfil para continuar. Para volver a administración, inicia sesión nuevamente.</p>
            <?php if ($error !== ''): ?>
                <p class="alert alert-danger" role="alert"><?= pruebaEsc($error) ?></p>
            <?php endif; ?>
            <form method="post" action="/admin/pruebas.php">
                <input type="hidden" name="csrf" value="<?= pruebaEsc(csrfToken()) ?>">
                <label class="form-label" for="rol">Perfil de destino</label>
                <select class="form-select" id="rol" name="rol" required>
                    <?php foreach (['docente', 'estudiante', 'administrador'] as $opcion): ?>
                        <option value="<?= pruebaEsc($opcion) ?>" <?= ($role ?? 'docente') === $opcion ? 'selected' : '' ?>><?= pruebaEsc(ucfirst($opcion)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary btn-submit" type="submit"><i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Ingresar al panel</button>
            </form>
            <p class="test-note text-secondary"><i class="bi bi-shield-check me-1" aria-hidden="true"></i> Las cuentas de prueba son independientes. Tu cuenta administrativa conserva su rol. Los cambios se guardan en la base de pruebas.</p>
        </div>
        <?php if ($role === 'administrador' && ($usuarioActual['rol'] ?? '') !== 'administrador'): ?>
            <a class="auth-home" href="/admin/pruebas.php"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Cambiar perfil de prueba</span></a>
        <?php else: ?>
            <a class="auth-home" href="<?= pruebaEsc($volverAdmin) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Volver a administración</span></a>
        <?php endif; ?>
        <p class="auth-side-footer">EvaluaEdu · Pruebas en línea</p>
    </section>
</main>

</body>
</html>
