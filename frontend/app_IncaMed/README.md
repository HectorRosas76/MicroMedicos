# IncaMed – Frontend

Interfaz web para gestionar las incapacidades médicas de Corporate Solutions. Está hecha solo con HTML, CSS y JavaScript, sin librerías: son archivos estáticos que el navegador abre y que piden los datos a los cuatro microservicios del backend usando `fetch`.

## Cómo ejecutarlo

El frontend no necesita su propio servidor. Lo único que tiene que estar corriendo es el backend.

1. Entra a la carpeta de cada microservicio (dentro de `backend/`) y levántalo desde una terminal distinta:

   | Microservicio | Puerto | Comando |
   |---|---|---|
   | `auth_ms` | 8091 | `php -S 127.0.0.1:8091 -t public` |
   | `empleados_ms` | 8081 | `php -S 127.0.0.1:8081 -t public` |
   | `incapacidades_ms` | 8071 | `php -S 127.0.0.1:8071 -t public` |
   | `seguimiento_ms` | 8061 | `php -S 127.0.0.1:8061 -t public` |

   Tienen que estar los cuatro encendidos: empleados, incapacidades y seguimiento le preguntan a `auth` si el usuario tiene sesión, y además incapacidades y seguimiento se consultan entre sí.

2. Abre `frontend/app_IncaMed/html/index.html` en el navegador.

3. Entra con `admin` / `admin123` o con `gestionhumana` / `gh123`.

## Qué hay en cada carpeta

```
MicroMedicos/
├── backend/                  los 4 microservicios (PHP + Slim + Eloquent)
│   ├── auth_ms/              usuarios, login, logout y validación de sesión   (8091)
│   ├── empleados_ms/         empleados                                        (8081)
│   ├── incapacidades_ms/     incapacidades                                    (8071)
│   └── seguimiento_ms/       historial y cambios de estado                    (8061)
└── frontend/app_IncaMed/     esta aplicación
    ├── html/                 las pantallas
    ├── css/                  el aspecto
    ├── images/               el logo
    └── js/                   la lógica
        ├── services/         lo que habla con el backend
        ├── components/       lo que dibuja en pantalla
        └── *.js              el comportamiento de cada página
```

## Códigos de respuesta

Cuando algo falla, el backend responde con uno de estos códigos y un mensaje en JSON:

| Código | Qué significa |
|---|---|
| 200 / 201 | Todo bien / se creó |
| 401 | No hay sesión, la sesión se cerró o las credenciales son incorrectas |
| 403 | El usuario está inactivo |
| 404 | Lo que se busca no existe |
| 409 | Ya existe (documento, correo o usuario) o la incapacidad se cruza con otra en las mismas fechas |
| 422 | Faltan campos o los datos no son válidos |
| 502 / 503 | Otro microservicio respondió mal o está apagado |
