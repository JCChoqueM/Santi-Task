<?php
$rol = $_SESSION['rol'] ?? '';
$esTutorSidebar = $rol === 'tutor';
$esPersonal = $rol === 'personal';
// Invitaciones sin responder: se avisan junto a «Tutelados»
$invPendientes = $esTutorSidebar ? \Model\Invitacion::contarRecibidas((int) $_SESSION['id']) : 0;
?>
<aside class="sidebar">
    <div class="contenedor-sidebar">
        <h2>ClaudeTask</h2>
        <div class="cerrar-menu">
            <button type="button" id="cerrar-menu" class="icono-btn" aria-label="Cerrar menú">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>
    <nav class="sidebar-nav">
        <?php if ($esTutorSidebar): ?>
            <a class="<?= ($titulo === 'Tareas') ? 'activo' : '' ?>" href="/dashboard">Tareas</a>
            <a class="<?= ($titulo === 'Nueva tarea') ? 'activo' : '' ?>" href="/crear-tarea">Nueva tarea</a>
            <a class="<?= ($titulo === 'Tutelados') ? 'activo' : '' ?>" href="/tutelados">Tutelados<?php if ($invPendientes): ?> <span class="insignia-num" title="Invitaciones pendientes"><?= $invPendientes ?></span><?php endif; ?></a>
        <?php elseif ($esPersonal): ?>
            <a class="<?= ($titulo === 'Mis tareas') ? 'activo' : '' ?>" href="/personal">Mis tareas</a>
            <a class="<?= ($titulo === 'Nueva tarea') ? 'activo' : '' ?>" href="/personal/nueva">Nueva tarea</a>
        <?php else: ?>
            <a class="<?= ($titulo === 'Mis tareas') ? 'activo' : '' ?>" href="/mis-tareas">Mis tareas</a>
        <?php endif; ?>
        <a class="<?= ($titulo === 'Perfil') ? 'activo' : '' ?>" href="/perfil">Perfil</a>
    </nav>
    <div class="cerrar-sesion-mobile">
        <a href="/logout" class="cerrar-sesion">Cerrar Sesión</a>
    </div>
</aside>
