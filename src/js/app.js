const mobileMenu = document.querySelector('#mobile-menu');
const cerrarMenuBtn = document.querySelector('#cerrar-menu');
const sidebar = document.querySelector('.sidebar');
const backdrop = document.querySelector('#sidebar-backdrop');

function abrirMenu() {
  if (!sidebar) return;
  sidebar.classList.add('mostrar');
  backdrop?.classList.add('mostrar');
  document.body.classList.add('menu-abierto');
  mobileMenu?.setAttribute('aria-expanded', 'true');
}

function cerrarMenu() {
  if (!sidebar) return;
  sidebar.classList.remove('mostrar');
  backdrop?.classList.remove('mostrar');
  document.body.classList.remove('menu-abierto');
  mobileMenu?.setAttribute('aria-expanded', 'false');
}

if (mobileMenu) {
  mobileMenu.addEventListener('click', abrirMenu);
}
if (cerrarMenuBtn) {
  cerrarMenuBtn.addEventListener('click', cerrarMenu);
}
if (backdrop) {
  backdrop.addEventListener('click', cerrarMenu);
}
sidebar?.querySelectorAll('.sidebar-nav a').forEach((enlace) => {
  enlace.addEventListener('click', cerrarMenu);
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && sidebar?.classList.contains('mostrar')) {
    cerrarMenu();
  }
});

window.addEventListener('resize', () => {
  if (window.innerWidth >= 768) {
    cerrarMenu();
  }
});

// Mostrar / ocultar contraseñas en cualquier formulario que tenga .btn-ver-pass
document.addEventListener('click', (e) => {
  const btn = e.target.closest('.btn-ver-pass');
  if (!btn) return;
  const input = btn.closest('.campo-pass')?.querySelector('input');
  if (!input) return;
  const ver = input.type === 'password';
  input.type = ver ? 'text' : 'password';
  btn.setAttribute('aria-pressed', String(ver));
  btn.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Ver contraseña');
});
