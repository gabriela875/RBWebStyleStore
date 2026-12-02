/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Genero los PDF en el navegador con jsPDF 1.2.4 y el plugin AutoTable 2.3.2 (archivos locales).

// Armo un PDF con un titulo, unas lineas de encabezado y una tabla.
// columnas: arreglo de { title, dataKey }. filas: arreglo de objetos con esas dataKey.
// lineasEncabezado: arreglo de textos que van bajo el titulo (filtros, fecha, usuario, etc.).
function descargarPDF(titulo, columnas, filas, nombreArchivo, lineasEncabezado) {
    var pdf = new jsPDF();

    pdf.setFontSize(14);
    pdf.text(20, 20, titulo);

    var topTabla = 28;
    if (lineasEncabezado && lineasEncabezado.length) {
        pdf.setFontSize(10);
        var y = 28;
        for (var i = 0; i < lineasEncabezado.length; i++) {
            pdf.text(20, y, String(lineasEncabezado[i]));
            y += 6;
        }
        topTabla = y + 2;
    }

    pdf.autoTable(columnas, filas, { margin: { top: topTabla } });
    pdf.save(nombreArchivo);
}
