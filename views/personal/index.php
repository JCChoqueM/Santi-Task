<?php include_once __DIR__ . '/../templates/header-panel.php' ?>

<div class="contenedor-md">
    <?php
    $tuteladosFiltro = null;
    $chipsEstado = [
        [
            'id' => 'pendientes',
            'label' => 'Pendientes',
            'desc' => 'Tareas personales con partes que aún te faltan por completar.',
        ],
        [
            'id' => 'completas',
            'label' => 'Completadas',
            'desc' => 'Tareas personales con todas sus partes completadas.',
        ],
        [
            'id' => 'todas',
            'label' => 'Todas',
            'desc' => 'Muestra todas tus tareas personales.',
        ],
    ];
    include __DIR__ . '/../templates/filtros-tareas.php';
    ?>

    <div id="tareas" class="lista-tareas" aria-live="polite"></div>
</div>

<?php
$script = vite_script('src/js/personal.js');
include_once __DIR__ . '/../templates/footer-panel.php';
