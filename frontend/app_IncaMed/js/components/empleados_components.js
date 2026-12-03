// Filas de la tabla de empleados. "acciones" trae lo que hace cada botón: { editar, estado }

const rows_employees = (tbody, data, acciones) => {
  clear_table(tbody);
  if (data.length === 0) {
    empty_table(tbody, 7, "No hay empleados con esos filtros. Prueba con otra búsqueda o crea uno nuevo.");
    return;
  }
  data.forEach((item) => {
    tbody.appendChild(
      table_row([
        cell_two_lines(`${item.nombres} ${item.apellidos}`, item.correo),
        cell(item.documento),
        cell(item.cargo),
        cell(item.area),
        cell(fecha(item.fecha_ingreso)),
        badge_cell(item.estado),
        actions_cell(
          button("Editar", () => acciones.editar(item)),
          button(item.estado === "activo" ? "Desactivar" : "Activar", () => acciones.estado(item)),
        ),
      ]),
    );
  });
};
