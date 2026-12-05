# IncaMed – Frontend

Interfaz web de la app de gestión de incapacidades médicas de *Corporate Solutions*.
Está hecha solo con HTML5, CSS3 y JavaScript:
es un conjunto de archivos estáticos que el navegador abre y que consumen, con `fetch`,
los **4 microservicios** del backend.

---

## 1. Cómo ejecutarlo
 Son archivos: lo único que
tiene que estar encendido es el backend.

1. Enciende los 4 microservicios (cada uno en su carpeta de `backend/`, en una terminal distinta):

   | Microservicio | Puerto | Comando |
   |---|---|---|
   | `auth_ms` | 8091 | `php -S 127.0.0.1:8091 -t public` |
   | `empleados_ms` | 8081 | `php -S 127.0.0.1:8081 -t public` |
   | `incapacidades_ms` | 8071 | `php -S 127.0.0.1:8071 -t public` |
   | `seguimiento_ms` | 8061 | `php -S 127.0.0.1:8061 -t public` |

   Los **4 deben estar encendidos**: empleados, incapacidades y seguimiento le preguntan a `auth`
   si el usuario tiene sesión, e incapacidades y seguimiento se consultan entre sí.

2. Abre `frontend/app_IncaMed/html/index.html` en el navegador. 

3. Inicia sesión con `admin` / `admin123` o `gestionhumana` / `gh123`.

## 2. Qué hace cada carpeta

```
MicroMedicos/
├── backend/                  los 4 microservicios (PHP + Slim + Eloquent)
│   ├── auth_ms/              usuarios, login, logout, validación de sesión   (8091)
│   ├── empleados_ms/         CRUD de empleados                                (8081)
│   ├── incapacidades_ms/     CRUD de incapacidades                            (8071)
│   └── seguimiento_ms/       historial y cambios de estado                    (8061)
└── frontend/app_IncaMed/     esta aplicación
    ├── html/                 las 4 pantallas
    ├── css/                  el aspecto
    ├── images/               el logo
    └── js/                   la lógica
        ├── services/         hablan con el backend
        ├── components/       dibujan en pantalla
        └── *.js              lógica de cada página
```

### Códigos de respuesta

| Código | Significado |
|---|---|
| 200 / 201 | Correcto / creado |
| 401 | Sin sesión, sesión cerrada o credenciales incorrectas |
| 403 | Usuario inactivo |
| 404 | El registro no existe |
| 409 | Duplicado (documento, correo, usuario, o incapacidad en el mismo rango de fechas) |
| 422 | Datos inválidos o campos obligatorios faltantes |
| 502 / 503 | Otro microservicio respondió mal o está apagado |

