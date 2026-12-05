// Utilidades compartidas por los servicios (solo comunicación con el backend)

// Dirección de cada microservicio
const SERVICIOS = {
  auth: "http://127.0.0.1:8091",
  empleados: "http://127.0.0.1:8081",
  incapacidades: "http://127.0.0.1:8071",
  seguimiento: "http://127.0.0.1:8061",
};

// Sesión guardada en sessionStorage; se borra al cerrar la pestaña
const Sesion = {
  guardar: (usuario) => sessionStorage.setItem("usuario", JSON.stringify(usuario)),
  obtener: () => {
    try {
      return JSON.parse(sessionStorage.getItem("usuario"));
    } catch (exception) {
      return null;
    }
  },
  limpiar: () => sessionStorage.removeItem("usuario"),
};

class ApiError extends Error {
  constructor(mensaje, estado) {
    super(mensaje);
    this.estado = estado;
  }
}

// Los errores del backend llegan como {"error": "mensaje"}
const responseError = async (response, fallback) => {
  try {
    const data = await response.json();
    return data.error || fallback;
  } catch (exception) {
    return fallback;
  }
};

// Convierte {a: 1, b: ""} en "?a=1" (ignora los vacíos)
const consulta = (filtros = {}) => {
  const params = new URLSearchParams();
  Object.entries(filtros).forEach(([clave, valor]) => {
    if (valor !== undefined && valor !== null && String(valor).trim() !== "") {
      params.append(clave, String(valor).trim());
    }
  });
  const texto = params.toString();
  return texto ? "?" + texto : "";
};

// Única función que usa fetch; lanza ApiError si algo falla
const peticion = async (base, ruta, { metodo = "GET", cuerpo } = {}) => {
  const usuario = Sesion.obtener();
  const cabeceras = { Accept: "application/json" };
  if (cuerpo !== undefined) cabeceras["Content-Type"] = "application/json";
  if (usuario) cabeceras["Authorization"] = "Usuario " + usuario.usuario;

  let response;
  try {
    response = await fetch(base + ruta, {
      method: metodo,
      headers: cabeceras,
      body: cuerpo !== undefined ? JSON.stringify(cuerpo) : undefined,
    });
  } catch (exception) {
    // Sin conexión (servicio apagado)
    throw new ApiError("No hay conexión con el servicio en " + base + ". Verifica que esté encendido.", 0);
  }

  if (!response.ok) {
    // 401 con sesión guardada: la sesión ya no es válida, vuelve al login
    if (response.status === 401 && usuario) {
      Sesion.limpiar();
      location.href = "index.html?expirada=1";
    }
    throw new ApiError(await responseError(response, "Error " + response.status), response.status);
  }
  return response.json();
};
