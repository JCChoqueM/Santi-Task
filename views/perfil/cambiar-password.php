<?php include_once __DIR__ . '/../templates/header-panel.php' ?>
<div class="contenedor-sm">
   <?php include_once __DIR__ . '/../templates/alertas.php'; ?>
   <a href="/perfil" class="enlace">← Volver a Perfil</a>

   <div class="card-form">
      <form class="formulario" method="POST" action="/cambiar-password">
         <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
         <?php
         /** @var \Model\Tutor|\Model\Tutelado $usuario */
         ?>
         <div class="campo">
            <label for="password_actual">Contraseña actual</label>
            <div class="campo-pass">
               <input
                  type="password"
                  id="password_actual"
                  name="password_actual"
                  placeholder="Tu contraseña actual"
                  autocomplete="current-password"
               >
               <button type="button" class="btn-ver-pass" aria-label="Ver contraseña" aria-pressed="false">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
               </button>
            </div>
         </div>

         <div class="campo">
            <label for="password_nuevo">Contraseña nueva</label>
            <div class="campo-pass">
               <input
                  type="password"
                  id="password_nuevo"
                  name="password_nuevo"
                  placeholder="Tu contraseña nueva"
                  autocomplete="new-password"
               >
               <button type="button" class="btn-ver-pass" aria-label="Ver contraseña" aria-pressed="false">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
               </button>
            </div>
         </div>

         <input type="submit" class="boton" value="Guardar Cambios">
      </form>
   </div>
</div>
<?php include_once __DIR__ . '/../templates/footer-panel.php' ?>
