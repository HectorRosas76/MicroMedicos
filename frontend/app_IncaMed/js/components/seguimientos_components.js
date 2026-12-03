// Tarjeta resumen de la incapacidad y línea de tiempo del historial

const summary_disability = (container, item, nombre) => {
  container.innerHTML = `
    <h2>${esc(nombre)} ${badge(item.estado).outerHTML}</h2>
    <dl>
      <div><dt>Tipo</dt><dd>${esc(NOMBRES_TIPO[item.tipo] || item.tipo)}</dd></div>
      <div><dt>Periodo</dt><dd>${fecha(item.fecha_inicio)} – ${fecha(item.fecha_fin)}</dd></div>
      <div><dt>Días</dt><dd>${esc(item.dias_incapacidad)}</dd></div>
      <div><dt>Diagnóstico</dt><dd>${esc(item.diagnostico_general)}</dd></div>
      <div><dt>Entidad médica</dt><dd>${esc(item.entidad_medica)}</dd></div>
      <div><dt>Observaciones</dt><dd>${esc(item.observaciones || "—")}</dd></div>
    </dl>`;
};

// El backend entrega el historial del más antiguo al más reciente; se muestra primero el último
const timeline_followups = (list, data) => {
  list.innerHTML = "";
  if (data.length === 0) {
    const vacio = document.createElement("li");
    vacio.innerHTML = "<p>Esta incapacidad todavía no tiene seguimientos. Registra el primero.</p>";
    list.appendChild(vacio);
    return;
  }
  [...data].reverse().forEach((item) => {
    const hito = document.createElement("li");
    hito.className = "hito hito-" + item.estado;

    const cabecera = document.createElement("div");
    cabecera.className = "hito-cabecera";
    const fechaHito = document.createElement("span");
    fechaHito.className = "hito-fecha";
    fechaHito.textContent = fecha(item.fecha);
    cabecera.append(badge(item.estado), fechaHito);

    const comentario = document.createElement("p");
    comentario.textContent = item.comentario;
    const responsable = document.createElement("small");
    responsable.textContent = "Responsable: " + item.usuario_responsable;

    hito.append(cabecera, comentario, responsable);
    list.appendChild(hito);
  });
};
