<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Modulo de reportes parametrizables del Administrador.
require_once __DIR__ . '/../includes/proteger.php';
protegerPagina('Administrador');

$tituloPagina = 'Reportes';
$subtituloPagina = 'Elige el tipo de reporte y sus filtros';
$itemActivo = 'reportes';
$base = defined('URL_BASE') ? URL_BASE : '';
require __DIR__ . '/../includes/encabezado.php';
?>

<div class="card">
    <div class="card-titulo">Generar reporte</div>
    <div class="form-grid">
        <div class="form-campo form-grid-full">
            <label class="form-label">Tipo de reporte</label>
            <select id="r-tipo" class="form-select" onchange="pintarFiltros()">
                <option value="ventas_periodo">Ventas por periodo</option>
                <option value="top_productos">Top productos más vendidos</option>
                <option value="top_clientes">Top clientes con más compras</option>
                <option value="ventas_vendedor">Ventas por vendedor (ranking)</option>
                <option value="inventario">Inventario</option>
                <option value="entradas">Entradas de mercancía</option>
                <option value="anulaciones">Anulaciones de ventas</option>
                <option value="ajustes">Ajustes de inventario</option>
                <option value="empleados">Empleados</option>
                <option value="descuentos">Descuentos</option>
            </select>
        </div>
    </div>
    <hr class="separador" />
    <div id="filtros" class="form-grid"></div>
    <div class="btn-grupo">
        <button type="button" class="btn-primario" onclick="generar()">Generar</button>
        <button type="button" class="btn-secundario" id="btn-pdf" onclick="descargar()" disabled>Descargar PDF</button>
    </div>
</div>

<div class="card" id="resultado-card" style="display:none;">
    <div class="card-titulo" id="r-titulo">Resultado</div>
    <p class="pagina-subtitulo" id="r-meta"></p>
    <div class="tabla-contenedor">
        <table class="tabla">
            <thead id="r-thead"></thead>
            <tbody id="r-tbody"></tbody>
        </table>
    </div>
    <div class="recibo-total" id="r-totales" style="text-align:right;margin-top:12px;"></div>
</div>

<!-- jsPDF 1.2.4 + AutoTable 2.3.2 locales -->
<script src="<?= $base ?>/libs/jspdf/jspdf.min.js"></script>
<script src="<?= $base ?>/libs/jspdf/jspdf.plugin.autotable.min.js"></script>
<script src="<?= $base ?>/assets/js/pdf.js"></script>
<script>
const API_R = '<?= $base ?>/api/reportes.php';
let cat = null;              // catalogos para los selectores
let ultimoReporte = null;    // guardo los datos del ultimo reporte para el PDF

function escR(t){ const d=document.createElement('div'); d.textContent=t??''; return d.innerHTML; }
function cop(v){ return '$' + Number(v||0).toLocaleString('es-CO'); }

