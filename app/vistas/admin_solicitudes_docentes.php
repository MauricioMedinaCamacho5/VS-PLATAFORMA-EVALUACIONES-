<?php
declare(strict_types=1);

$escape = static fn(string $value): string => escapar($value);
$labelsEstado = [
    'correo_pendiente' => 'Correo pendiente',
    'pendiente' => 'Pendiente',
    'correcciones_solicitadas' => 'Correcciones solicitadas',
    'aprobada' => 'Aprobada',
    'rechazada' => 'Rechazada',
];
$filtros = array_filter([
    'q' => $queryText,
    'estado' => $stateFilter,
    'desde' => $dateFrom,
    'hasta' => $dateTo,
], static fn(string $value): bool => $value !== '');
?>
<section class="info-card teacher-admin-filter-card" aria-label="Buscar solicitudes">
    <form method="get" class="teacher-admin-filters">
        <label>
            <span>Buscar por nombre, correo o institución</span>
            <input class="form-control" type="search" name="q" maxlength="160" value="<?= $escape($queryText) ?>">
        </label>
        <label>
            <span>Estado</span>
            <select class="form-select" name="estado">
                <?php foreach ($labelsEstado as $value => $label): ?>
                    <option value="<?= $escape($value) ?>"<?= $stateFilter === $value ? ' selected' : '' ?>><?= $escape($label) ?></option>
                <?php endforeach; ?>
                <option value=""<?= $stateFilter === '' ? ' selected' : '' ?>>Todos</option>
            </select>
        </label>
        <label><span>Desde</span><input class="form-control" type="date" name="desde" value="<?= $escape($dateFrom) ?>"></label>
        <label><span>Hasta</span><input class="form-control" type="date" name="hasta" value="<?= $escape($dateTo) ?>"></label>
        <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i>Buscar</button>
    </form>
</section>

