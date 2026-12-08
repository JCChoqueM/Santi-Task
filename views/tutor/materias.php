<?php
$rutaTareasBase = !empty($esPersonal) ? '/personal' : '/dashboard';
include_once __DIR__ . '/../templates/header-panel.php';
?>

<div class="contenedor-md" id="panel-materias" data-tareas-url="<?= s($rutaTareasBase) ?>" data-personal="<?= !empty($esPersonal) ? '1' : '0' ?>">
    <?php if (empty($esquemaListo)): ?>
        <div class="tarjeta aviso">
            <h3>Falta actualizar la base de datos</h3>
            <p>Las tablas de materias aún no existen en tu base de datos actual. Ejecuta en la terminal del proyecto:</p>
            <p><code>bash docker/migrar-materias.sh</code></p>
            <p class="nota">Es seguro repetirlo y hace un respaldo previo automático antes de agregar las tablas y las materias de Bolivia.</p>
        </div>
    <?php endif; ?>

    <details class="tarjeta" id="det-nueva-materia">
        <summary class="cab">
            <div class="cab-titulo">
                <h4>+ Añadir materia extra</h4>
                <p class="meta">Crea materias adicionales (ej. Robótica, Aymara, Apoyo escolar) y dales un color personal.</p>
            </div>
        </summary>
        <form id="form-materia" class="formulario" novalidate>
            <div class="materia-form-grid">
                <div class="campo">
                    <label for="m-nombre">Nombre de la materia</label>
                    <input type="text" id="m-nombre" name="nombre" maxlength="100" placeholder="Ej. Robótica o Aymara" required>
                </div>
                <div class="campo">
                    <label for="m-nivel">Nivel escolar</label>
                    <select id="m-nivel" name="nivel_escolar">
                        <?php foreach ($niveles as $niv): ?>
                            <option value="<?= s($niv) ?>" <?= $niv === 'Extra / Personal' ? 'selected' : '' ?>><?= s($niv) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="campo">
                <label for="m-color">Color personal</label>
                <div class="color-selector">
                    <div class="color-swatches" role="group" aria-label="Colores sugeridos">
                        <?php foreach ($coloresSugeridos as $idx => $hex): ?>
                            <button
                                type="button"
                                class="color-swatch<?= $idx === 0 ? ' activo' : '' ?>"
                                data-color="<?= s($hex) ?>"
                                data-swatch="<?= s($hex) ?>"
                                aria-label="Elegir color <?= s($hex) ?>"
                                aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>"
                            ></button>
                        <?php endforeach; ?>
                    </div>
                    <label class="color-picker-wrap" for="m-color">
                        <input type="color" id="m-color" name="color" value="#4f46e5">
                        <span>Personalizado</span>
                    </label>
                    <span class="materia-tag materia-preview" id="m-preview" data-color="#4f46e5">
                        <i class="materia-dot" aria-hidden="true"></i>
                        <span id="m-preview-txt">Vista previa</span>
                    </span>
                </div>
            </div>

            <div id="msg-materia" class="alerta" hidden></div>
            <input type="submit" class="boton" value="Guardar materia extra">
        </form>
    </details>

    <section class="bloque-materias" aria-labelledby="tit-extras">
        <div class="cab-seccion-materias">
            <div>
                <h3 id="tit-extras" class="subtitulo">Mis materias extra (<span id="n-extras"><?= count($materiasExtra) ?></span>)</h3>
                <p class="nota">Materias personalizadas que creaste con tus propios colores.</p>
            </div>
        </div>

        <div id="lista-materias-extra" class="grid-materias">
            <?php foreach ($materiasExtra as $m):
                $tutN = $stats['tutelados'][(int) $m->id] ?? 0;
                $tarN = $stats['tareas'][(int) $m->id] ?? 0;
            ?>
                <article class="tarjeta materia-card" data-materia-id="<?= (int) $m->id ?>" data-color="<?= s($m->color) ?>">
                    <div class="materia-card-top">
                        <span class="materia-tag" data-color="<?= s($m->color) ?>">
                            <i class="materia-dot" aria-hidden="true"></i>
                            <span class="materia-nombre-txt"><?= s($m->nombre) ?></span>
                        </span>
                        <span class="chip"><?= s($m->nivel_escolar ?: 'Extra / Personal') ?></span>
                    </div>
                    <p class="materia-uso">
                        <?php if (empty($esPersonal)): ?>
                            <span><?= $tutN ?> <?= $tutN === 1 ? 'tutelado' : 'tutelados' ?></span>
                            <span aria-hidden="true">·</span>
                        <?php endif; ?>
                        <span><?= $tarN ?> <?= $tarN === 1 ? 'tarea' : 'tareas' ?></span>
                    </p>
                    <div class="materia-acciones">
                        <a href="<?= s($rutaTareasBase) ?>?materia=<?= (int) $m->id ?>" class="btn-link">Ver tareas</a>
                        <button type="button" class="btn-link" data-act="editar-materia">Editar</button>
                        <button type="button" class="btn-link peligro" data-act="eliminar-materia">Eliminar</button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p id="extras-vacio" class="vacio" <?= $materiasExtra ? 'hidden' : '' ?>>Todavía no añadiste materias extra. Usa «+ Añadir materia extra» para crear una con tu color personal.</p>
    </section>

    <section class="bloque-materias" aria-labelledby="tit-base">
        <div class="cab-seccion-materias">
            <div>
                <h3 id="tit-base" class="subtitulo">Materias de colegios y escuelas de Bolivia (<?= count($materiasBase) ?>)</h3>
                <p class="nota">Currículo oficial de Primaria y Secundaria, cada una con su color representativo.</p>
            </div>
            <div class="materias-herramientas">
                <div class="buscador-wrap buscador-materias">
                    <svg class="buscador-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                    <input type="search" id="f-materias" placeholder="Buscar materia o campo..." autocomplete="off">
                </div>
                <div class="chips-filtro chips-nivel" id="f-nivel-materia" role="radiogroup" aria-label="Filtrar por nivel escolar">
                    <button type="button" class="chip-f activo" role="radio" aria-checked="true" data-nivel="todas">Todas</button>
                    <button type="button" class="chip-f" role="radio" aria-checked="false" data-nivel="primaria">Primaria</button>
                    <button type="button" class="chip-f" role="radio" aria-checked="false" data-nivel="secundaria">Secundaria</button>
                </div>
            </div>
        </div>

        <div id="lista-materias-base" class="grid-materias">
            <?php foreach ($materiasBase as $m):
                $tutN = $stats['tutelados'][(int) $m->id] ?? 0;
                $tarN = $stats['tareas'][(int) $m->id] ?? 0;
                $nivLow = mb_strtolower((string) $m->nivel_escolar);
            ?>
                <article
                    class="tarjeta materia-card materia-base"
                    data-materia-id="<?= (int) $m->id ?>"
                    data-color="<?= s($m->color) ?>"
                    data-filtro="<?= s(mb_strtolower($m->nombre . ' ' . $m->campo . ' ' . $m->nivel_escolar)) ?>"
                    data-nivel="<?= s($nivLow) ?>"
                >
                    <div class="materia-card-top">
                        <span class="materia-tag" data-color="<?= s($m->color) ?>">
                            <i class="materia-dot" aria-hidden="true"></i>
                            <span><?= s($m->nombre) ?></span>
                        </span>
                        <span class="chip"><?= s($m->nivel_escolar) ?></span>
                    </div>
                    <?php if ($m->campo): ?>
                        <p class="materia-campo"><?= s($m->campo) ?></p>
                    <?php endif; ?>
                    <p class="materia-uso">
                        <?php if (empty($esPersonal)): ?>
                            <span><?= $tutN ?> <?= $tutN === 1 ? 'tutelado' : 'tutelados' ?></span>
                            <span aria-hidden="true">·</span>
                        <?php endif; ?>
                        <span><?= $tarN ?> <?= $tarN === 1 ? 'tarea' : 'tareas' ?></span>
                    </p>
                    <div class="materia-acciones">
                        <a href="<?= s($rutaTareasBase) ?>?materia=<?= (int) $m->id ?>" class="btn-link">Ver tareas</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p id="base-sin-match" class="vacio" hidden>No hay materias que coincidan con tu búsqueda.</p>
    </section>
