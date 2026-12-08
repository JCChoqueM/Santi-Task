<?php
/** @var \Model\Tutor $usuario */
/** @var array $alertas */
?>
<div class="contenedor auth-pagina crear">
    <?php include_once __DIR__ . '/../templates/nombre-sitio.php'; ?>
    <div class="contenedor-sm auth-card">
        <p class="descripcion-pagina">Crea tu cuenta en SchoolTask</p>

        <?php include_once __DIR__ . '/../templates/alertas.php'; ?>

        <form action="/crear" method="POST" class="formulario">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <!-- Nivel: se elige al crear la cuenta y no cambia después -->
            <fieldset class="campo niveles">
                <legend>¿Cómo vas a usar SchoolTask?</legend>
                <label class="nivel-opcion">
                    <input type="radio" name="nivel" value="tutoria" <?= $usuario->nivel === 'tutoria' ? 'checked' : '' ?>>
                    <span><strong>Tutoría</strong><small>Asigno tareas a mis tutelados y reviso su avance.</small></span>
                </label>
                <label class="nivel-opcion">
                    <input type="radio" name="nivel" value="personal" <?= $usuario->nivel === 'personal' ? 'checked' : '' ?>>
                    <span><strong>Personal</strong><small>Organizo mis propias tareas, sin que nadie las revise.</small></span>
                </label>
                <label class="nivel-opcion deshabilitada">
                    <input type="radio" name="nivel" value="docencia" disabled>
                    <span><strong>Docencia</strong><small>Próximamente.</small></span>
                </label>
                <small class="nota-nivel">El nivel no se puede cambiar después.</small>
            </fieldset>

            <div class="campo">
                <label for="nombre">Nombre</label>
                <input
                    type="text"
                    id="nombre"
                    placeholder="Tu Nombre"
                    name="nombre"
                    value="<?= s($usuario->nombre) ?>">
            </div>

            <div class="campo">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    placeholder="Tu Email"
                    name="email"
                    value="<?= s($usuario->email) ?>">
            </div>

            <div class="campo">
                <label for="password">Contraseña</label>
                <div class="campo-pass">
                    <input
                        type="password"
                        id="password"
                        placeholder="Mínimo 6 caracteres"
                        name="password"
                        autocomplete="new-password">
                    <button type="button" class="btn-ver-pass" aria-label="Ver contraseña" aria-pressed="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <div class="campo">
                <label for="password2">Repetir contraseña</label>
                <div class="campo-pass">
                    <input
                        type="password"
                        id="password2"
                        placeholder="Repite tu contraseña"
                        name="password2"
                        autocomplete="new-password">
                    <button type="button" class="btn-ver-pass" aria-label="Ver contraseña" aria-pressed="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <input type="submit" class="boton" value="Crear Cuenta">
        </form>

        <div class="acciones">
            <a href="/">¿Ya tienes una cuenta? Iniciar Sesión</a>
            <a href="/olvide">¿Olvidaste tu contraseña?</a>
        </div>
    </div>
</div>
<?php $script = vite_script('src/js/app.js'); ?>