// Defino, por tipo de reporte, sus columnas (clave y titulo), cuales filtros muestro y como se formatean.
const DEF = {
    ventas_periodo: {
        fecha: true,
        filtros: ['vendedor','cliente','estado_venta','metodo'],
        columnas: [['id_Venta','#'],['Fecha_hora','Fecha'],['Cliente','Cliente'],['Vendedor','Vendedor'],['Total','Total'],['Estado','Estado']],
        money: ['Total'],
        totales: r => 'Ventas: ' + r.length + '  |  Total: ' + cop(r.reduce((s,x)=>s+Number(x.Total),0)),
    },
    top_productos: {
        fecha: true, filtros: ['n','orden_prod'],
        columnas: [['Codigo','Código'],['Producto','Producto'],['Unidades','Unidades'],['Ingresos','Ingresos']],
        money: ['Ingresos'],
        totales: r => 'Productos: ' + r.length,
    },
    top_clientes: {
        fecha: true, filtros: ['n'],
        columnas: [['Num_Documento','Documento'],['Cliente','Cliente'],['Compras','Compras'],['TotalGastado','Total gastado']],
        money: ['TotalGastado'],
        totales: r => 'Clientes: ' + r.length,
    },
    ventas_vendedor: {
        fecha: true, filtros: [],
        columnas: [['Vendedor','Vendedor'],['Usuario','Usuario'],['Ventas','Ventas'],['TotalVendido','Total vendido']],
        money: ['TotalVendido'],
        totales: r => 'Total general: ' + cop(r.reduce((s,x)=>s+Number(x.TotalVendido),0)),
    },
    inventario: {
        fecha: false, filtros: ['producto','categoria','talla','color','umbral'],
        columnas: [['id_Inventario','ID'],['Codigo','Código'],['Producto','Producto'],['Categoria','Categoría'],['Talla','Talla'],['Color','Color'],['Stock','Stock'],['Stock_Reservado','Reservado'],['Disponible','Disponible']],
        money: [],
        totales: r => 'Combinaciones: ' + r.length,
    },
    entradas: {
        fecha: true, filtros: ['proveedor'],
        columnas: [['id_Entrada','#'],['Fecha','Fecha'],['Proveedor','Proveedor'],['Empleado','Empleado'],['Lineas','Líneas'],['Unidades','Unidades'],['Costo','Costo']],
        money: ['Costo'],
        totales: r => 'Entradas: ' + r.length + '  |  Costo total: ' + cop(r.reduce((s,x)=>s+Number(x.Costo),0)),
    },
    anulaciones: {
        fecha: true, filtros: ['empleado','motivo'],
        columnas: [['id_Venta','Venta #'],['Fecha_hora','Fecha'],['Empleado','Empleado'],['Motivo','Motivo']],
        money: [],
        totales: r => 'Anulaciones: ' + r.length,
    },
    ajustes: {
        fecha: true, filtros: ['empleado'],
        columnas: [['id_Ajuste','#'],['Fecha','Fecha'],['Producto','Producto'],['Talla','Talla'],['Color','Color'],['Cantidad_ajustada','Cantidad'],['Motivo','Motivo'],['Empleado','Empleado']],
        money: [],
        totales: r => 'Ajustes: ' + r.length,
    },
    empleados: {
        fecha: false, filtros: ['cargo','estado_emp','buscar'],
        columnas: [['Num_Documento','Documento'],['Empleado','Empleado'],['Usuario','Usuario'],['Correo','Correo'],['Cargo','Cargo'],['Estado','Estado'],['Bloqueo','Bloqueo']],
        money: [],
        totales: r => 'Empleados: ' + r.length,
    },
    descuentos: {
        fecha: false, filtros: ['vigencia','producto'],
        columnas: [['Codigo','Código'],['Producto','Producto'],['Tipo','Tipo'],['Valor','Valor'],['Fecha_inicio','Inicio'],['Fecha_fin','Fin'],['Estado','Estado']],
        money: [],
        totales: r => 'Descuentos: ' + r.length,
    },
};

function opciones(lista, valueKey, labelKey, inicial) {
    let html = `<option value="">${inicial}</option>`;
    for (const o of lista) html += `<option value="${o[valueKey]}">${escR(o[labelKey])}</option>`;
    return html;
}

function bloqueFecha() {
    return `
    <div class="form-campo">
        <label class="form-label">Periodo</label>
        <select id="f-periodo" class="form-select" onchange="toggleRango()">
            <option value="mes">Mes actual</option>
            <option value="hoy">Hoy</option>
            <option value="semana">Esta semana</option>
            <option value="quincena">Quincena actual</option>
            <option value="rango">Rango personalizado</option>
            <option value="todo">Todo</option>
        </select>
    </div>
    <div class="form-campo oculto" id="campo-desde"><label class="form-label">Desde</label><input type="date" id="f-desde" class="form-input"></div>
    <div class="form-campo oculto" id="campo-hasta"><label class="form-label">Hasta</label><input type="date" id="f-hasta" class="form-input"></div>`;
}

function toggleRango() {
    const esRango = document.getElementById('f-periodo').value === 'rango';
    document.getElementById('campo-desde').classList.toggle('oculto', !esRango);
    document.getElementById('campo-hasta').classList.toggle('oculto', !esRango);
}

