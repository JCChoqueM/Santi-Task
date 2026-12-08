<?php include_once __DIR__ . '/../templates/header-panel.php' ?>

<div class="contenedor-md">

    <?php if ($invitaciones): ?>
        <section class="tarjeta aviso" id="invitaciones">
            <h3>Invitaciones pendientes</h3>
            <ul class="tutores">
                <?php foreach ($invitaciones as $inv): ?>
                    <li class="invitacion" data-inv="<?= (int) $inv->id ?>">
                        <span>
                            <strong><?= s($inv->invitador_nombre) ?></strong>
                            <?php if ($inv->tipo === 'vinculo'): ?>
                                te invita a ser tutor de
                            <?php elseif ($inv->tipo === 'relevo'): ?>
                                deja de tutelar a
                            <?php else: ?>
                                te propone ser el responsable de
                            <?php endif; ?>
                            <strong><?= s($inv->tutelado_nombre) ?></strong> <small>(<?= s($inv->tutelado_alias) ?>)</small>
                            <?php if ($inv->tipo === 'relevo'): ?>y te propone como nuevo responsable<?php endif; ?>
                        </span>
                        <button type="button" class="btn-prim" data-act="responder" data-aceptar="1">Aceptar</button>
                        <button type="button" class="btn-sec" data-act="responder" data-aceptar="0">Rechazar</button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <details class="tarjeta" <?= !$lista ? 'open' : '' ?>>
        <summary class="cab">
            <div class="cab-titulo">
                <h4>+ Nuevo tutelado</h4>
                <p class="meta">Crea una cuenta con alias y contraseña para que tu alumno pueda entrar.</p>
            </div>
        </summary>
        <form id="form-tutelado" class="formulario" novalidate>
            <div class="campo">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" placeholder="Nombre del alumno">
            </div>
            <div class="campo">
                <label for="curso">Curso (opcional)</label>
                <input type="text" id="curso" name="curso" placeholder="Ej. 3A">
            </div>
            <div class="campo">
                <label for="password">Contraseña</label>
                <input type="text" id="password" name="password" placeholder="Mínimo 6 caracteres">
            </div>
            <?php if (!empty($todasMaterias)): ?>
                <div class="campo">
                    <details class="materias-crear-box">
                        <summary>Materias que lleva (opcional)</summary>
                        <div class="materias-acciones-rapidas">
                            <button type="button" class="btn-sec btn-sm" data-preset-crear="primaria">Primaria Bolivia</button>
                            <button type="button" class="btn-sec btn-sm" data-preset-crear="secundaria">Secundaria Bolivia</button>
                            <button type="button" class="btn-link" data-preset-crear="ninguna">Limpiar</button>
                        </div>
                        <div class="lista-checks-materias">
                            <?php foreach ($todasMaterias as $m): ?>
                                <label class="check-materia" data-nivel="<?= s(mb_strtolower((string) $m->nivel_escolar)) ?>" data-base="<?= (int) $m->es_base ?>">
                                    <input type="checkbox" name="materias[]" value="<?= (int) $m->id ?>">
                                    <span class="materia-tag" data-color="<?= s($m->color) ?>">
                                        <i class="materia-dot" aria-hidden="true"></i>
                                        <span><?= s($m->nombre) ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </details>
                </div>
            <?php endif; ?>
            <div id="msg" class="alerta" hidden></div>
            <input type="submit" class="boton" value="Crear tutelado">
        </form>
    </details>

    <div id="creado" class="tarjeta aviso" hidden>
        <h3>Entrégale estos datos al alumno</h3>
        <div class="credenciales-grid">
            <div class="cred-item">
                <span>Alias</span>
                <strong id="c-alias"></strong>
            </div>
            <div class="cred-item">
                <span>Contraseña</span>
                <strong id="c-pass"></strong>
            </div>
        </div>
        <div class="cred-acciones">
            <p class="nota">Solo se muestran ahora. Anótalos antes de salir.</p>
            <button type="button" id="btn-copiar-cred" class="btn-sec btn-sm">Copiar datos</button>
        </div>
    </div>

    <div class="cab-seccion-tutelados">
        <h3 class="subtitulo">Mis tutelados (<?= count($lista) ?>)</h3>
        <?php if ($lista): ?>
            <div class="buscador-wrap buscador-tutelados">
                <svg class="buscador-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input type="search" id="f-tutelados" placeholder="Filtrar por nombre, alias o curso..." autocomplete="off">
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$lista): ?>
        <div class="estado-vacio">
            <span class="vacio-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <h4>Todavía no tienes tutelados</h4>
            <p>Usa el formulario de arriba para crear tu primer tutelado.</p>
        </div>
    <?php endif; ?>

    <div id="lista-tutelados">
    <?php foreach ($lista as $fila):
        $al = $fila['alumno'];
        $mats = $fila['materias'] ?? [];
        $matIds = array_map(fn($m) => (int) $m->id, $mats);
        $matNombres = array_map(fn($m) => $m->nombre, $mats);
        $ini = '';
        foreach (preg_split('/\s+/u', trim((string) $al->nombre), -1, PREG_SPLIT_NO_EMPTY) as $parte) {
            $ini .= mb_strtoupper(mb_substr($parte, 0, 1));
            if (mb_strlen($ini) >= 2) break;
        }
        if ($ini === '') $ini = 'A';
    ?>
        <article
            class="tarjeta tutelado-card"
            data-id="<?= (int) $al->id ?>"
            data-materias="<?= s(json_encode($matIds)) ?>"
            data-filtro="<?= s(mb_strtolower($al->nombre . ' ' . $al->alias . ' ' . ($al->curso ?? '') . ' ' . implode(' ', $matNombres))) ?>"
        >
            <header>
                <div class="tutelado-head">
                    <span class="tutelado-avatar" aria-hidden="true"><?= s($ini) ?></span>
                    <div class="tutelado-info">
                        <h4>
                            <span><?= s($al->nombre) ?></span>
                            <?php if ($al->curso): ?><span class="chip"><?= s($al->curso) ?></span><?php endif; ?>
                        </h4>
                        <p>Alias: <strong><?= s($al->alias) ?></strong></p>
                    </div>
                </div>
            </header>

            <div class="tutelado-materias-cab">
                <p class="etiqueta">Materias (<span class="n-mats"><?= count($mats) ?></span>)</p>
                <button type="button" class="btn-link" data-act="gestionar-materias">+ Aumentar o quitar</button>
            </div>
            <div class="tutelado-materias-lista" data-lista-materias>
                <?php if ($mats): ?>
                    <?php foreach ($mats as $m): ?>
                        <span class="materia-tag materia-removable" data-materia-id="<?= (int) $m->id ?>" data-color="<?= s($m->color) ?>">
                            <i class="materia-dot" aria-hidden="true"></i>
                            <span><?= s($m->nombre) ?></span>
                            <button type="button" class="btn-quitar-mat" data-act="quitar-materia-tutelado" aria-label="Quitar <?= s($m->nombre) ?>" title="Quitar <?= s($m->nombre) ?>">&times;</button>
                        </span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="nota-sin-materias">Sin materias asignadas todavía.</span>
                <?php endif; ?>
            </div>

            <p class="etiqueta">Tutores</p>
            <ul class="tutores">
                <?php foreach ($fila['tutores'] as $tu):
                    $esYo = (int) $tu->id === (int) $_SESSION['id'];
                    $esResp = (int) $tu->id === (int) $al->creado_por; ?>
                    <li data-tutor="<?= (int) $tu->id ?>" data-nombre="<?= s($tu->nombre) ?>">
                        <span><?= s($tu->nombre) ?> <small><?= s($tu->email) ?></small></span>
                        <?php if ($esResp): ?><span class="chip">responsable</span><?php endif; ?>

                        <?php if ($fila['soyResponsable'] && !$esYo): ?>
                            <button type="button" class="btn-link" data-act="hacer-responsable">Hacer responsable</button>
                            <button type="button" class="btn-link peligro" data-act="desvincular">Quitar</button>
                        <?php elseif ($esYo && $fila['soyUnico']): ?>
                            <button type="button" class="btn-link peligro" data-act="eliminar-tutelado">Eliminar tutelado</button>
                        <?php elseif ($esYo && $fila['soyResponsable']): ?>
                            <button type="button" class="btn-link" data-act="salir-responsable">Salir</button>
                        <?php elseif ($esYo): ?>
                            <button type="button" class="btn-link" data-act="desvincular">Salir</button>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($fila['pendientes']): ?>
                <p class="etiqueta">Esperando respuesta</p>
                <ul class="tutores">
                    <?php foreach ($fila['pendientes'] as $inv): ?>
                        <li data-inv="<?= (int) $inv->id ?>">
                            <span><?= s($inv->tutor_nombre) ?> <small><?= s($inv->tutor_email) ?></small></span>
                            <span class="chip">
                                <?= $inv->tipo === 'vinculo' ? 'invitado como tutor' : 'propuesto como responsable' ?>
                            </span>
                            <?php if ($fila['soyResponsable'] || (int) $inv->invitado_por === (int) $_SESSION['id']): ?>
                                <button type="button" class="btn-link peligro" data-act="cancelar-invitacion">Cancelar</button>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="acciones-tarjeta">
                <button type="button" class="btn-sec btn-sm" data-act="vincular">Vincular tutor</button>
                <button type="button" class="btn-sec btn-sm" data-act="reset">Restablecer contraseña</button>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
    <p id="tutelados-sin-match" class="vacio" hidden>No hay tutelados que coincidan con tu búsqueda.</p>
