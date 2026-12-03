// ms-auth (puerto 8091)

const loginUser = (usuario, contrasena) =>
  peticion(SERVICIOS.auth, "/auth/login", { metodo: "POST", cuerpo: { usuario, contrasena } });

const logoutUser = () => peticion(SERVICIOS.auth, "/auth/logout", { metodo: "POST" });
