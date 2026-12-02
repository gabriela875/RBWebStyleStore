/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */

// Valido en el CLIENTE. Repito aqui las mismas reglas que tengo en el servidor en includes/validaciones.php.

// Acepto solo letras (con tildes y ñ) y espacios
function esSoloLetras(texto) {
  return /^[A-Za-zÁÉÍÓÚáéíóúÑñ ]+$/.test(texto.trim());
}

function esSoloNumeros(texto) {
  return /^[0-9]+$/.test(texto.trim());
}

function esEmailValido(correo) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo.trim());
}

// Reviso que la fecha venga en formato AAAA-MM-DD
function esFechaValida(fecha) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(fecha)) return false;
  const d = new Date(fecha);
  return !isNaN(d.getTime());
}

function esRequerido(valor) {
  return valor !== null && valor !== undefined && String(valor).trim() !== '';
}

// Exijo una longitud minima, que por defecto dejo en 6
function tieneLongitudMinima(texto, min = 6) {
  return texto.trim().length >= min;
}

function esMayorQueCero(valor) {
  return !isNaN(valor) && parseFloat(valor) > 0;
}

// Recorro una lista de reglas [{condicion, mensaje}] y devuelvo el primer error, o null si pasan todas.
function primerError(reglas) {
  for (const r of reglas) {
    if (!r.condicion) return r.mensaje;
  }
  return null;
}

// Filtro el input a solo letras mientras el usuario escribe; lo engancho con oninput
function filtrarSoloLetras(input) {
  input.value = input.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ ]/g, '');
}

// Filtro el input a solo numeros mientras el usuario escribe; lo engancho con oninput
function filtrarSoloNumeros(input) {
  input.value = input.value.replace(/[^0-9]/g, '');
}

// Helper para mis peticiones AJAX: mando los datos como form-urlencoded y espero JSON de vuelta.
async function enviarAccion(url, datos) {
  const cuerpo = new URLSearchParams(datos);
  const resp = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: cuerpo.toString(),
  });
  // Si la sesion expiro el servidor me responde 401, asi que aviso y lo mando de vuelta al login
  if (resp.status === 401) {
    const j = await resp.json().catch(() => ({}));
    alertaError(j.mensaje || 'Sesión expirada');
    setTimeout(() => (window.location.href = '../index.php'), 1500);
    return { ok: false, mensaje: 'Sesión expirada' };
  }
  return resp.json();
}
