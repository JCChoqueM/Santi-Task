<?php include_once __DIR__ . '/../templates/header-panel.php' ?>

<div class="contenedor-sm">
    <div class="card-form">
        <form id="form-tarea" class="formulario" novalidate>
            <div class="campo">
                <label for="titulo">Título</label>
                <input type="text" id="titulo" name="titulo" placeholder="Ej. Preparar el examen" required>
            </div>
            <div class="campo">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="3" placeholder="Notas (opcional)"></textarea>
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
</div>

<?php
$script = vite_script('src/js/personal-nueva.js');
include_once __DIR__ . '/../templates/footer-panel.php';
