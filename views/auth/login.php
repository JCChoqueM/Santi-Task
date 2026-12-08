<div class="contenedor auth-pagina login">
    <?php include_once __DIR__ . '/../templates/nombre-sitio.php'; ?>
    <div class="contenedor-sm auth-card">
        <p class="descripcion-pagina">Iniciar Sesión</p>
        <?php include_once __DIR__ . '/../templates/alertas.php'; ?>

        <form action="/" method="POST" class="formulario" novalidate>
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

            <div class="campo">
                <label for="email">Correo o alias</label>
                <input
                    type="text"
                    id="email"
                    placeholder="Tu correo o tu alias"
                    name="email"
                    autocomplete="username">
            </div>

            <div class="campo">
                <label for="password">Contraseña</label>
                <div class="campo-pass">
                    <input
                        type="password"
                        id="password"
                        placeholder="Tu contraseña"
                        name="password"
                        autocomplete="current-password">
                    <button type="button" class="btn-ver-pass" aria-label="Ver contraseña" aria-pressed="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <input type="submit" class="boton" value="Iniciar Sesión">
        </form>

        <div class="acciones">
            <a href="/crear">¿Aún no tienes una cuenta? Crear una</a>
            <a href="/olvide">¿Olvidaste tu contraseña?</a>
        </div>
    </div>
</div>
<?php $script = vite_script('src/js/app.js'); ?>