</div>

<!-- El responsable que sale elige a quién deja en su lugar -->
<dialog id="dlg-relevo" class="modal-dialogo">
    <div class="modal-cab">
        <h3>¿Quién será el nuevo responsable?</h3>
        <button type="button" class="btn-cerrar-modal" data-act="cerrar" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <form id="form-relevo" method="dialog" class="formulario">
        <p class="modal-nota">Vas a salir de <strong id="relevo-alumno"></strong>. El tutor que elijas debe aceptar;
            hasta entonces sigues siendo el responsable.</p>
        <input type="hidden" name="tutelado_id">
        <div class="campo">
            <label for="relevo-tutor">Nuevo responsable</label>
            <select id="relevo-tutor" name="tutor_id" required></select>
        </div>
        <div class="acciones-modal">
            <button type="button" class="btn-sec" data-act="cerrar">Cancelar</button>
            <button type="submit" class="btn-prim">Pedir relevo y salir</button>
        </div>
    </form>
</dialog>

<!-- Restablecer contraseña -->
<dialog id="dlg-reset" class="modal-dialogo">
    <div class="modal-cab">
        <h3>Restablecer contraseña</h3>
        <button type="button" class="btn-cerrar-modal" data-act="cerrar" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <form id="form-reset" method="dialog" class="formulario">
        <p class="modal-nota">Escribe la nueva contraseña para <strong id="reset-alumno"></strong>.</p>
        <input type="hidden" name="id">
        <div class="campo">
            <label for="reset-pass">Nueva contraseña</label>
            <div class="campo-pass">
                <input type="password" id="reset-pass" name="password" minlength="6" placeholder="Mínimo 6 caracteres" required>
                <button type="button" class="btn-ver-pass" aria-label="Ver contraseña" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
        </div>
        <div class="acciones-modal">
            <button type="button" class="btn-sec" data-act="cerrar">Cancelar</button>
            <button type="submit" class="btn-prim">Guardar contraseña</button>
        </div>
    </form>
