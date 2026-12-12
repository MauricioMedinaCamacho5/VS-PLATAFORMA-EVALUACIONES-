<?php
declare(strict_types=1);

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1E3A8A">
    <title>Restablecer contraseña · Evaluaciones</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="assets/css/estilos.css" rel="stylesheet">
    <script src="assets/js/auth-ui.js" defer></script>
    <script src="assets/js/recuperacion.js" defer></script>
<link rel="stylesheet" href="/assets/css/navidad.css?v=12"><script src="/assets/js/navidad.js?v=12" defer></script><link rel="icon" type="image/svg+xml" href="/assets/img/navidad-copo.svg?v=11.2"><link rel="stylesheet" href="/assets/css/responsive-publico-v13.css?v=13.4">
</head>
<body>
<main class="auth">
    <section class="auth-hero" aria-labelledby="welcome-title">
        <a class="auth-brand" href="index.php" aria-label="Evaluaciones, inicio">
            <img class="brand-logo" src="assets/img/logo-claro.svg" alt="" width="44" height="44">
            <span>Evaluaciones</span>
        </a>
        <div>
            <h1 id="welcome-title">Crea una contraseña nueva.</h1>
            <p class="lead">Elige una contraseña segura para volver a tu cuenta.</p>
        </div>
        <p class="auth-hero-footer mb-0">Plataforma de evaluaciones</p>
    </section>
    <section class="auth-side">
        <div class="auth-card" aria-labelledby="reset-title">
            <p id="status" class="status" role="status" aria-live="polite">Verificando el enlace...</p>
            <form id="reset-password-form" hidden>
                <h2 id="reset-title">Restablecer contraseña</h2>
                <label class="form-label" for="new-password">Nueva contraseña</label>
                <div class="password-field">
                    <input class="form-control" id="new-password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="password-help">
                    <button class="toggle-password" type="button" aria-controls="new-password" aria-pressed="false" aria-label="Mostrar contraseña">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <p class="helper" id="password-help">Mínimo 8 caracteres y máximo 72 bytes.</p>
                <label class="form-label" for="confirm-password">Confirma la nueva contraseña</label>
                <div class="password-field">
                    <input class="form-control" id="confirm-password" name="confirmacion" type="password" required minlength="8" autocomplete="new-password">
                    <button class="toggle-password" type="button" aria-controls="confirm-password" aria-pressed="false" aria-label="Mostrar contraseña">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <button class="btn btn-primary btn-submit" id="reset-password-submit" type="submit" disabled>
                    <i class="bi bi-key me-2" aria-hidden="true"></i>Guardar contraseña nueva
                </button>
            </form>
            <p id="login-link" class="form-footer" hidden><a class="text-button" href="login.html">Ir a iniciar sesión</a></p>
        </div>
        <a class="auth-home" href="index.php"><i class="bi bi-house-door-fill" aria-hidden="true"></i><span>INICIO</span></a>
    </section>
</main>
</body>
</html>
