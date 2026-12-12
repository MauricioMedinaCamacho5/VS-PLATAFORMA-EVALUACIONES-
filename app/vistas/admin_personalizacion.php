<?php
$marcado = static fn(string $campo): string =>
    (int)($preferencias[$campo] ?? 0) === 1 ? 'checked' : '';
?>

<div class="container-fluid px-0">

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= escapar($error) ?>
        </div>
    <?php elseif (isset($_GET['guardado'])): ?>
        <div class="alert alert-success">
            Configuración guardada correctamente.
        </div>
    <?php endif; ?>

    <form method="POST" action="personalizacion.php" id="form-personalizacion">

        <input type="hidden" name="csrf"
               value="<?= escapar(csrfToken()) ?>">

        <div class="row g-4">

            <div class="col-lg-7">

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-2">
                            <i class="bi bi-snow text-primary"></i>
                            Modo Navidad
                        </h5>

                        <p class="text-secondary">
                            Personaliza la apariencia navideña de la plataforma.
                        </p>

                        <hr>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="navidad_activa"
                                   id="navidad_activa"
                                   <?= $marcado('navidad_activa') ?>>
                            <label class="form-check-label fw-semibold"
                                   for="navidad_activa">
                                Activar modo Navidad
                            </label>
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="nieve_activa"
                                   id="nieve_activa"
                                   <?= $marcado('nieve_activa') ?>>
                            <label class="form-check-label" for="nieve_activa">
                                Nieve animada
                            </label>
                        </div>

                        <div class="mb-4">
                            <label for="cantidad_nieve"
                                   class="form-label fw-semibold">
                                Cantidad de nieve
                                <output id="cantidad-valor" class="text-primary">
                                    <?= (int)$preferencias['cantidad_nieve'] ?>%
                                </output>
                            </label>

                            <input type="range"
                                   class="form-range"
                                   name="cantidad_nieve"
                                   id="cantidad_nieve"
                                   min="10"
                                   max="100"
                                   step="5"
                                   value="<?= (int)$preferencias['cantidad_nieve'] ?>">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold"
                                   for="velocidad_nieve">
                                Velocidad de caída
                            </label>

                            <select class="form-select"
                                    name="velocidad_nieve"
                                    id="velocidad_nieve">

                                <?php foreach ([
                                    'suave' => 'Suave',
                                    'normal' => 'Normal',
                                    'rapida' => 'Rápida'
                                ] as $valor => $texto): ?>

                                    <option value="<?= escapar($valor) ?>"
                                        <?= $preferencias['velocidad_nieve'] === $valor ? 'selected' : '' ?>>
                                        <?= escapar($texto) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                        <hr>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="copo_logo"
                                   id="copo_logo"
                                   <?= $marcado('copo_logo') ?>>
                            <label class="form-check-label" for="copo_logo">
                                Copo de nieve en el logo
                            </label>
                        </div>

                        <div class="form-check form-switch">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="copo_favicon"
                                   id="copo_favicon"
                                   <?= $marcado('copo_favicon') ?>>
                            <label class="form-check-label" for="copo_favicon">
                                Icono navideño del navegador
                            </label>
                        </div>

                    </div>
                </div>

            </div>

            <div class="col-lg-5">

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-eye"></i>
                            Vista previa
                        </h5>

                        <div id="personalizacion-preview"
                             class="position-relative overflow-hidden rounded-4 text-white text-center d-flex align-items-center justify-content-center"
                             style="height:280px;background:linear-gradient(135deg,#24205b,#164e63);">

                            <div class="position-relative" style="z-index:2">

                                <img src="/assets/img/logo-claro.svg"
                                     width="64"
                                     height="64"
                                     alt="EvaluaEdu">

                                <img id="preview-copo"
                                     src="/assets/img/navidad-copo.svg"
                                     width="30"
                                     height="30"
                                     alt=""
                                     style="position:absolute;top:-8px;left:55%;">

                                <h3 class="fw-bold mt-3">EvaluaEdu</h3>

                                <p class="small text-white-50">
                                    Plataforma de evaluaciones
                                </p>

                            </div>

                            <canvas id="preview-nieve"
                                    style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none;z-index:3">
                            </canvas>

                        </div>

                        <p class="small text-secondary mt-3 mb-0">
                            Visualiza los cambios antes de guardarlos.
                        </p>

                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-calendar-event"></i>
                            Programación
                        </h5>

                        <label for="fecha_fin" class="form-label">
                            Fecha de desactivación automática
                        </label>

                        <input type="date"
                               class="form-control"
                               name="fecha_fin"
                               id="fecha_fin"
                               value="<?= escapar((string)($preferencias['fecha_fin'] ?? '')) ?>">

                        <p class="small text-secondary mt-2 mb-0">
                            Deja la fecha vacía para mantener la decoración
                            hasta que decidas desactivarla.
                        </p>

                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="bi bi-check-circle"></i>
                    Guardar configuración
                </button>

                <button type="button"
                        id="restaurar-diseno"
                        class="btn btn-outline-secondary w-100">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Restaurar diseño original
                </button>

            </div>

        </div>

    </form>

</div>

<script src="/assets/js/personalizacion.js?v=12" defer></script>