</dialog>

<!-- Vincular tutor -->
<dialog id="dlg-vincular" class="modal-dialogo">
    <div class="modal-cab">
        <h3>Vincular otro tutor</h3>
        <button type="button" class="btn-cerrar-modal" data-act="cerrar" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <form id="form-vincular" method="dialog" class="formulario">
        <p class="modal-nota">Invita a otro tutor por correo para compartir el seguimiento de <strong id="vincular-alumno"></strong>.</p>
        <input type="hidden" name="tutelado_id">
        <div class="campo">
            <label for="vincular-correo">Correo del tutor</label>
            <input type="email" id="vincular-correo" name="correo" placeholder="tutor@ejemplo.com" required>
        </div>
        <div class="acciones-modal">
            <button type="button" class="btn-sec" data-act="cerrar">Cancelar</button>
            <button type="submit" class="btn-prim">Enviar invitación</button>
        </div>
    </form>
</dialog>

<!-- Gestionar materias del tutelado -->
<dialog id="dlg-materias-tutelado" class="modal-dialogo">
    <div class="modal-cab">
        <h3>Materias de <span id="mat-alumno"></span></h3>
        <button type="button" class="btn-cerrar-modal" data-act="cerrar" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <form id="form-materias-tutelado" method="dialog" class="formulario">
        <input type="hidden" name="tutelado_id">
        <p class="modal-nota">Marca las materias que lleva este tutelado para identificar sus tareas más rápido.</p>

        <div class="materias-modal-tools">
            <div class="buscador-wrap">
                <svg class="buscador-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input type="search" id="f-modal-materias" placeholder="Buscar materia..." autocomplete="off">
            </div>
            <div class="materias-acciones-rapidas">
                <button type="button" class="btn-sec btn-sm" data-preset-modal="primaria">Primaria Bolivia</button>
                <button type="button" class="btn-sec btn-sm" data-preset-modal="secundaria">Secundaria Bolivia</button>
                <button type="button" class="btn-sec btn-sm" data-preset-modal="todas">Todas</button>
                <button type="button" class="btn-link" data-preset-modal="ninguna">Ninguna</button>
            </div>
        </div>

        <div class="lista-checks-materias" id="modal-lista-materias">
            <?php foreach ($todasMaterias as $m): ?>
                <label
                    class="check-materia"
                    data-nombre="<?= s(mb_strtolower($m->nombre . ' ' . ($m->nivel_escolar ?? ''))) ?>"
                    data-nivel="<?= s(mb_strtolower((string) $m->nivel_escolar)) ?>"
                    data-base="<?= (int) $m->es_base ?>"
                >
                    <input type="checkbox" name="materias[]" value="<?= (int) $m->id ?>">
                    <span class="materia-tag" data-color="<?= s($m->color) ?>">
                        <i class="materia-dot" aria-hidden="true"></i>
                        <span><?= s($m->nombre) ?></span>
                    </span>
                    <small class="mat-sub"><?= (int) $m->es_base === 1 ? s($m->nivel_escolar) : 'Extra' ?></small>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="acciones-modal">
            <a href="/materias" class="btn-link">+ Crear materia extra</a>
            <button type="button" class="btn-sec" data-act="cerrar">Cancelar</button>
            <button type="submit" class="btn-prim">Guardar materias</button>
        </div>
    </form>
</dialog>

<?php
$script = vite_script('src/js/tutelados.js');
include_once __DIR__ . '/../templates/footer-panel.php';
