<?php include_once __DIR__ . '/../templates/header-panel.php' ?>

<div class="contenedor-sm">
    <?php if (!$tutelados): ?>
        <div class="estado-vacio">
            <span class="vacio-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <h4>Primero crea un tutelado</h4>
            <p>Para asignar tareas necesitas tener al menos un tutelado vinculado a tu cuenta.</p>
            <div class="vacio-acc">
                <a href="/tutelados" class="btn-prim">Ir a Tutelados</a>
            </div>
        </div>
    <?php else: ?>
    <div class="card-form">
        <form id="form-tarea" class="formulario" novalidate>
            <div class="campo">
                <label for="tutelado_id">Para</label>
                <select id="tutelado_id" name="tutelado_id" required>
                    <?php foreach ($tutelados as $al): ?>
                        <option value="<?= (int) $al->id ?>"><?= s($al->nombre) ?> (<?= s($al->alias) ?>)<?= $al->curso ? ' · ' . s($al->curso) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label for="titulo">Título</label>
                <input type="text" id="titulo" name="titulo" placeholder="Ej. Ejercicios de fracciones" required>
            </div>
            <div class="campo">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="3" placeholder="Instrucciones o detalles opcionales"></textarea>
            </div>
            <div class="campo">
                <label for="fecha_limite">Fecha límite</label>
                <input type="date" id="fecha_limite" name="fecha_limite">
            </div>
            <div class="campo">
                <label>Partes</label>
                <div id="partes"></div>
                <button type="button" class="btn-sec btn-sm" id="add-parte">+ Añadir parte</button>
                <small class="nota">Consejo: pulsa Enter dentro de una parte para añadir otra rápido.</small>
            </div>
            <div id="msg" class="alerta" hidden></div>
            <input type="submit" class="boton" value="Crear tarea">
        </form>
    </div>
    <?php endif; ?>
</div>

<?php
$script = vite_script('src/js/nueva-tarea.js');
include_once __DIR__ . '/../templates/footer-panel.php';