</div>

<!-- Editar materia extra -->
<dialog id="dlg-editar-materia" class="modal-dialogo">
    <div class="modal-cab">
        <h3>Editar materia extra</h3>
        <button type="button" class="btn-cerrar-modal" data-act="cerrar" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <form id="form-editar-materia" method="dialog" class="formulario">
        <input type="hidden" name="id">
        <div class="campo">
            <label for="ed-m-nombre">Nombre de la materia</label>
            <input type="text" id="ed-m-nombre" name="nombre" maxlength="100" required>
        </div>
        <div class="campo">
            <label for="ed-m-nivel">Nivel escolar</label>
            <select id="ed-m-nivel" name="nivel_escolar">
                <?php foreach ($niveles as $niv): ?>
                    <option value="<?= s($niv) ?>"><?= s($niv) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="ed-m-color">Color personal</label>
            <div class="color-selector">
                <div class="color-swatches" role="group" aria-label="Colores sugeridos">
                    <?php foreach ($coloresSugeridos as $hex): ?>
                        <button
                            type="button"
                            class="color-swatch"
                            data-color="<?= s($hex) ?>"
                            data-swatch="<?= s($hex) ?>"
                            aria-label="Elegir color <?= s($hex) ?>"
                            aria-pressed="false"
                        ></button>
                    <?php endforeach; ?>
                </div>
                <label class="color-picker-wrap" for="ed-m-color">
                    <input type="color" id="ed-m-color" name="color" value="#4f46e5">
                    <span>Personalizado</span>
                </label>
                <span class="materia-tag materia-preview" id="ed-m-preview" data-color="#4f46e5">
                    <i class="materia-dot" aria-hidden="true"></i>
                    <span id="ed-m-preview-txt">Vista previa</span>
                </span>
            </div>
        </div>
        <div class="acciones-modal">
            <button type="button" class="btn-sec" data-act="cerrar">Cancelar</button>
            <button type="submit" class="btn-prim">Guardar cambios</button>
        </div>
    </form>
</dialog>

<?php
$script = vite_script('src/js/materias.js');
include_once __DIR__ . '/../templates/footer-panel.php';
