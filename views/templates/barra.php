<?php
$nombreBarra = trim((string) ($_SESSION['nombre'] ?? ''));
$rolBarra = $_SESSION['rol'] ?? '';
$rolEtiqueta = ['tutor' => 'Tutor', 'personal' => 'Personal'][$rolBarra] ?? 'Alumno';
$inicialesBarra = '';
foreach (preg_split('/\s+/u', $nombreBarra, -1, PREG_SPLIT_NO_EMPTY) as $parte) {
    $inicialesBarra .= mb_strtoupper(mb_substr($parte, 0, 1));
    if (mb_strlen($inicialesBarra) >= 2) break;
}
if ($inicialesBarra === '') $inicialesBarra = 'U';

$rutaNueva = $rolBarra === 'tutor' ? '/crear-tarea' : ($rolBarra === 'personal' ? '/personal/nueva' : '');
$mostrarCtaNueva = $rutaNueva !== '' && ($titulo ?? '') !== 'Nueva tarea';
?>
<div class="barra-mobile">
    <div class="barra-mobile-izq">
        <button type="button" id="mobile-menu" class="icono-btn" aria-label="Abrir menú" aria-expanded="false" aria-controls="sidebar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1>ClaudeTask</h1>
    </div>
    <?php if ($mostrarCtaNueva): ?>
        <a href="<?= $rutaNueva ?>" class="barra-mobile-cta" aria-label="Nueva tarea">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            <span>Nueva</span>
        </a>
    <?php endif; ?>
</div>

<header class="barra">
    <div class="barra-usuario">
        <span class="avatar-usuario" aria-hidden="true"><?= s($inicialesBarra) ?></span>
        <p>Hola, <span><?= s($nombreBarra) ?></span>
            <small class="rol"><?= $rolEtiqueta ?></small>
        </p>
    </div>
    <div class="barra-acciones">
        <?php if ($mostrarCtaNueva): ?>
            <a href="<?= $rutaNueva ?>" class="btn-barra-nueva">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <span>Nueva tarea</span>
            </a>
        <?php endif; ?>
        <a href="/logout" class="cerrar-sesion">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Cerrar Sesión</span>
        </a>
    </div>
</header>
