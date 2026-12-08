<?php
/**
 * Panel unificado de filtros, búsqueda y resumen de resultados.
 * Variables esperadas:
 *   $chipsEstado: array de ['id' => string, 'label' => string, 'desc' => ?string]
 *   $tuteladosFiltro: ?array (solo para vista del tutor)
 *   $materiasFiltro: ?array (para vista del tutor y del tutelado)
 */
$conTutelado = isset($tuteladosFiltro) && is_array($tuteladosFiltro);
$conMateria = isset($materiasFiltro) && is_array($materiasFiltro);
?>
<section class="panel-filtros" aria-label="Filtros de tareas">
    <div class="filtros-fila-sup<?= $conTutelado ? ' con-tutelado' : '' ?><?= $conMateria ? ' con-materia' : '' ?>">
        <div class="filtro-campo">
            <label for="f-buscar">Buscar</label>
            <div class="buscador-wrap">
                <svg class="buscador-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input type="search" id="f-buscar" placeholder="Título, materia, descripción o parte..." autocomplete="off">
                <button type="button" id="f-buscar-limpiar" class="btn-limpiar-busq" aria-label="Limpiar búsqueda" hidden>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <?php if ($conTutelado): ?>
            <div class="filtro-campo">
                <label for="f-tutelado">Tutelado</label>
                <div class="select-wrap con-icono">
                    <svg class="select-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <select id="f-tutelado">
                        <option value="">Todos los tutelados</option>
                        <?php foreach ($tuteladosFiltro as $al): ?>
                            <option value="<?= (int) $al->id ?>"><?= s($al->nombre) ?> (<?= s($al->alias) ?>)<?= $al->curso ? ' · ' . s($al->curso) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($conMateria): ?>
            <div class="filtro-campo">
                <label for="f-materia">Materia</label>
                <div class="select-wrap con-icono">
                    <svg class="select-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <select id="f-materia">
                        <option value="">Todas las materias</option>
                        <?php foreach ($materiasFiltro as $mat): ?>
                            <option value="<?= (int) $mat->id ?>"><?= s($mat->nombre) ?></option>
                        <?php endforeach; ?>
                        <option value="sin">Sin materia</option>
                    </select>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="filtros-fila-inf">
        <div class="filtro-campo filtro-estado-wrap">
            <span class="etiqueta-filtro" id="f-estado-lbl">Estado</span>
            <div class="chips-filtro" id="f-estado" role="radiogroup" aria-labelledby="f-estado-lbl">
                <?php foreach ($chipsEstado as $chip): ?>
                    <button
                        type="button"
                        class="chip-f"
                        role="radio"
                        aria-checked="false"
                        data-estado="<?= s($chip['id']) ?>"
                        <?= !empty($chip['desc']) ? 'title="' . s($chip['desc']) . '" data-desc="' . s($chip['desc']) . '"' : '' ?>
                    >
                        <span><?= s($chip['label']) ?></span>
                        <b data-n="<?= s($chip['id']) ?>">0</b>
                    </button>
                <?php endforeach; ?>
            </div>
            <p id="f-estado-ayuda" class="estado-ayuda" aria-live="polite" hidden></p>
        </div>
    </div>
</section>

<div class="barra-resultados">
    <div class="resumen-izq">
        <p id="f-resumen" class="resumen-texto">Cargando tareas...</p>
        <button type="button" id="f-limpiar" class="btn-limpiar-filtros" hidden>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
            <span>Limpiar filtros</span>
        </button>
    </div>
    <button type="button" id="btn-expandir-todo" class="btn-expandir" data-expandido="0" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
        <span>Expandir todo</span>
    </button>
</div>
