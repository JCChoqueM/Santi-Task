<div class="contenedor auth-pagina reestablecer">
    <?php include_once __DIR__ . '/../templates/nombre-sitio.php'; ?>
    <div class="contenedor-sm auth-card">
        <p class="descripcion-pagina">Coloca tu nueva contraseña</p>
        <?php include_once __DIR__ . '/../templates/alertas.php'; ?>

        <?php if ($mostrar) { ?>
            <form method="POST" class="formulario">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <div class="campo-pass">
                        <input type="password" id="password" placeholder="Tu nueva contraseña" name="password" autocomplete="new-password">
                        <button type="button" class="btn-ver-pass" aria-label="Ver contraseña" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <input type="submit" class="boton" value="Guardar Contraseña">
            </form>
        <?php } ?>

        <div class="acciones">
            <a href="/crear">¿Aún no tienes una cuenta? Crear una</a>
            <a href="/olvide">¿Olvidaste tu contraseña?</a>
        </div>
    </div>
</div>
<?php $script = vite_script('src/js/app.js'); ?>
