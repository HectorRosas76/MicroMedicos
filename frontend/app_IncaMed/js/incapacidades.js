// Página de incapacidades (ms-incapacidades 8071; ms-empleados 8081 para los nombres)
(() => {
  if (!pintarMenu("incapacidades")) return;

  const $ = (id) => document.getElementById(id);

  let incapacidades = [];
  let nombres = new Map(); // id de empleado -> "Nombres Apellidos"
  let id_incapacidad = null; // null = registrando, con valor = modificando
  let estado_original = null; // para saber si el usuario cambió el estado al modificar

  const nombreDe = (id) => nombres.get(Number(id)) || `Empleado #${id}`;
  const textoEmpleado = (e) => `${e.nombres} ${e.apellidos} (${e.documento})`;

  /* ---------- Carga inicial ---------- */
  const consultarEmpleados = async () => {
    let empleados = [];
    try {
      empleados = await queryEmployees();
    } catch (exception) {
      toast("No se pudo cargar la lista de empleados. " + exception.message, "error");
    }
    nombres = new Map(empleados.map((e) => [Number(e.id), `${e.nombres} ${e.apellidos}`]));
    fill_select($("fEmpleado"), empleados, textoEmpleado);
    // Solo se puede registrar incapacidad a empleados activos
    fill_select($("empleado_id"), empleados.filter((e) => e.estado === "activo"), textoEmpleado);
  };

  const mostrarIncapacidades = () => {
    $("resumen").textContent =
      incapacidades.length === 1 ? "1 incapacidad" : `${incapacidades.length} incapacidades`;
    rows_disabilities($("tbody"), incapacidades, nombreDe, { editar: abrirFormulario, finalizar });
  };

  const consultarIncapacidades = async () => {
    $("resumen").textContent = "Cargando…";
    try {
      incapacidades = await queryDisabilities({
        empleado_id: $("fEmpleado").value,
        estado: $("fEstado").value,
        tipo: $("fTipo").value,
        fecha: $("fFecha").value,
      });
    } catch (exception) {
      incapacidades = [];
      toast("Error al consultar las incapacidades. " + exception.message, "error");
    }
    mostrarIncapacidades();
  };

  const finalizar = async (incapacidad) => {
    const ok = await confirmar(
      `¿Marcar como finalizada la incapacidad de ${nombreDe(incapacidad.empleado_id)}?`, "Finalizar");
    if (!ok) return;
    try {
      await finalizeDisability(incapacidad.id);
      // Dejamos constancia en el historial. Como el estado ya es "finalizada",
      // seguimiento solo guarda el comentario (no vuelve a cambiar nada en incapacidades).
      try {
        await saveNewFollowup({
          incapacidad_id: incapacidad.id, comentario: "Incapacidad finalizada", estado: "finalizada",
        });
      } catch (exception) {
        /* el historial es secundario: si falla, la finalización ya quedó hecha */
      }
      toast("Incapacidad finalizada.");
      consultarIncapacidades();
    } catch (exception) {
      toast(exception.message, "error");
    }
  };

  /* ---------- Filtros ---------- */
  $("filtros").addEventListener("submit", (event) => {
    event.preventDefault();
    consultarIncapacidades();
  });
  $("btnLimpiar").addEventListener("click", () => {
    $("filtros").reset();
    consultarIncapacidades();
  });

  /* ---------- Formulario registrar / modificar ---------- */
  const mostrarDias = () => {
    const n = diasEntre($("fecha_inicio").value, $("fecha_fin").value);
    $("dias").textContent = n ? `Total: ${n} ${n === 1 ? "día" : "días"}` : "";
  };
  $("fecha_inicio").addEventListener("input", mostrarDias);
  $("fecha_fin").addEventListener("input", mostrarDias);

  const abrirFormulario = (incapacidad = null) => {
    id_incapacidad = incapacidad ? incapacidad.id : null;
    estado_original = incapacidad ? incapacidad.estado : null;
    avisoForm($("errorForm"), "");
    $("tituloDlg").textContent = incapacidad ? "Modificar incapacidad" : "Registrar incapacidad";
    $("formIncapacidad").reset();

    // Al modificar solo se pueden cambiar fechas, observaciones y estado
    ["empleado_id", "tipo", "diagnostico_general", "entidad_medica"].forEach((id) => {
      $(id).disabled = !!incapacidad;
    });
    $("campoEstado").hidden = !incapacidad;

    if (incapacidad) {
      // Si el empleado está inactivo no aparece en la lista: lo agregamos para mostrarlo
      if (![...$("empleado_id").options].some((o) => o.value === String(incapacidad.empleado_id))) {
        const option = document.createElement("option");
        option.value = incapacidad.empleado_id;
        option.textContent = nombreDe(incapacidad.empleado_id);
        $("empleado_id").appendChild(option);
      }
      $("empleado_id").value = incapacidad.empleado_id;
      $("tipo").value = incapacidad.tipo;
      $("fecha_inicio").value = String(incapacidad.fecha_inicio).slice(0, 10);
      $("fecha_fin").value = String(incapacidad.fecha_fin).slice(0, 10);
      $("diagnostico_general").value = incapacidad.diagnostico_general || "";
      $("entidad_medica").value = incapacidad.entidad_medica || "";
      $("observaciones").value = incapacidad.observaciones || "";
      $("estado").value = incapacidad.estado;
    }
    mostrarDias();
    $("dlgIncapacidad").showModal();
  };

  // Se vuelve a pedir la lista de empleados cada vez que se abre el formulario:
  // así aparece cualquier empleado creado después de que esta página se cargó.
  $("btnNueva").addEventListener("click", async () => {
    await consultarEmpleados();
    abrirFormulario(null);
  });
  $("btnCancelar").addEventListener("click", () => $("dlgIncapacidad").close());

  const validar = (data, modificando) => {
    if (!data.fecha_inicio || !data.fecha_fin) return "Indica la fecha de inicio y la fecha de fin.";
    if (data.fecha_fin < data.fecha_inicio) return "La fecha de fin no puede ser anterior a la fecha de inicio.";
    if (!modificando) {
      if (!data.empleado_id) return "Selecciona el empleado.";
      if (!data.tipo) return "Selecciona el tipo de incapacidad.";
      if (!data.diagnostico_general) return "Escribe el diagnóstico general.";
      if (!data.entidad_medica) return "Escribe la entidad médica.";
    }
    return null;
  };

  $("formIncapacidad").addEventListener("submit", async (event) => {
    event.preventDefault();
    const modificando = id_incapacidad !== null;
    const data = {
      fecha_inicio: $("fecha_inicio").value,
      fecha_fin: $("fecha_fin").value,
      observaciones: $("observaciones").value.trim(),
    };
    if (!modificando) {
      data.empleado_id = Number($("empleado_id").value);
      data.tipo = $("tipo").value;
      data.diagnostico_general = $("diagnostico_general").value.trim();
      data.entidad_medica = $("entidad_medica").value.trim();
    }

    const error = validar(data, modificando);
    if (error) {
      avisoForm($("errorForm"), error);
      return;
    }

    avisoForm($("errorForm"), "");
    $("btnGuardar").disabled = true;
    try {
      if (!modificando) {
        await saveNewDisability(data);
        toast("Incapacidad registrada.");
      } else {
        await updateDisability(id_incapacidad, data);
        // Si cambió el estado, se hace por seguimiento: así queda en el historial
        const nuevoEstado = $("estado").value;
        if (nuevoEstado !== estado_original) {
          await changeFollowupStatus(id_incapacidad, nuevoEstado, "Estado cambiado desde Incapacidades");
        }
        toast("Incapacidad actualizada.");
      }
      $("dlgIncapacidad").close();
      consultarIncapacidades();
    } catch (exception) {
      avisoForm($("errorForm"), exception.message); // ej. 409: ya hay una incapacidad en esas fechas
    } finally {
      $("btnGuardar").disabled = false;
    }
  });

  // Si el navegador restaura la página desde su caché (botón "atrás"), recargarla con datos frescos
  window.addEventListener("pageshow", (event) => {
    if (event.persisted) location.reload();
  });

  /* ---------- Inicio ---------- */
  (async () => {
    await consultarEmpleados(); // primero los nombres, para que la tabla ya salga con ellos
    consultarIncapacidades();
  })();
})();
