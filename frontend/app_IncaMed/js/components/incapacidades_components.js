// Filas de la tabla de incapacidades. "nombreDe" convierte empleado_id en nombre.
// "acciones" trae lo que hace cada botón: { editar, finalizar }

const rows_disabilities = (tbody, data, nombreDe, acciones) => {
  clear_table(tbody);
  if (data.length === 0) {
    empty_table(tbody, 7, "No hay incapacidades con esos filtros. Cambia la búsqueda o registra una nueva.");
    return;
  }
  data.forEach((item) => {
    const botones = [
      link("Seguimiento", "seguimientos.html?incapacidad=" + item.id),
      button("Editar", () => acciones.editar(item)),
    ];
    if (item.estado !== "finalizada") {
      botones.push(button("Finalizar", () => acciones.finalizar(item)));
    }
    tbody.appendChild(
      table_row([
        cell_two_lines(nombreDe(item.empleado_id), item.diagnostico_general),
        cell(NOMBRES_TIPO[item.tipo] || item.tipo),
        cell(`${fecha(item.fecha_inicio)} – ${fecha(item.fecha_fin)}`),
        cell(item.dias_incapacidad),
        badge_cell(item.estado),
        cell(item.entidad_medica),
        actions_cell(...botones),
      ]),
    );
  });
};
