<?php
// Administrador: clases, instituciones y docentes.
// Variables: $estadisticas, $clases, $instituciones, $docentes, $filtroId.
?>
<div class="row g-3 g-lg-4 mb-4">
    <?php foreach ($estadisticas as [$etiqueta, $valor, $icono, $color]): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-ui card-hover stat-card <?= escapar($color) ?>">
                <span class="stat-icon" aria-hidden="true"><i class="bi <?= escapar($icono) ?>"></i></span>
                <div><span class="stat-value"><?= (int)$valor ?></span><span class="stat-label"><?= escapar($etiqueta) ?></span></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>


<?php if ($editarClase && $claseDetalle): ?>
<section class="card-ui mb-4">
    <h2 class="card-title-ui mb-4">
        <i class="bi bi-pencil-square"></i>Editar clase
    </h2>

    <form method="post" action="clases.php">
        <input type="hidden" name="csrf" value="<?= escapar(csrfToken()) ?>">
        <input type="hidden" name="accion" value="editar_clase">
        <input type="hidden" name="id" value="<?= (int)$claseDetalle['id'] ?>">

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="editar-nombre">Nombre</label>
                <input id="editar-nombre" class="form-control" name="nombre"
                       required maxlength="150"
                       value="<?= escapar($claseDetalle['nombre']) ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label" for="editar-institucion">Institución</label>
                <select id="editar-institucion" class="form-select" name="institucion_id">
                    <option value="">Sin institución</option>
                    <?php foreach ($instituciones as $i): ?>
                        <option value="<?= (int)$i['id'] ?>"
                            <?= (int)$claseDetalle['institucion_id'] === (int)$i['id'] ? 'selected' : '' ?>>
                            <?= escapar($i['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="editar-docente">Docente responsable</label>

                <select id="editar-docente" class="form-select" name="docente_id" required>
                    <option value="<?= (int)$claseDetalle['docente_id'] ?>">
                        <?= escapar($claseDetalle['docente']) ?> (actual)
                    </option>

                    <?php foreach ($docentes as $d): ?>
                        <?php if ((int)$d['activo'] === 1 && (int)$d['id'] !== (int)$claseDetalle['docente_id']): ?>
                            <option value="<?= (int)$d['id'] ?>"><?= escapar($d['nombre']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="editar-color">Color</label>
                <select id="editar-color" class="form-select" name="color">
                    <?php foreach (COLORES_CLASE as $hex => $colorNombre): ?>
                        <option value="<?= escapar($hex) ?>"
                            <?= $claseDetalle['color'] === $hex ? 'selected' : '' ?>>
                            <?= escapar($colorNombre) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12">
                <label class="form-label" for="editar-descripcion">Descripción</label>
                <textarea id="editar-descripcion" class="form-control" name="descripcion"
                          rows="3" maxlength="2000"><?= escapar($claseDetalle['descripcion'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-check2 me-1"></i>Guardar cambios
            </button>
            <a href="clases.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</section>
<?php endif; ?>

<?php if ($verClase && $claseDetalle && !$editarClase): ?>
<section class="card-ui mb-4">
    <div class="section-header">
        <h2 class="card-title-ui">
            <i class="bi bi-people"></i>
            <?= escapar($claseDetalle['nombre']) ?>
        </h2>
        <a href="clases.php" class="btn btn-outline-primary btn-sm">Volver</a>
    </div>

    <p class="text-secondary">
        Docente: <?= escapar($claseDetalle['docente']) ?>
    </p>

    <h3 class="fs-6">Estudiantes inscritos (<?= count($estudiantesClase) ?>)</h3>

    <?php if (!$estudiantesClase): ?>
        <p class="text-secondary mb-0">No hay estudiantes inscritos.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-ui">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($estudiantesClase as $e): ?>
                    <tr>
                        <td><?= escapar($e['nombre']) ?></td>
                        <td><?= escapar($e['correo']) ?></td>
                        <td><?= (int)$e['activo'] === 1 ? 'Activo' : 'Desactivado' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($institucionDetalle): ?>
<section class="card-ui mb-4">
    <h2 class="card-title-ui mb-3">
        <i class="bi bi-building"></i>Editar institución
    </h2>

    <form method="post" action="clases.php">
        <input type="hidden" name="csrf" value="<?= escapar(csrfToken()) ?>">
        <input type="hidden" name="accion" value="editar_institucion">
        <input type="hidden" name="id" value="<?= (int)$institucionDetalle['id'] ?>">

        <label class="form-label" for="nombre-institucion">Nombre de la institución</label>
        <input id="nombre-institucion" class="form-control" name="nombre" required
               maxlength="150" value="<?= escapar($institucionDetalle['nombre']) ?>">

        <div class="d-flex flex-wrap gap-2 mt-3">
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
            <a href="clases.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="card-ui table-card mb-4" aria-labelledby="clases-titulo">
    <div class="section-header">
        <h2 class="card-title-ui" id="clases-titulo"><i class="bi bi-easel" aria-hidden="true"></i>Clases</h2>
        <form class="d-flex align-items-center gap-2" method="get" action="clases.php">
            <label class="small text-secondary text-nowrap" for="filtro-institucion">Institución</label>
            <select class="form-select form-select-sm" id="filtro-institucion" name="institucion" onchange="this.form.submit()">
                <option value="">Todas</option>
                <?php foreach ($instituciones as $institucion): ?>
                    <option value="<?= (int)$institucion['id'] ?>"<?= $filtroId === (int)$institucion['id'] ? ' selected' : '' ?>><?= escapar($institucion['nombre']) ?></option>
                <?php endforeach; ?>
                <option value="ninguna"<?= $filtroId === 'ninguna' ? ' selected' : '' ?>>Sin institución</option>
            </select>
            <noscript><button class="btn btn-sm btn-outline-primary" type="submit">Filtrar</button></noscript>
        </form>
    </div>
    <?php if (!$clases): ?>
        <p class="text-secondary px-4 pb-4 mb-0 mt-3">No hay clases<?= $filtroId !== null ? ' con este filtro' : ' todavía' ?>.</p>
    <?php else: ?>
        <div class="table-responsive mt-3">
            <table class="table table-ui table-hover align-middle">
                <thead>
                <tr>
                    <th scope="col">Clase</th>
                    <th scope="col">Institución</th>
                    <th scope="col">Docente</th>
                    <th scope="col">Estudiantes</th>
                    <th scope="col">Evaluaciones</th>
                    <th scope="col">Código</th><th scope="col">Acciones</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($clases as $clase): ?>
                    <tr>
                        <th scope="row" class="titulo-evaluacion" style="--clase-color: <?= escapar($clase['color']) ?>"><span class="punto-color" aria-hidden="true"></span><?= escapar($clase['nombre']) ?></th>
                        <td><?= escapar($clase['institucion'] ?? '—') ?></td>
                        <td><?= escapar($clase['docente']) ?></td>
                        <td><?= (int)$clase['estudiantes'] ?></td>
                        <td><?= (int)$clase['evaluaciones'] ?></td>
                        <td class="text-nowrap">
                            <?php if ($clase['codigo_union'] !== null && (int)$clase['codigo_activo'] === 1): ?>
                                <code class="codigo-tabla"><?= escapar($clase['codigo_union']) ?></code>
                            <?php else: ?>
                                <span class="text-secondary small">Desactivado</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2 justify-content-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary"
                                   href="clases.php?ver=<?= (int)$clase['id'] ?>">
                                    <i class="bi bi-eye me-1"></i>Ver
                                </a>

                                <a class="btn btn-sm btn-primary"
                                   href="clases.php?editar=<?= (int)$clase['id'] ?>">
                                    <i class="bi bi-pencil me-1"></i>Editar
                                </a>

                                <button class="btn btn-sm btn-outline-danger"
                                        type="button"
                                        onclick="abrirEliminarClase(this)"
                                        data-id="<?= (int)$clase['id'] ?>"
                                        data-nombre="<?= escapar($clase['nombre']) ?>"
                                        data-accion="eliminar_clase">
                                    <i class="bi bi-trash3"></i>
                                    Eliminar
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="row g-4">
    <div class="col-lg-6">
        <section class="card-ui table-card" aria-labelledby="inst-titulo">
            <div class="section-header"><h2 class="card-title-ui" id="inst-titulo"><i class="bi bi-building" aria-hidden="true"></i>Instituciones</h2></div>
            <?php if (!$instituciones): ?>
                <p class="text-secondary px-4 pb-4 mb-0 mt-3">Se crean al escribirlas en una clase.</p>
            <?php else: ?>
                <div class="table-responsive mt-3">
                    <table class="table table-ui align-middle">
                        <thead><tr><th scope="col">Nombre</th><th scope="col">Clases</th><th scope="col">Docentes</th><th scope="col">Acciones</th></tr></thead>
                        <tbody>
                        <?php foreach ($instituciones as $institucion): ?>
                            <tr>
                                <th scope="row"><a href="clases.php?institucion=<?= (int)$institucion['id'] ?>"><?= escapar($institucion['nombre']) ?></a></th>
                                <td><?= (int)$institucion['clases'] ?></td>
                                <td><?= (int)$institucion['docentes'] ?></td>
                                <td>
                                    <div class="d-flex gap-2 justify-content-end">
                                        <a class="btn btn-sm btn-outline-primary"
                                           title="Editar institución"
                                           aria-label="Editar institución"
                                           href="clases.php?editar_institucion=<?= (int)$institucion['id'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                title="Eliminar institución"
                                                aria-label="Eliminar institución"
                                                onclick="abrirEliminarClase(this)"
                                                data-id="<?= (int)$institucion['id'] ?>"
                                                data-nombre="<?= escapar($institucion['nombre']) ?>"
                                                data-accion="eliminar_institucion"
                                                <?= (int)$institucion['clases'] > 0 ? 'disabled' : '' ?>>
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="card-ui table-card" aria-labelledby="doc-titulo">
            <div class="section-header"><h2 class="card-title-ui" id="doc-titulo"><i class="bi bi-person-badge" aria-hidden="true"></i>Docentes</h2></div>
            <?php if (!$docentes): ?>
                <p class="text-secondary px-4 pb-4 mb-0 mt-3">No hay cuentas de docente.</p>
            <?php else: ?>
                <div class="table-responsive mt-3">
                    <table class="table table-ui align-middle">
                        <thead><tr><th scope="col">Docente</th><th scope="col">Clases</th><th scope="col">Evaluaciones</th></tr></thead>
                        <tbody>
                        <?php foreach ($docentes as $docente): ?>
                            <tr>
                                <th scope="row"><?= escapar($docente['nombre']) ?><span class="d-block small text-secondary fw-normal"><?= escapar($docente['correo']) ?><?= (int)$docente['activo'] === 1 ? '' : ' · desactivado' ?></span></th>
                                <td><?= (int)$docente['clases'] ?></td>
                                <td><?= (int)$docente['evaluaciones'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>


<dialog class="confirmacion" id="dialogo-eliminar-clase"
        aria-labelledby="titulo-eliminar-clase">

    <div class="confirmacion-icono text-danger">
        <i class="bi bi-trash3"></i>
    </div>

    <h2 id="titulo-eliminar-clase">Eliminar definitivamente</h2>

    <p class="mb-2" id="nombre-elemento-eliminar"></p>
    <p id="aviso-eliminar-clase"></p>

    <form method="post" action="clases.php" class="mt-3">

        <input type="hidden" name="csrf" value="<?= escapar(csrfToken()) ?>">
        <input type="hidden" name="accion" id="accion-eliminar-clase">
        <input type="hidden" name="id" id="id-eliminar-clase">

        <label for="confirmar-eliminar-clase" class="form-label">
            Escribe ELIMINAR para confirmar
        </label>

        <input class="form-control"
               name="confirmacion"
               id="confirmar-eliminar-clase"
               required pattern="ELIMINAR"
               autocomplete="off">

        <div class="confirmacion-acciones">
            <button type="button" class="btn btn-outline-primary"
                    onclick="document.getElementById('dialogo-eliminar-clase').close()">
                Cancelar
            </button>

            <button class="btn btn-danger" type="submit">
                Eliminar definitivamente
            </button>
        </div>
    </form>
</dialog>

<script>
function abrirEliminarClase(boton) {
    const dialogo = document.getElementById('dialogo-eliminar-clase');

    document.getElementById('id-eliminar-clase').value = boton.dataset.id;
    document.getElementById('accion-eliminar-clase').value = boton.dataset.accion;

    document.getElementById('nombre-elemento-eliminar').textContent =
        boton.dataset.nombre;

    document.getElementById('aviso-eliminar-clase').textContent =
        boton.dataset.accion === 'eliminar_clase'
        ? 'Se eliminará la clase y sus inscripciones. Las evaluaciones y calificaciones existentes se conservarán.'
        : 'La institución se eliminará permanentemente si no tiene clases asociadas.';

    document.getElementById('confirmar-eliminar-clase').value = '';

    dialogo.showModal();
    document.getElementById('confirmar-eliminar-clase').focus();
}
</script>
