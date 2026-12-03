// Página de seguimiento: historial y trazabilidad (ms-seguimiento, puerto 8061)
(() => {
  if (!pintarMenu("seguimientos")) return;

  const $ = (id) => document.getElementById(id);

  let incapacidades = [];
  let nombres = new Map();
  let actual = null; // la incapacidad que se está viendo

  const nombreDe = (id) => nombres.get(Number(id)) || `Empleado #${id}`;
  const textoIncapacidad = (i) =>
    `#${i.id} · ${nombreDe(i.empleado_id)} · ${fecha(i.fecha_inicio)} – ${fecha(i.fecha_fin)} · ${NOMBRES_ESTADO[i.estado]}`;

  /* ---------- Carga inicial: empleados + incapacidades ---------- */
  const iniciar = async () => {
    try {
      // Promise.all lanza las dos consultas a la vez, sin esperar una por una
      const [empleados, lista] = await Promise.all([queryEmployees(), queryDisabilities()]);
      nombres = new Map(empleados.map((e) => [Number(e.id), `${e.nombres} ${e.apellidos}`]));
      incapacidades = lista;
    } catch (exception) {
      toast("Error al consultar las incapacidades. " + exception.message, "error");
      return;
    }

    fill_select($("selIncapacidad"), incapacidades, textoIncapacidad);

    // Si venimos desde la pantalla de incapacidades (?incapacidad=3) abrimos esa directamente
    const id = new URLSearchParams(location.search).get("incapacidad");
    if (id && incapacidades.some((i) => String(i.id) === id)) {
      $("selIncapacidad").value = id;
      await seleccionar(id);
    }
  };

  /* ---------- Mostrar una incapacidad y su historial ---------- */
  const pintarResumen = () => {
    $("estadoSeg").value = actual.estado; // por defecto, el formulario propone el estado actual
    $("estadoRapido").value = actual.estado;
    summary_disability($("resumenIncapacidad"), actual, nombreDe(actual.empleado_id));
  };

  const consultarHistorial = async () => {
    try {
      timeline_followups($("historial"), await queryHistory(actual.id));
    } catch (exception) {
      $("historial").innerHTML = "";
      toast("Error al consultar el historial. " + exception.message, "error");
    }
  };

  const seleccionar = async (id) => {
    actual = incapacidades.find((i) => String(i.id) === String(id)) || null;
    $("detalle").hidden = !actual;
    $("vacio").hidden = !!actual;
    if (!actual) return;

    $("fechaSeg").value = hoy();
    $("fechaSeg").max = hoy();
    $("comentario").value = "";
    avisoForm($("errorSeg"), "");
    pintarResumen();
    await consultarHistorial();
  };

  // Después de registrar algo, el estado de la incapacidad pudo cambiar: la volvemos a pedir
  const refrescar = async () => {
    try {
      const nueva = await queryDisability(actual.id);
      incapacidades = incapacidades.map((i) => (i.id === nueva.id ? nueva : i));
      actual = nueva;
      const option = $("selIncapacidad").querySelector(`option[value="${nueva.id}"]`);
      if (option) option.textContent = textoIncapacidad(nueva);
    } catch (exception) {
      toast(exception.message, "error");
    }
    pintarResumen();
    await consultarHistorial();
  };

  $("selIncapacidad").addEventListener("change", (event) => seleccionar(event.target.value));

  /* ---------- Registrar seguimiento (comentario + estado) ---------- */
  $("formSeguimiento").addEventListener("submit", async (event) => {
    event.preventDefault();
    const comentario = $("comentario").value.trim();
    if (!comentario) {
      avisoForm($("errorSeg"), "Escribe un comentario: no se permiten seguimientos vacíos.");
      return;
    }
    avisoForm($("errorSeg"), "");
    $("btnRegistrar").disabled = true;
    try {
      // usuario_responsable no se envía: el backend usa el usuario de la sesión
      await saveNewFollowup({
        incapacidad_id: actual.id,
        comentario,
        estado: $("estadoSeg").value,
        fecha: $("fechaSeg").value || undefined,
      });
      toast("Seguimiento registrado.");
      $("comentario").value = "";
      await refrescar();
    } catch (exception) {
      avisoForm($("errorSeg"), exception.message);
    } finally {
      $("btnRegistrar").disabled = false;
    }
  });

  /* ---------- Cambiar solo el estado ---------- */
  $("formEstado").addEventListener("submit", async (event) => {
    event.preventDefault();
    const estado = $("estadoRapido").value;
    if (estado === actual.estado) {
      toast("La incapacidad ya está en ese estado.", "error");
      return;
    }
    $("btnEstado").disabled = true;
    try {
      await changeFollowupStatus(actual.id, estado); // el backend genera el comentario
      toast(`Estado actualizado a ${NOMBRES_ESTADO[estado].toLowerCase()}.`);
      await refrescar();
    } catch (exception) {
      toast(exception.message, "error");
    } finally {
      $("btnEstado").disabled = false;
    }
  });

  window.addEventListener("pageshow", (event) => {
    if (event.persisted) location.reload();
  });

  iniciar();
})();