<section class="teacher-admin-layout">
    <div class="teacher-admin-list">
        <div class="teacher-section-heading">
            <h2>Solicitudes recibidas</h2>
            <span><?= count($solicitudes) ?> en esta página</span>
        </div>
        <?php if ($solicitudes): ?>
            <?php foreach ($solicitudes as $item): ?>
                <a class="teacher-request-list-item<?= $solicitudSeleccionada && (int)$solicitudSeleccionada['id'] === (int)$item['id'] ? ' is-selected' : '' ?>" href="?<?= $escape(http_build_query(array_merge($filtros, ['id' => (int)$item['id'], 'pagina' => $page]))) ?>">
                    <span class="teacher-request-list-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                    <span class="teacher-request-list-copy">
                        <strong><?= $escape($item['nombre']) ?></strong>
                        <span><?= $escape($item['institucion_nombre']) ?></span>
                        <small><?= $escape($item['correo']) ?> · <?= $escape($item['creado_en']) ?></small>
                    </span>
                    <span class="badge-estado <?= $item['estado'] === 'pendiente' ? 'badge-proxima' : 'badge-borrador' ?>"><?= $escape($labelsEstado[$item['estado']] ?? $item['estado']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="teacher-admin-empty">
                <i class="bi bi-inbox" aria-hidden="true"></i>
                <p>No hay solicitudes que coincidan con los filtros.</p>
            </div>
        <?php endif; ?>
        <nav class="pagination-links" aria-label="Páginas de solicitudes docentes">
            <?php if ($page > 1): ?>
                <a class="btn btn-outline-primary btn-sm" href="?<?= $escape(http_build_query(array_merge($filtros, ['pagina' => $page - 1]))) ?>">Anterior</a>
            <?php endif; ?>
            <span class="text-secondary">Página <?= (int)$page ?></span>
            <?php if ($haySiguiente): ?>
                <a class="btn btn-outline-primary btn-sm" href="?<?= $escape(http_build_query(array_merge($filtros, ['pagina' => $page + 1]))) ?>">Siguiente</a>
            <?php endif; ?>
        </nav>
    </div>

    <?php if ($solicitudSeleccionada): ?>
        <?php $item = $solicitudSeleccionada; ?>
        <article class="info-card teacher-admin-detail" aria-labelledby="teacher-detail-title">
            <div class="teacher-section-heading">
                <div>
                    <span class="teacher-request-eyebrow">Solicitud #<?= (int)$item['id'] ?></span>
                    <h2 id="teacher-detail-title"><?= $escape($item['nombre']) ?></h2>
                </div>
                <span class="badge-estado <?= $item['estado'] === 'pendiente' ? 'badge-proxima' : 'badge-borrador' ?>"><?= $escape($labelsEstado[$item['estado']] ?? $item['estado']) ?></span>
            </div>
            <dl class="teacher-request-details teacher-admin-details">
                <div><dt>Correo</dt><dd><a href="mailto:<?= $escape($item['correo']) ?>"><?= $escape($item['correo']) ?></a></dd></div>
                <div><dt>Institución</dt><dd><?= $escape($item['institucion_nombre']) ?></dd></div>
                <div><dt>País</dt><dd><?= $escape($item['pais']) ?></dd></div>
                <div><dt>Departamento / estado</dt><dd><?= $escape($item['region']) ?></dd></div>
                <div><dt>Ciudad</dt><dd><?= $escape($item['ciudad']) ?></dd></div>
                <div><dt>Área de enseñanza</dt><dd><?= $escape($item['area_ensenanza']) ?></dd></div>
                <div><dt>Origen de institución</dt><dd><?= $item['institucion_origen'] === 'photon' ? 'Coincidencia de OpenStreetMap' : 'Ingreso manual confirmado' ?></dd></div>
                <?php if (!empty($item['institucion_osm_id'])): ?><div><dt>Referencia OpenStreetMap</dt><dd><?= $escape($item['institucion_osm_id']) ?></dd></div><?php endif; ?>
                <div><dt>Método de verificación</dt><dd><?= $item['modo_verificacion'] === 'documento' ? 'Solicitud anterior con documento adjunto' : 'Confirmación directa con la institución' ?></dd></div>
                <?php if (!empty($item['tipo_acreditacion'])): ?><div><dt>Tipo de documento histórico</dt><dd><?= $escape(str_replace('_', ' ', $item['tipo_acreditacion'])) ?></dd></div><?php endif; ?>
                <div><dt>Correo confirmado</dt><dd><?= $escape($item['correo_verificado_en'] ?? 'No confirmado') ?></dd></div>
                <div><dt>Consentimiento informado</dt><dd><?= $escape($item['consentimiento_en']) ?> · <?= $escape($item['consentimiento_version']) ?></dd></div>
                <div class="teacher-request-note"><dt>Texto aceptado</dt><dd><?= nl2br($escape($item['consentimiento_texto'])) ?></dd></div>
                <?php if (!empty($item['observacion_admin'])): ?><div class="teacher-request-note"><dt>Observación actual</dt><dd><?= nl2br($escape($item['observacion_admin'])) ?></dd></div><?php endif; ?>
                <?php if (!empty($item['fuente_verificacion'])): ?><div class="teacher-request-note"><dt>Fuente institucional registrada</dt><dd><?= nl2br($escape($item['fuente_verificacion'])) ?></dd></div><?php endif; ?>
            </dl>

            <section class="teacher-evidence-card" aria-labelledby="teacher-evidence-title">
                <h3 id="teacher-evidence-title"><i class="bi bi-file-earmark-lock2 me-1" aria-hidden="true"></i>Documentación histórica</h3>
                <?php if (!empty($item['documento_ruta'])): ?>
                    <p><?= $escape(strtoupper((string)$item['documento_mime'])) ?> · <?= number_format((int)$item['documento_bytes'] / 1024, 0) ?> KB</p>
                    <a class="btn btn-outline-primary btn-sm" href="documento_docente.php?id=<?= (int)$item['id'] ?>">
                        <i class="bi bi-download me-1" aria-hidden="true"></i>Revisar archivo histórico
                    </a>
                    <p class="helper">Sólo disponible para solicitudes anteriores. El acceso requiere sesión de administrador y queda registrado en el historial.</p>
                <?php else: ?>
                    <p>No se requieren documentos nuevos. Verifica la vinculación mediante una fuente institucional fiable.</p>
                <?php endif; ?>
                <?php if (!empty($item['documento_eliminar_pendiente'])): ?>
                    <p class="teacher-inline-warning" role="status">Un archivo privado pendiente de eliminación requiere reintento.</p>
                    <form method="post" class="teacher-cleanup-form">
                        <input type="hidden" name="csrf" value="<?= $escape(csrfToken()) ?>">
                        <input type="hidden" name="solicitud_id" value="<?= (int)$item['id'] ?>">
                        <input type="hidden" name="accion" value="reintentar_eliminacion">
                        <label class="form-check">
                            <input class="form-check-input" name="confirmar_eliminacion" type="checkbox" value="1" required>
                            <span class="form-check-label">Confirmo que autorizo eliminar el archivo privado que ya no es necesario.</span>
                        </label>
                        <button class="btn btn-outline-danger btn-sm" type="submit" data-confirmar="¿Eliminar permanentemente el archivo privado pendiente?">Reintentar eliminación</button>
                    </form>
                <?php endif; ?>
            </section>

            <?php if ($item['estado'] === 'pendiente'): ?>
                <?php if (empty($item['notificacion_admin_en'])): ?>
                    <form method="post" class="teacher-retry-notification">
                        <input type="hidden" name="csrf" value="<?= $escape(csrfToken()) ?>">
                        <input type="hidden" name="solicitud_id" value="<?= (int)$item['id'] ?>">
                        <input type="hidden" name="accion" value="reenviar_notificacion">
                        <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-envelope-arrow-up me-1" aria-hidden="true"></i>Reintentar aviso al administrador</button>
                    </form>
                <?php endif; ?>

                <div class="teacher-decision-grid">
                    <form method="post" class="teacher-decision-form">
                        <input type="hidden" name="csrf" value="<?= $escape(csrfToken()) ?>">
                        <input type="hidden" name="solicitud_id" value="<?= (int)$item['id'] ?>">
                        <input type="hidden" name="accion" value="aprobar">
                        <h3><i class="bi bi-patch-check me-1" aria-hidden="true"></i>Aprobar</h3>
                        <label class="form-label" for="verification-source">Fuente institucional fiable consultada</label>
                        <input class="form-control" id="verification-source" name="fuente_verificacion" maxlength="500" required placeholder="Sitio oficial, directorio institucional o contacto oficial">
                        <label class="form-label" for="approval-note">Observaciones (opcional)</label>
                        <textarea class="form-control" id="approval-note" name="observacion" rows="3" maxlength="2000"></textarea>
                        <div class="form-check">
                            <input class="form-check-input" id="verified-source" name="confirmar_vinculacion" type="checkbox" value="1" required>
                            <label class="form-check-label" for="verified-source">Confirmo que verifiqué la vinculación docente con la fuente registrada.</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" id="confirm-approval" name="confirmar_decision" type="checkbox" value="1" required>
                            <label class="form-check-label" for="confirm-approval">Confirmo que apruebo y activo el rol docente.</label>
                        </div>
                        <button class="btn btn-primary" type="submit" data-confirmar="¿Confirmas la aprobación? Se habilitarán los permisos docentes.">Aprobar solicitud</button>
                    </form>

                    <form method="post" class="teacher-decision-form">
                        <input type="hidden" name="csrf" value="<?= $escape(csrfToken()) ?>">
                        <input type="hidden" name="solicitud_id" value="<?= (int)$item['id'] ?>">
                        <input type="hidden" name="accion" value="corregir">
                        <h3><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Solicitar correcciones</h3>
                        <label class="form-label" for="correction-note">Observaciones para el solicitante</label>
                        <textarea class="form-control" id="correction-note" name="observacion" rows="4" minlength="10" maxlength="2000" required></textarea>
                        <div class="form-check">
                            <input class="form-check-input" id="confirm-correction" name="confirmar_decision" type="checkbox" value="1" required>
                            <label class="form-check-label" for="confirm-correction">Confirmo que solicito estas correcciones.</label>
                        </div>
                        <button class="btn btn-outline-primary" type="submit">Solicitar correcciones</button>
                    </form>

                    <form method="post" class="teacher-decision-form teacher-reject-form">
                        <input type="hidden" name="csrf" value="<?= $escape(csrfToken()) ?>">
                        <input type="hidden" name="solicitud_id" value="<?= (int)$item['id'] ?>">
                        <input type="hidden" name="accion" value="rechazar">
                        <h3><i class="bi bi-shield-x me-1" aria-hidden="true"></i>Rechazar</h3>
                        <label class="form-label" for="rejection-note">Motivo obligatorio</label>
                        <textarea class="form-control" id="rejection-note" name="observacion" rows="3" minlength="10" maxlength="2000" required></textarea>
                        <div class="form-check">
                            <input class="form-check-input" id="confirm-rejection" name="confirmar_decision" type="checkbox" value="1" required>
                            <label class="form-check-label" for="confirm-rejection">Confirmo que rechazo la solicitud.</label>
                        </div>
                        <button class="btn btn-outline-danger" type="submit" data-confirmar="¿Confirmas el rechazo? El solicitante conservará bloqueados los permisos docentes.">Rechazar solicitud</button>
                    </form>
                </div>
            <?php endif; ?>

            <section class="teacher-history-card" aria-labelledby="teacher-admin-history-title">
                <h3 id="teacher-admin-history-title">Historial de decisiones y auditoría</h3>
                <?php if ($historial): ?>
                    <ol class="teacher-history-list">
                        <?php foreach ($historial as $evento): ?>
                            <li>
                                <strong><?= $escape(ucfirst(str_replace('_', ' ', $evento['accion']))) ?></strong>
                                <time datetime="<?= $escape($evento['creado_en']) ?>"><?= $escape($evento['creado_en']) ?></time>
                                <span><?= $escape($evento['actor'] ?? 'Sistema') ?></span>
                                <?php if (!empty($evento['observacion'])): ?><p><?= nl2br($escape($evento['observacion'])) ?></p><?php endif; ?>
                                <?php if (!empty($evento['fuente_verificacion'])): ?><p>Fuente: <?= nl2br($escape($evento['fuente_verificacion'])) ?></p><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <p class="text-secondary">Aún no hay acciones administrativas.</p>
                <?php endif; ?>
            </section>
        </article>
    <?php else: ?>
        <aside class="info-card teacher-admin-empty-detail">
            <i class="bi bi-card-checklist" aria-hidden="true"></i>
            <p>Selecciona una solicitud para revisar sus datos y tomar una decisión.</p>
        </aside>
    <?php endif; ?>
</section>
