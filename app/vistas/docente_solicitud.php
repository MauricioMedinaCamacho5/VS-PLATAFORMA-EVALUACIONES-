<?php
declare(strict_types=1);

$estadosSolicitud = [
    'correo_pendiente' => ['Confirma tu correo', 'bi-envelope', 'Confirma tu correo desde el enlace enviado para que podamos iniciar la revisión.'],
    'pendiente' => ['En revisión', 'bi-hourglass-split', 'Tu solicitud está pendiente de revisión. No tendrás acceso a las funciones docentes hasta que se apruebe tu vinculación.'],
    'correcciones_solicitadas' => ['Necesitamos correcciones', 'bi-pencil-square', 'Actualiza los datos indicados por el administrador y vuelve a enviar la solicitud.'],
    'rechazada' => ['Solicitud no aprobada', 'bi-shield-x', 'La solicitud fue rechazada. Revisa la observación registrada por el administrador.'],
];
[$estadoTexto, $estadoIcono, $estadoDescripcion] = $estadosSolicitud[$solicitud['estado']] ?? $estadosSolicitud['pendiente'];
$esc = static fn(string $value): string => escapar($value);
?>
<section class="teacher-request-status-card" aria-labelledby="teacher-request-title">
    <div class="teacher-request-status-icon"><i class="bi <?= $esc($estadoIcono) ?>" aria-hidden="true"></i></div>
    <div>
        <span class="teacher-request-eyebrow">Verificación de vinculación</span>
        <h2 id="teacher-request-title"><?= $esc($estadoTexto) ?></h2>
        <p><?= $esc($estadoDescripcion) ?></p>
        <span class="badge-estado <?= $solicitud['estado'] === 'pendiente' ? 'badge-proxima' : 'badge-borrador' ?>">
            <?= $esc(ucfirst(str_replace('_', ' ', $solicitud['estado']))) ?>
        </span>
    </div>
</section>

<section class="info-card teacher-request-summary" aria-labelledby="teacher-request-summary-title">
    <h2 id="teacher-request-summary-title">Datos de la solicitud</h2>
    <dl class="teacher-request-details">
        <div><dt>Institución</dt><dd><?= $esc($solicitud['institucion_nombre']) ?></dd></div>
        <div><dt>Ubicación</dt><dd><?= $esc(implode(', ', array_filter([$solicitud['ciudad'], $solicitud['region'], $solicitud['pais']]))) ?></dd></div>
        <div><dt>Área de enseñanza</dt><dd><?= $esc($solicitud['area_ensenanza']) ?></dd></div>
        <div><dt>Método de verificación</dt><dd><?= $solicitud['modo_verificacion'] === 'documento' ? 'Solicitud anterior con documento adjunto' : 'Confirmación directa con la institución' ?></dd></div>
        <?php if (!empty($solicitud['observacion_admin'])): ?>
            <div class="teacher-request-note"><dt>Observaciones del administrador</dt><dd><?= nl2br($esc($solicitud['observacion_admin'])) ?></dd></div>
        <?php endif; ?>
    </dl>
</section>