// Dibujo los filtros segun el reporte elegido
function pintarFiltros() {
    const tipo = document.getElementById('r-tipo').value;
    const def = DEF[tipo];
    let html = def.fecha ? bloqueFecha() : '';
    const campo = (label, inner) => `<div class="form-campo"><label class="form-label">${label}</label>${inner}</div>`;

    for (const filtro of def.filtros) {
        if (filtro === 'vendedor') html += campo('Vendedor', `<select id="f-id_Empleado" class="form-select">${opciones(cat.vendedores,'id_Empleado','Nombre','Todos')}</select>`);
        if (filtro === 'empleado') html += campo('Empleado', `<select id="f-id_Empleado" class="form-select">${opciones(cat.empleados,'id_Empleado','Nombre','Todos')}</select>`);
        if (filtro === 'cliente')  html += campo('Cliente', `<select id="f-id_Cliente" class="form-select">${opciones(cat.clientes,'id_Cliente','Nombre','Todos')}</select>`);
        if (filtro === 'producto') html += campo('Producto', `<select id="f-id_Producto" class="form-select">${opciones(cat.productos,'id_Producto','Nombre','Todos')}</select>`);
        if (filtro === 'categoria')html += campo('Categoría', `<select id="f-id_Categoria" class="form-select">${opciones(cat.categorias,'id_Categoria','Nombre','Todas')}</select>`);
        if (filtro === 'talla')    html += campo('Talla', `<select id="f-id_Talla" class="form-select">${opciones(cat.tallas,'id_Talla','Nombre','Todas')}</select>`);
        if (filtro === 'color')    html += campo('Color', `<select id="f-id_Color" class="form-select">${opciones(cat.colores,'id_Color','Nombre','Todos')}</select>`);
        if (filtro === 'metodo')   html += campo('Método de pago', `<select id="f-id_Metodo_Pago" class="form-select">${opciones(cat.metodos,'id_Metodo_Pago','Nombre','Todos')}</select>`);
        if (filtro === 'proveedor')html += campo('Proveedor', `<select id="f-id_Proveedor" class="form-select">${opciones(cat.proveedores||[],'id_Proveedor','Nombre','Todos')}</select>`);
        if (filtro === 'cargo')    html += campo('Cargo', `<select id="f-id_Cargo" class="form-select">${opciones(cat.cargos,'id_Cargo','Nombre','Todos')}</select>`);
        if (filtro === 'estado_venta') html += campo('Estado', `<select id="f-estado" class="form-select"><option value="">Todos</option><option>Pendiente</option><option>Completada</option><option>Anulada</option></select>`);
        if (filtro === 'estado_emp')   html += campo('Estado', `<select id="f-estado" class="form-select"><option value="">Todos</option><option>Activo</option><option>Inactivo</option></select>`);
        if (filtro === 'n')        html += campo('Top (N)', `<input type="number" id="f-n" class="form-input" min="1" value="10">`);
        if (filtro === 'orden_prod') html += campo('Ordenar por', `<select id="f-orden" class="form-select"><option value="unidades">Cantidad</option><option value="ingresos">Ingresos</option></select>`);
        if (filtro === 'umbral')   html += campo('Stock menor o igual a', `<input type="number" id="f-umbral" class="form-input" min="0" placeholder="(opcional)">`);
        if (filtro === 'motivo')   html += campo('Motivo contiene', `<input type="text" id="f-motivo" class="form-input">`);
        if (filtro === 'buscar')   html += campo('Buscar (nombre/usuario)', `<input type="text" id="f-buscar" class="form-input">`);
        if (filtro === 'vigencia') html += campo('Vigencia', `<select id="f-vigencia" class="form-select"><option value="todos">Todos</option><option value="vigentes">Vigentes</option><option value="vencidos">Vencidos</option></select>`);
    }
    document.getElementById('filtros').innerHTML = html;
    // Oculto el resultado anterior al cambiar de reporte
    document.getElementById('resultado-card').style.display = 'none';
    document.getElementById('btn-pdf').disabled = true;
}

