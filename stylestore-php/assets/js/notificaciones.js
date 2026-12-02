/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */

// Envuelvo las notificaciones con SweetAlert2 y Toastify.
// En este proyecto nunca uso el alert() del navegador.

// Mensaje corto de exito, tipo toast en la esquina
function notificarExito(mensaje) {
  Toastify({
    text: mensaje,
    duration: 3000,
    gravity: 'top',
    position: 'right',
    style: { background: '#C43670' },
  }).showToast();
}

// Mensaje corto de error, tipo toast en la esquina
function notificarError(mensaje) {
  Toastify({
    text: mensaje,
    duration: 4000,
    gravity: 'top',
    position: 'right',
    style: { background: '#A0273A' },
  }).showToast();
}

// Alerta de error con detalle, en una ventana central
function alertaError(mensaje) {
  Swal.fire({ icon: 'error', title: 'Error', text: mensaje, confirmButtonColor: '#C43670' });
}

// Alerta de exito, en una ventana central
function alertaExito(mensaje) {
  Swal.fire({ icon: 'success', title: 'Listo', text: mensaje, confirmButtonColor: '#C43670' });
}

// Muestro un dialogo de confirmacion y devuelvo una promesa que resuelve true o false.
async function confirmar(mensaje, titulo = '¿Está seguro?') {
  const r = await Swal.fire({
    title: titulo,
    text: mensaje,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#C43670',
    cancelButtonColor: '#9C6080',
    confirmButtonText: 'Sí, continuar',
    cancelButtonText: 'Cancelar',
  });
  return r.isConfirmed;
}

// Pido un texto al usuario (por ejemplo el motivo de anulacion) y devuelvo lo que escribio, o null si cancela.
async function pedirTexto(titulo, placeholder = '') {
  const r = await Swal.fire({
    title: titulo,
    input: 'textarea',
    inputPlaceholder: placeholder,
    showCancelButton: true,
    confirmButtonColor: '#C43670',
    cancelButtonColor: '#9C6080',
    confirmButtonText: 'Aceptar',
    cancelButtonText: 'Cancelar',
  });
  return r.isConfirmed ? r.value : null;
}
