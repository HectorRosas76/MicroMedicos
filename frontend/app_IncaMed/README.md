# IncaMed – Frontend

Frontend de la app de incapacidades médicas (HTML5 + CSS3 + JavaScript Vanilla, sin librerías).

## Cómo ejecutarlo
1. Enciende los 4 microservicios (puertos 8091, 8081, 8071 y 8061; ver `backend/leer.txt`).
2. Desde esta carpeta (`app_IncaMed`) sirve los archivos: `php -S 127.0.0.1:5500`
   (o abre `html/index.html` con Live Server de VS Code).
3. Entra a http://127.0.0.1:5500/html/index.html

## Estructura
```
html/        index (login) · empleados · incapacidades · seguimientos
css/         base.css · menu.css · pagina.css
images/      Logo1.png
js/
├── services/      comunicación con el backend (fetch, nada de DOM)
│   ├── base_services.js            URLs, sesión, peticion()
│   ├── auth_services.js            login / logout
│   ├── empleados_services.js       queryEmployees, saveNewEmployee, updateEmployee, changeEmployeeStatus
│   ├── incapacidades_services.js   queryDisabilities, queryDisability, saveNewDisability, updateDisability, finalizeDisability
│   └── seguimientos_services.js    queryHistory, saveNewFollowup, changeFollowupStatus
├── components/    construyen o dan formato al DOM
│   ├── base_components.js          formato, celdas, botones, toast, confirmar, menú
│   ├── empleados_components.js     rows_employees
│   ├── incapacidades_components.js rows_disabilities
│   └── seguimientos_components.js  summary_disability, timeline_followups
└── login.js · empleados.js · incapacidades.js · seguimientos.js   lógica de cada página
```
Orden de los `<script>` en cada HTML: components base → components del módulo → services base → services → js de la página.
