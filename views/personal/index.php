<?php include_once __DIR__ . '/../templates/header-panel.php' ?>

<div class="contenedor-md">
    <div class="filtros-tutor">
        <div class="campo">
            <span class="etiqueta-filtro" id="f-estado-lbl">Estado</span>
            <div class="chips-filtro" id="f-estado" role="radiogroup" aria-labelledby="f-estado-lbl">
                <button type="button" class="chip-f" role="radio" aria-checked="false" data-estado="pendientes">Pendientes <b data-n="pendientes">0</b></button>
                <button type="button" class="chip-f" role="radio" aria-checked="false" data-estado="completas">Completadas <b data-n="completas">0</b></button>
                <button type="button" class="chip-f" role="radio" aria-checked="false" data-estado="todas">Todas <b data-n="todas">0</b></button>
            </div>
        </div>
    </div>

    <div id="tareas" class="lista-tareas" aria-live="polite"></div>
</div>

<?php
$script = vite_script('src/js/personal.js');
include_once __DIR__ . '/../templates/footer-panel.php';
