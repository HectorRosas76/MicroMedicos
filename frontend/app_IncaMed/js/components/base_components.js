// Componentes y utilidades compartidos por todas las páginas (construyen o dan formato al DOM)

const NOMBRES_ESTADO = {
  registrada: "Registrada", en_revision: "En revisión", aprobada: "Aprobada",
  rechazada: "Rechazada", finalizada: "Finalizada", activo: "Activo", inactivo: "Inactivo",
};
const NOMBRES_TIPO = {
  enfermedad_general: "Enfermedad general", accidente_laboral: "Accidente laboral",
  licencia_medica: "Licencia médica", incapacidad_temporal: "Incapacidad temporal",
};
const NOMBRES_ROL = { administrador: "Administrador", gestion_humana: "Gestión humana", empleado: "Empleado" };

/* ---------- Formato ---------- */

// Escapa texto antes de meterlo en innerHTML (evita inyectar HTML desde los datos)
const esc = (texto) =>
  String(texto ?? "").replace(/[&<>"']/g, (c) =>
    ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);

// '2026-06-03' -> '03/06/2026'
const fecha = (texto) => {
  if (!texto) return "—";
  const [a, m, d] = String(texto).slice(0, 10).split("-");
  return `${d}/${m}/${a}`;
};

// Fecha de hoy como 'YYYY-MM-DD' (hora local, no UTC)
const hoy = () => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
};

// Días entre dos fechas 'YYYY-MM-DD', contando ambos extremos (del 1 al 4 = 4 días)
const diasEntre = (inicio, fin) => {
  if (!inicio || !fin) return null;
  const [ya, ma, da] = inicio.split("-").map(Number);
  const [yb, mb, db] = fin.split("-").map(Number);
  const n = (Date.UTC(yb, mb - 1, db) - Date.UTC(ya, ma - 1, da)) / 86400000 + 1;
  return n > 0 ? n : null;
};

/* ---------- Piezas de tabla ---------- */

const cell = (content, className = "") => {
  const component = document.createElement("td");
  component.textContent = content ?? "";
  if (className) component.className = className;
  return component;
};

// Celda con un texto principal y otro más pequeño debajo
const cell_two_lines = (main, second) => {
  const component = document.createElement("td");
  const strong = document.createElement("strong");
  strong.textContent = main ?? "";
  const small = document.createElement("small");
  small.textContent = second ?? "";
  component.append(strong, document.createElement("br"), small);
  return component;
};

// Etiqueta de estado: lleva texto además de color
const badge = (estado) => {
  const component = document.createElement("span");
  component.className = "estado estado-" + estado;
  component.textContent = NOMBRES_ESTADO[estado] || estado;
  return component;
};

const badge_cell = (estado) => {
  const component = cell("");
  component.appendChild(badge(estado));
  return component;
};

const button = (content, onClick, classes = "btn-sec") => {
  const component = document.createElement("button");
  component.type = "button";
  component.className = "btn btn-sm " + classes;
  component.textContent = content;
  component.addEventListener("click", () => onClick());
  return component;
};

const link = (content, href, classes = "btn-sec") => {
  const component = document.createElement("a");
  component.className = "btn btn-sm " + classes;
  component.href = href;
  component.textContent = content;
  return component;
};

const actions_cell = (...items) => {
  const component = cell("", "acciones-celda");
  items.forEach((item) => component.appendChild(item));
  return component;
};

const table_row = (cells) => {
  const component = document.createElement("tr");
  cells.forEach((item) => component.appendChild(item));
  return component;
};

const clear_table = (tbody) => {
  tbody.innerHTML = "";
};

const empty_table = (tbody, columns, text) => {
  const row = document.createElement("tr");
  const component = cell(text, "vacio");
  component.colSpan = columns;
  row.appendChild(component);
  tbody.appendChild(row);
};

