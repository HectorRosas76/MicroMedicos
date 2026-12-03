// Página de inicio de sesión (ms-auth: POST /auth/login)
(() => {
  const $ = (id) => document.getElementById(id);

  // Si ya hay sesión, no tiene sentido ver el login
  if (Sesion.obtener()) {
    location.replace("incapacidades.html");
    return;
  }
  if (new URLSearchParams(location.search).get("expirada")) {
    avisoForm($("aviso"), "Tu sesión terminó. Inicia sesión de nuevo.");
  }

  $("formLogin").addEventListener("submit", async (event) => {
    event.preventDefault(); // evita que el formulario recargue la página
    const usuario = $("usuario").value.trim();
    const contrasena = $("contrasena").value;

    // Validación básica en el cliente (el backend vuelve a validar)
    if (!usuario || !contrasena) {
      avisoForm($("aviso"), "Escribe tu usuario (o correo) y tu contraseña.");
      return;
    }

    avisoForm($("aviso"), "");
    $("btnEntrar").disabled = true;
    $("btnEntrar").textContent = "Ingresando…";
    try {
      const data = await loginUser(usuario, contrasena);
      Sesion.guardar(data.usuario); // { id, nombre, correo, usuario, rol }
      location.replace("incapacidades.html");
    } catch (exception) {
      avisoForm($("aviso"), exception.message);
      $("btnEntrar").disabled = false;
      $("btnEntrar").textContent = "Ingresar";
    }
  });
})();
