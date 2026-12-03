// ms-incapacidades (puerto 8071)

const queryDisabilities = (filtros) =>
  peticion(SERVICIOS.incapacidades, "/incapacidades" + consulta(filtros));

const queryDisability = (id) => peticion(SERVICIOS.incapacidades, "/incapacidades/" + id);

const saveNewDisability = (item) =>
  peticion(SERVICIOS.incapacidades, "/incapacidades", { metodo: "POST", cuerpo: item });

const updateDisability = (id, item) =>
  peticion(SERVICIOS.incapacidades, "/incapacidades/" + id, { metodo: "PUT", cuerpo: item });

const finalizeDisability = (id) =>
  peticion(SERVICIOS.incapacidades, "/incapacidades/" + id + "/finalizar", { metodo: "PUT" });
