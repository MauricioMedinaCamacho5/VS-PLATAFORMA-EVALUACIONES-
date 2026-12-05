<?php
// Resultados de un estudiante en una clase del docente.
require __DIR__ . DIRECTORY_SEPARATOR . 'parcial_mensaje.php';
?>
<section class="card-ui mb-4" aria-labelledby="estudiante-resultados-titulo">
    <div class="section-header">
        <div>
            <h2 class="card-title-ui mb-1" id="estudiante-resultados-titulo"><?= escapar($estudiante['nombre']) ?></h2>
            <p class="mb-0 text-secondary"><?= escapar($estudiante['correo']) ?> · <?= escapar($clase['nombre']) ?></p>
        </div>
        <a class="btn btn-outline-primary" href="clase.php?id=<?= (int)$clase['id'] ?>">Volver a la clase</a>
    </div>
</section>

<?php if ($detalleIntento !== null): ?>
    <section class="card-ui mb-4" aria-labelledby="detalle-intento-titulo">
        <div class="section-header">
            <div>
                <h2 class="card-title-ui mb-1" id="detalle-intento-titulo"><?= escapar($detalleIntento['titulo']) ?></h2>
                <p class="mb-0 text-secondary">Intento #<?= (int)$detalleIntento['numero'] ?></p>
            </div>
            <a class="btn btn-sm btn-outline-primary" href="<?= escapar($volverResultados) ?>">Cerrar respuestas</a>
        </div>
        <p class="mt-3 mb-0">
            <strong>Nota: <?= escapar($formatearNota((float)$detalleIntento['nota'])) ?>/<?= NOTA_MAXIMA ?></strong>
            · <span class="text-secondary">Enviado el <?= escapar(formatoFecha((string)$detalleIntento['enviado_en'])) ?></span>
        </p>
        <?php if (!$detallePreguntas): ?>
            <p class="text-secondary mt-3 mb-0">Esta evaluación no tiene preguntas.</p>
        <?php else: ?>
            <ol class="lista-preguntas mt-3">
                <?php foreach ($detallePreguntas as $fila): ?>
                    <?php
                    $respuesta = $fila['tipo'] === 'respuesta_corta' ? $fila['respuesta_texto'] : $fila['respuesta_opcion'];
                    $obtenido = $fila['puntaje_obtenido'] === null ? 0.0 : (float)$fila['puntaje_obtenido'];
                    ?>
                    <li class="pregunta-item">
                        <p class="pregunta-enunciado mb-2"><?= nl2br(escapar($fila['enunciado'])) ?></p>
                        <p class="small mb-1">Respuesta:
                            <?= $respuesta !== null && $respuesta !== ''
                                ? '<strong>' . escapar((string)$respuesta) . '</strong>'
                                : '<em>Sin responder</em>' ?>
                        </p>
                        <?php if ($fila['tipo'] === 'respuesta_corta'): ?>
                            <p class="small text-secondary mb-1">Respuesta esperada: <?= escapar((string)$fila['respuesta_corta']) ?></p>
                        <?php elseif ($fila['opcion_correcta'] !== null): ?>
                            <p class="small text-secondary mb-1">Opción correcta: <?= escapar($fila['opcion_correcta']) ?></p>
                        <?php endif; ?>
                        <span class="badge-estado <?= $obtenido > 0 ? 'badge-publicada' : 'badge-cerrada' ?>">
                            <?= escapar($formatearNota($obtenido)) ?> de <?= escapar($formatearNota((float)$fila['puntaje'])) ?> pt
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="card-ui table-card" aria-labelledby="notas-estudiante-titulo">
    <div class="section-header">
        <div>
            <h2 class="card-title-ui" id="notas-estudiante-titulo">Notas de evaluaciones</h2>
            <p class="mb-0 text-secondary">Solo aparecen los intentos enviados y calificados de esta clase.</p>
        </div>
    </div>
    <?php if (!$resultadosEstudiante): ?>
        <div class="empty-state py-4">
            <span class="empty-icon" aria-hidden="true"><i class="bi bi-clipboard-data"></i></span>
            <h3 class="h6">Aún no hay notas</h3>
            <p class="mb-0">Cuando el estudiante envíe una evaluación de esta clase, su resultado aparecerá aquí.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive mt-3">
            <table class="table table-ui table-hover align-middle">
                <thead>
                <tr>
                    <th scope="col">Evaluación</th>
                    <th scope="col">Intento</th>
                    <th scope="col">Fecha de envío</th>
                    <th scope="col">Nota</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="visually-hidden">Acciones</span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($resultadosEstudiante as $resultado): ?>
                    <?php $aprobado = (float)$resultado['nota'] >= (float)$resultado['nota_minima']; ?>
                    <tr>
                        <th scope="row"><?= escapar($resultado['titulo']) ?></th>
                        <td>#<?= (int)$resultado['numero'] ?></td>
                        <td class="text-nowrap"><?= escapar(formatoFecha((string)$resultado['enviado_en'])) ?></td>
                        <td class="text-nowrap"><strong><?= escapar($formatearNota((float)$resultado['nota'])) ?>/<?= NOTA_MAXIMA ?></strong></td>
                        <td><span class="badge-estado <?= $aprobado ? 'badge-publicada' : 'badge-cerrada' ?>"><?= $aprobado ? 'Aprobado' : 'No aprobado' ?></span></td>
                        <td>
                            <a class="btn btn-sm btn-outline-primary" href="resultados_estudiante.php?clase=<?= (int)$clase['id'] ?>&amp;estudiante=<?= (int)$estudiante['id'] ?>&amp;intento=<?= (int)$resultado['id'] ?>">
                                Ver preguntas y respuestas
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
