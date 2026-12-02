# Lista de sentencias DELETE que quedan en el código

En la entrega final se quitó el "Eliminar" de todos los CRUD de tabla (empleados, proveedores,
productos). Ya **no existe ningún `DELETE` de un CRUD de tabla**: las bajas son lógicas
(activar/desactivar, descontinuar, descuento a Inactivo).

Los únicos `DELETE` que permanecen son **internos de un flujo de negocio**, no un borrado de CRUD, y
están justificados:

| Archivo | Línea aprox. | Sentencia | Por qué se queda |
|---------|--------------|-----------|------------------|
| `funciones/ventas.php` | `quitarDetalle()` | `DELETE FROM detalle_venta WHERE id_Detalle_Venta = :d` | Cuando el vendedor **quita un producto de una venta que todavía está pendiente** (antes de completarla). Se libera el stock reservado y se borra esa línea del carrito. No es un CRUD de la tabla: es parte de armar la venta. |
| `funciones/ventas.php` | `anularVenta()` | `DELETE FROM pago WHERE id_Venta = :v` | Al **anular una venta pendiente**, sus pagos parciales quedan sin efecto. La anulación libera el stock y registra el motivo en `anulacion_venta`. La venta no se borra (pasa a estado "Anulada"); solo se descartan los pagos de ese intento. |

Notas:
- Ambos actúan **solo sobre ventas en estado "Pendiente"**. Una venta **Completada es inmutable** y
  no llega a estos DELETE.
- No hay limpieza de tokens vencidos como proceso aparte (el antiguo `DELETE FROM password_reset`
  vivía dentro del "eliminar empleado", que se removió).