<?php if ($solicitud['estado'] === 'correcciones_solicitadas'): ?>
    <section class="info-card teacher-correction-card" aria-labelledby="teacher-correction-title">
        <h2 id="teacher-correction-title">Actualizar solicitud</h2>
        <p>Revisa las observaciones y envía la información corregida. La vinculación se confirma directamente con la institución; no adjuntes documentos.</p>
        <form id="teacher-correction-form" class="teacher-correction-form">
            <input type="hidden" name="csrf" value="<?= $esc(csrfToken()) ?>">
            <fieldset id="teacher-fields" class="teacher-registration-fields">
                <legend>Datos actualizables</legend>
                <label class="form-label" for="teacher-correction-name">Nombre completo</label>
                <input class="form-control" id="teacher-correction-name" name="nombre" maxlength="150" value="<?= $esc($usuario['nombre']) ?>" autocomplete="name" required>
                <label class="form-label" for="teacher-correction-email">Correo confirmado</label>
                <input class="form-control" id="teacher-correction-email" type="email" value="<?= $esc($usuario['correo']) ?>" readonly aria-describedby="teacher-correction-email-help">
                <p class="helper" id="teacher-correction-email-help">Para cambiar el correo de acceso se requiere una verificación independiente; contacta al administrador.</p>
                <label class="form-label" for="teacher-institution">Institución educativa</label>
                <input class="form-control" id="teacher-institution" name="institucion" maxlength="200" value="<?= $esc($solicitud['institucion_nombre']) ?>" autocomplete="organization">
                <input type="hidden" name="institucion_origen" id="institution-source" value="<?= $esc($solicitud['institucion_origen']) ?>">
                <input type="hidden" name="institucion_osm_id" id="institution-osm-id" value="<?= $esc($solicitud['institucion_osm_id'] ?? '') ?>">
                <ul class="institution-suggestions" id="institution-suggestions" role="listbox" aria-label="Coincidencias de instituciones" hidden></ul>
                <p class="institution-search-status" id="institution-search-status" role="status" aria-live="polite"></p>
                <p class="helper">La búsqueda usa Photon y datos de OpenStreetMap; cobertura variable. © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>.</p>
                <div class="form-check institution-manual-confirm" id="institution-manual-confirm"<?= $solicitud['institucion_origen'] === 'photon' ? ' hidden' : '' ?>>
                    <input class="form-check-input" id="confirm-manual-institution" name="confirmar_institucion_manual" type="checkbox" value="1"<?= $solicitud['institucion_origen'] === 'manual' ? ' checked' : '' ?>>
                    <label class="form-check-label" for="confirm-manual-institution">Confirmo que ingresé manualmente el nombre de la institución.</label>
                </div>
                <div class="teacher-location-grid">
                    <div><label class="form-label" for="teacher-country">País</label><input class="form-control" id="teacher-country" name="pais" maxlength="100" value="<?= $esc($solicitud['pais']) ?>"></div>
                    <div><label class="form-label" for="teacher-region">Departamento, estado o provincia</label><input class="form-control" id="teacher-region" name="region" maxlength="120" value="<?= $esc($solicitud['region']) ?>"></div>
                    <div><label class="form-label" for="teacher-city">Ciudad</label><input class="form-control" id="teacher-city" name="ciudad" maxlength="120" value="<?= $esc($solicitud['ciudad']) ?>"></div>
                    <div><label class="form-label" for="teacher-area">Área de enseñanza</label><input class="form-control" id="teacher-area" name="area_ensenanza" maxlength="160" value="<?= $esc($solicitud['area_ensenanza']) ?>"></div>
                </div>
                <div class="teacher-verification-notice" role="note">
                    <i class="bi bi-shield-lock" aria-hidden="true"></i>
                    <span><strong>Verificación docente</strong>El administrador revisará tu vinculación con la institución antes de habilitar tu cuenta docente.</span>
                </div>
                <div class="teacher-data-consent">
                    <div class="form-check">
                        <input class="form-check-input" id="teacher-data-consent" name="acepta_datos_docente" type="checkbox" value="1" required>
                        <label class="form-check-label" for="teacher-data-consent">Autorizas el tratamiento de tus datos personales para gestionar tu cuenta y verificar tu vinculación docente</label>
                    </div>
                </div>
            </fieldset>
            <button class="btn btn-primary" type="submit"><i class="bi bi-send-check me-2" aria-hidden="true"></i>Enviar correcciones</button>
            <p class="teacher-form-feedback" id="teacher-correction-feedback" role="status" aria-live="polite"></p>
        </form>
    </section>
<?php endif; ?>

<section class="info-card teacher-history-card" aria-labelledby="teacher-history-title">
    <h2 id="teacher-history-title">Historial de la solicitud</h2>
    <?php if ($historialSolicitud): ?>
        <ol class="teacher-history-list">
            <?php foreach ($historialSolicitud as $evento): ?>
                <li>
                    <strong><?= $esc(ucfirst(str_replace('_', ' ', $evento['accion']))) ?></strong>
                    <time datetime="<?= $esc($evento['creado_en']) ?>"><?= $esc($evento['creado_en']) ?></time>
                    <?php if (!empty($evento['observacion'])): ?><p><?= nl2br($esc($evento['observacion'])) ?></p><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php else: ?>
        <p class="text-secondary">Aún no hay decisiones registradas.</p>
    <?php endif; ?>
</section>