function val(id) { const el = document.getElementById(id); return el ? el.value : ''; }

async function generar() {
    const tipo = document.getElementById('r-tipo').value;
    const def = DEF[tipo];

    const datos = { accion: 'generar', tipo };
    if (def.fecha) {
        datos.periodo = val('f-periodo');
        if (datos.periodo === 'rango') {
            if (!esFechaValida(val('f-desde')) || !esFechaValida(val('f-hasta'))) { alertaError('Indica un rango de fechas válido'); return; }
            if (val('f-hasta') < val('f-desde')) { alertaError('La fecha fin no puede ser anterior a la de inicio'); return; }
            datos.desde = val('f-desde'); datos.hasta = val('f-hasta');
        }
    }
    // Recojo cualquier filtro presente
    ['id_Empleado','id_Cliente','id_Producto','id_Categoria','id_Talla','id_Color','id_Metodo_Pago','id_Proveedor','id_Cargo','estado','n','orden','umbral','motivo','buscar','vigencia']
        .forEach(k => { const v = val('f-' + k); if (v !== '') datos[k] = v; });

    const r = await enviarAccion(API_R, datos);
    if (!r.ok) { alertaError(r.mensaje); return; }

    ultimoReporte = { tipo, titulo: r.titulo, datos: r.datos, def };
    pintarResultado(r.titulo, r.datos, def);
    document.getElementById('btn-pdf').disabled = r.datos.length === 0;
}

function pintarResultado(titulo, filas, def) {
    const card = document.getElementById('resultado-card');
    card.style.display = 'block';
    document.getElementById('r-titulo').textContent = titulo;
    document.getElementById('r-meta').textContent =
        'Generado el ' + new Date().toLocaleString('es-CO') + ' por <?= htmlspecialchars(empleadoActivoNombre()) ?>';

    const thead = document.getElementById('r-thead');
    const tbody = document.getElementById('r-tbody');
    thead.innerHTML = '<tr>' + def.columnas.map(c => `<th>${escR(c[1])}</th>`).join('') + '</tr>';

    if (filas.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${def.columnas.length}" class="sin-datos">No hay resultados para los filtros elegidos</td></tr>`;
        document.getElementById('r-totales').textContent = '';
        return;
    }
    tbody.innerHTML = filas.map(f => '<tr>' + def.columnas.map(c => {
        let v = f[c[0]];
        if (def.money.includes(c[0])) v = cop(v);
        return `<td>${escR(v)}</td>`;
    }).join('') + '</tr>').join('');
    document.getElementById('r-totales').textContent = def.totales ? def.totales(filas) : '';
}

function descargar() {
    if (!ultimoReporte || ultimoReporte.datos.length === 0) return;
    const def = ultimoReporte.def;
    const columnas = def.columnas.map(c => ({ title: c[1], dataKey: c[0] }));
    const filas = ultimoReporte.datos.map(f => {
        const o = {};
        for (const c of def.columnas) o[c[0]] = def.money.includes(c[0]) ? cop(f[c[0]]) : f[c[0]];
        return o;
    });
    const encabezado = [
        'Generado: ' + new Date().toLocaleString('es-CO'),
        'Usuario: <?= addslashes(empleadoActivoNombre()) ?>',
        def.totales ? def.totales(ultimoReporte.datos) : ''
    ].filter(Boolean);
    descargarPDF('StyleStore - ' + ultimoReporte.titulo, columnas, filas, 'reporte-' + ultimoReporte.tipo + '.pdf', encabezado);
}

// Al abrir, cargo los catalogos y dibujo los filtros del primer reporte
(async () => {
    const r = await enviarAccion(API_R, { accion: 'catalogos' });
    if (!r.ok) { alertaError(r.mensaje || 'No se pudieron cargar los catálogos'); return; }
    cat = r;
    // Los proveedores no vienen en catalogos (no hacen falta salvo en entradas): los pido aparte si se usan
    cat.proveedores = r.proveedores || [];
    pintarFiltros();
})();
</script>

<?php require __DIR__ . '/../includes/pie.php'; ?>
