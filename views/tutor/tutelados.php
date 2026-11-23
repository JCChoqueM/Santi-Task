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
                            <strong><?= s($inv->tutelado_nombre) ?></strong> <small><?= s($inv->tutelado_alias) ?></small>
                            <?php if ($inv->tipo === 'relevo'): ?>y te propone como nuevo responsable<?php endif; ?>
                        </span>
                        <button type="button" class="btn-prim" data-act="responder" data-aceptar="1">Aceptar</button>
                        <button type="button" class="btn-sec" data-act="responder" data-aceptar="0">Rechazar</button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <form id="form-tutelado" class="formulario tarjeta" novalidate>
        <h3>Nuevo tutelado</h3>
        <div class="campo"><label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" placeholder="Nombre del alumno"></div>
        <div class="campo"><label for="curso">Curso (opcional)</label>
            <input type="text" id="curso" name="curso" placeholder="Ej. 3A"></div>
        <div class="campo"><label for="password">Contraseña</label>
            <input type="text" id="password" name="password" placeholder="Mínimo 6 caracteres"></div>
        <div id="msg" class="alerta" hidden></div>
        <input type="submit" class="boton" value="Crear tutelado">
    </form>

    <div id="creado" class="tarjeta aviso" hidden>
        <h3>Entrégale estos datos al alumno</h3>
        <p>Alias: <strong id="c-alias"></strong></p>
        <p>Contraseña: <strong id="c-pass"></strong></p>
        <p class="nota">Solo se muestran ahora. Anótalos antes de salir.</p>
    </div>

    <h3 class="subtitulo">Mis tutelados</h3>
    <?php if (!$lista): ?>
        <p class="vacio">Todavía no tienes tutelados.</p>
    <?php endif; ?>

    <?php foreach ($lista as $fila): $al = $fila['alumno']; ?>
        <article class="tarjeta" data-id="<?= (int) $al->id ?>">
            <header>
                <h4><?= s($al->nombre) ?> <small><?= s($al->curso ?? '') ?></small></h4>
                <p>Alias: <strong><?= s($al->alias) ?></strong></p>
            </header>

            <p class="etiqueta">Tutores</p>
            <ul class="tutores">
                <?php foreach ($fila['tutores'] as $tu):
                    $esYo = (int) $tu->id === (int) $_SESSION['id'];
                    $esResp = (int) $tu->id === (int) $al->creado_por; ?>
                    <li data-tutor="<?= (int) $tu->id ?>" data-nombre="<?= s($tu->nombre) ?>">
                        <?= s($tu->nombre) ?> <small><?= s($tu->email) ?></small>
                        <?php if ($esResp): ?><span class="chip">responsable</span><?php endif; ?>

                        <?php if ($fila['soyResponsable'] && !$esYo): ?>
                            <button type="button" class="btn-link" data-act="hacer-responsable">Hacer responsable</button>
                            <button type="button" class="btn-link" data-act="desvincular">Quitar</button>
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
                            <?= s($inv->tutor_nombre) ?> <small><?= s($inv->tutor_email) ?></small>
                            <span class="chip">
                                <?= $inv->tipo === 'vinculo' ? 'invitado como tutor' : 'propuesto como responsable' ?>
                            </span>
                            <?php if ($fila['soyResponsable'] || (int) $inv->invitado_por === (int) $_SESSION['id']): ?>
                                <button type="button" class="btn-link" data-act="cancelar-invitacion">Cancelar</button>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="acciones-tarjeta">
                <button type="button" class="btn-sec" data-act="vincular">Vincular tutor</button>
                <button type="button" class="btn-sec" data-act="reset">Restablecer contraseña</button>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<!-- El responsable que sale elige a quién deja en su lugar -->
<dialog id="dlg-relevo" class="modal-dialogo">
    <form id="form-relevo" method="dialog" class="formulario">
        <h3>¿Quién será el nuevo responsable?</h3>
        <p>Vas a salir de <strong id="relevo-alumno"></strong>. El tutor que elijas debe aceptar;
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

<?php
$script = vite_script('src/js/tutelados.js');
include_once __DIR__ . '/../templates/footer-panel.php';
