// ms-empleados (puerto 8081)

const queryEmployees = (filtros) => peticion(SERVICIOS.empleados, "/empleados" + consulta(filtros));

const saveNewEmployee = (item) =>
  peticion(SERVICIOS.empleados, "/empleados", { metodo: "POST", cuerpo: item });

const updateEmployee = (id, item) =>
  peticion(SERVICIOS.empleados, "/empleados/" + id, { metodo: "PUT", cuerpo: item });

const changeEmployeeStatus = (id, estado) =>
  peticion(SERVICIOS.empleados, "/empleados/" + id + "/estado", { metodo: "PUT", cuerpo: { estado } });
