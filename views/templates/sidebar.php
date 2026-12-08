<?php
$rol = $_SESSION['rol'] ?? '';
$esTutorSidebar = $rol === 'tutor';
$esPersonal = $rol === 'personal';
// Invitaciones sin responder: se avisan junto a «Tutelados»
$invPendientes = $esTutorSidebar ? \Model\Invitacion::contarRecibidas((int) $_SESSION['id']) : 0;
$homeHref = $esTutorSidebar ? '/dashboard' : ($esPersonal ? '/personal' : '/mis-tareas');
?>
<aside class="sidebar" id="sidebar" aria-label="Navegación principal">
    <div class="contenedor-sidebar">
        <a href="<?= $homeHref ?>" class="marca-sidebar">
            <span class="marca-logo" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            </span>
            <span class="marca-texto">SchoolTask</span>
        </a>
        <div class="cerrar-menu">
            <button type="button" id="cerrar-menu" class="icono-btn" aria-label="Cerrar menú">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($esTutorSidebar): ?>
            <a class="<?= ($titulo === 'Tareas') ? 'activo' : '' ?>" href="/dashboard">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 10h8M8 14h5"/></svg>
                <span>Tareas</span>
            </a>
            <a class="<?= ($titulo === 'Nueva tarea') ? 'activo' : '' ?>" href="/crear-tarea">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
                <span>Nueva tarea</span>
            </a>
            <a class="<?= ($titulo === 'Tutelados') ? 'activo' : '' ?>" href="/tutelados">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Tutelados</span>
                <?php if ($invPendientes): ?>
                    <span class="insignia-num" title="Invitaciones pendientes"><?= $invPendientes ?></span>
                <?php endif; ?>
            </a>
            <a class="<?= ($titulo === 'Materias') ? 'activo' : '' ?>" href="/materias">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                <span>Materias</span>
            </a>
        <?php elseif ($esPersonal): ?>
            <a class="<?= ($titulo === 'Mis tareas') ? 'activo' : '' ?>" href="/personal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                <span>Mis tareas</span>
            </a>
            <a class="<?= ($titulo === 'Nueva tarea') ? 'activo' : '' ?>" href="/personal/nueva">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
                <span>Nueva tarea</span>
            </a>
            <a class="<?= ($titulo === 'Materias') ? 'activo' : '' ?>" href="/materias">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                <span>Materias</span>
            </a>
        <?php else: ?>
            <a class="<?= ($titulo === 'Mis tareas') ? 'activo' : '' ?>" href="/mis-tareas">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                <span>Mis tareas</span>
            </a>
        <?php endif; ?>
        <a class="<?= ($titulo === 'Perfil' || $titulo === 'Cambiar Password') ? 'activo' : '' ?>" href="/perfil">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Perfil</span>
        </a>
    </nav>

    <div class="cerrar-sesion-mobile">
        <a href="/logout" class="cerrar-sesion">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Cerrar Sesión</span>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>
