// ms-seguimiento (puerto 8061)

const queryHistory = (incapacidadId) =>
  peticion(SERVICIOS.seguimiento, "/seguimientos/incapacidad/" + incapacidadId);

const saveNewFollowup = (item) =>
  peticion(SERVICIOS.seguimiento, "/seguimientos", { metodo: "POST", cuerpo: item });

// Cambia el estado de la incapacidad y deja el registro en el historial
const changeFollowupStatus = (incapacidadId, estado, comentario) =>
  peticion(SERVICIOS.seguimiento, "/seguimientos/incapacidad/" + incapacidadId + "/estado", {
    metodo: "PUT",
    cuerpo: comentario ? { estado, comentario } : { estado },
  });
