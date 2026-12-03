// Página de empleados (ms-empleados, puerto 8081)
(() => {
  if (!pintarMenu("empleados")) return; // sin sesión: ya redirigió al login

  const $ = (id) => document.getElementById(id);
  const CAMPOS = {
    nombres: "Nombres", apellidos: "Apellidos", documento: "Documento", correo: "Correo",
    telefono: "Teléfono", cargo: "Cargo", area: "Área", fecha_ingreso: "Fecha de ingreso",
  };

  let empleados = []; // empleados que se están mostrando
  let id_empleado = null; // null = registrando, con valor = modificando

  const mostrarEmpleados = () => {
    $("resumen").textContent = empleados.length === 1 ? "1 empleado" : `${empleados.length} empleados`;
    rows_employees($("tbody"), empleados, { editar: abrirFormulario, estado: cambiarEstado });
  };

  const consultarEmpleados = async () => {
    $("resumen").textContent = "Cargando…";
    try {
      empleados = await queryEmployees({
        documento: $("fDocumento").value,
        area: $("fArea").value,
        estado: $("fEstado").value,
      });
    } catch (exception) {
      empleados = [];
      toast("Error al consultar la lista de empleados. " + exception.message, "error");
    }
    mostrarEmpleados();
  };

  const cambiarEstado = async (empleado) => {
    const nuevo = empleado.estado === "activo" ? "inactivo" : "activo";
    const nombre = `${empleado.nombres} ${empleado.apellidos}`;
    if (!(await confirmar(`¿Cambiar a ${nombre} a estado ${NOMBRES_ESTADO[nuevo].toLowerCase()}?`))) return;
    try {
      await changeEmployeeStatus(empleado.id, nuevo);
      toast(`${nombre} ahora está ${NOMBRES_ESTADO[nuevo].toLowerCase()}.`);
      consultarEmpleados();
    } catch (exception) {
      toast(exception.message, "error");
    }
  };

  /* ---------- Filtros ---------- */
  $("filtros").addEventListener("submit", (event) => {
    event.preventDefault();
    consultarEmpleados();
  });
  $("btnLimpiar").addEventListener("click", () => {
    $("filtros").reset();
    consultarEmpleados();
  });

  /* ---------- Formulario registrar / modificar ---------- */
  const abrirFormulario = (empleado = null) => {
    id_empleado = empleado ? empleado.id : null;
    $("tituloDlg").textContent = empleado ? "Modificar empleado" : "Registrar empleado";
    avisoForm($("errorForm"), "");
    $("fecha_ingreso").max = hoy(); // el navegador ya impide elegir fechas futuras
    Object.keys(CAMPOS).forEach((campo) => {
      $(campo).value = empleado ? String(empleado[campo] ?? "").slice(0, campo === "fecha_ingreso" ? 10 : undefined) : "";
    });
    $("dlgEmpleado").showModal();
    $("nombres").focus();
  };

  $("btnNuevo").addEventListener("click", () => abrirFormulario(null));
  $("btnCancelar").addEventListener("click", () => $("dlgEmpleado").close());

  // Validación en el cliente. Devuelve un texto de error o null si todo está bien
  const validar = (data) => {
    const faltan = Object.keys(CAMPOS).filter((c) => !data[c]).map((c) => CAMPOS[c]);
    if (faltan.length) return "Completa los campos: " + faltan.join(", ") + ".";
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.correo)) return "El correo no tiene un formato válido.";
    if (data.fecha_ingreso > hoy()) return "La fecha de ingreso no puede ser futura.";
    return null;
  };

  $("formEmpleado").addEventListener("submit", async (event) => {
    event.preventDefault();
    const data = {};
    Object.keys(CAMPOS).forEach((campo) => (data[campo] = $(campo).value.trim()));

    const error = validar(data);
    if (error) {
      avisoForm($("errorForm"), error);
      return;
    }

    avisoForm($("errorForm"), "");
    $("btnGuardar").disabled = true;
    try {
      if (id_empleado === null) {
        await saveNewEmployee(data);
        toast("Empleado creado.");
      } else {
        await updateEmployee(id_empleado, data);
        toast("Empleado actualizado.");
      }
      $("dlgEmpleado").close();
      consultarEmpleados();
    } catch (exception) {
      // Aquí llegan los 409 (documento o correo duplicado) y los 422 del backend
      avisoForm($("errorForm"), exception.message);
    } finally {
      $("btnGuardar").disabled = false;
    }
  });

  consultarEmpleados();
})();