// Llena un <select> conservando la primera opción ("Seleccionar", "Todos")
const fill_select = (select, data, text) => {
  const elegido = select.value; // para no perder lo que el usuario ya había elegido
  while (select.options.length > 1) select.remove(1);
  data.forEach((item) => {
    const option = document.createElement("option");
    option.value = item.id;
    option.textContent = text(item);
    select.appendChild(option);
  });
  if ([...select.options].some((o) => o.value === elegido)) select.value = elegido;
};

/* ---------- Mensajes y confirmación ---------- */

// Mensaje emergente. tipo: "ok" | "error"
const toast = (mensaje, tipo = "ok") => {
  let caja = document.getElementById("toasts");
  if (!caja) {
    caja = document.createElement("div");
    caja.id = "toasts";
    caja.setAttribute("aria-live", "polite");
    document.body.appendChild(caja);
  }
  const component = document.createElement("div");
  component.className = "toast" + (tipo === "error" ? " toast-error" : "");
  component.textContent = mensaje;
  caja.appendChild(component);
  setTimeout(() => component.remove(), tipo === "error" ? 6000 : 3500);
};

// Muestra (o esconde, si no hay mensaje) un aviso de error dentro de un formulario
const avisoForm = (elemento, mensaje) => {
  elemento.textContent = mensaje || "";
  elemento.hidden = !mensaje;
};

// Pregunta de confirmación con <dialog>. Devuelve una promesa: true si el usuario acepta
const confirmar = (mensaje, textoBoton = "Confirmar") =>
  new Promise((resolver) => {
    const dlg = document.createElement("dialog");
    dlg.className = "dialogo dialogo-chico";
    dlg.innerHTML = `
      <form method="dialog">
        <p>${esc(mensaje)}</p>
        <div class="acciones">
          <button class="btn btn-sec" value="no">Cancelar</button>
          <button class="btn" value="si">${esc(textoBoton)}</button>
        </div>
      </form>`;
    document.body.appendChild(dlg);
    dlg.addEventListener("close", () => {
      resolver(dlg.returnValue === "si");
      dlg.remove();
    });
    dlg.showModal();
  });

/* ---------- Sesión y menú lateral ---------- */

// Si no hay sesión, manda al login. Devuelve el usuario o null
const exigirSesion = () => {
  const usuario = Sesion.obtener();
  if (!usuario) location.replace("index.html");
  return usuario;
};

const cerrarSesion = async () => {
  try {
    await logoutUser();
  } catch (exception) {
    /* aunque falle, cerramos del lado del cliente */
  }
  Sesion.limpiar();
  location.replace("index.html");
};

// Dibuja el menú dentro de <aside id="menu">. Devuelve el usuario, o null si no hay sesión
const pintarMenu = (paginaActual) => {
  const usuario = exigirSesion();
  if (!usuario) return null;

  const enlaces = [
    ["empleados", "empleados.html", "Empleados"],
    ["incapacidades", "incapacidades.html", "Incapacidades"],
    ["seguimientos", "seguimientos.html", "Seguimiento"],
  ];
  document.getElementById("menu").innerHTML = `
    <a class="menu-marca" href="incapacidades.html">
      <img src="../images/Logo1.png" alt="" width="40" height="40">
      <span>IncaMed</span>
    </a>
    <nav aria-label="Principal">
      ${enlaces
        .map(([clave, href, texto]) =>
          `<a href="${href}"${clave === paginaActual ? ' aria-current="page"' : ""}>${texto}</a>`)
        .join("")}
    </nav>
    <div class="menu-usuario">
      <strong>${esc(usuario.nombre)}</strong>
      <small>${esc(NOMBRES_ROL[usuario.rol] || usuario.rol)}</small>
      <button type="button" class="btn btn-sec btn-sm" id="btnSalir">Cerrar sesión</button>
    </div>`;
  document.getElementById("btnSalir").addEventListener("click", cerrarSesion);
  return usuario;
};
