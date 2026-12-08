<?php include_once __DIR__ . '/../templates/header-panel.php' ?>
<div class="contenedor-sm">
   <?php include_once __DIR__ . '/../templates/alertas.php'; ?>

   <a href="/cambiar-password" class="enlace">Cambiar contraseña →</a>

   <div class="card-form">
      <form class="formulario" method="POST" action="/perfil">
         <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

         <div class="campo">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" value="<?= s($usuario->nombre) ?>" placeholder="Tu Nombre">
         </div>

         <?php if ($esTutor): ?>
         <div class="campo">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= s($usuario->email ?? '') ?>" placeholder="Tu email">
         </div>
         <?php else: ?>
         <div class="campo">
            <label for="alias-perfil">Alias</label>
            <input type="text" id="alias-perfil" value="<?= s($usuario->alias) ?>" disabled>
            <small class="nota">Tu alias es único y lo administra tu tutor.</small>
         </div>
         <?php endif; ?>

         <input type="submit" class="boton" value="Guardar Cambios">
      </form>
   </div>
</div>
<?php include_once __DIR__ . '/../templates/footer-panel.php' ?>
