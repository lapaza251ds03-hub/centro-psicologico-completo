# Sistema Web de Gestión para Centro Psicológico Integral

Aplicación web backend desarrollada en **Laravel 13** y **PostgreSQL** (con **Pico CSS** y **Vue.js**) para automatizar y centralizar la gestión administrativa, operativa y clínica de un Centro Psicológico Integral: control de acceso cerrado por roles, registro de pacientes con control de apoderados y consentimiento informado, administración del equipo terapéutico por grupo etario, programación de citas en bloques de 60 minutos sin solapamientos, evaluaciones clínicas confidenciales y reportes consolidados.

- **Autor:** Luis Ruben Apaza Condori
- **Unidad Didáctica:** DSI406 · Tecnología Backend
- **Repositorio:** `https://github.com/lapaza251ds03-hub/centro-psicologico-completo`

---

## Requisitos del Entorno

- **PHP:** 8.3 o superior con las extensiones `pdo_pgsql` y `pgsql` activadas.
- **Composer:** 2.x.
- **Base de datos:** PostgreSQL 16 o superior activo (mediante Laragon o servicio local).
- **Control de versiones:** Git.

---

## Instalación y Despliegue Local

### 1. Clonar el repositorio e instalar dependencias
Abre la terminal en la carpeta raíz de tu servidor web (`C:\laragon\www`) y ejecuta los siguientes comandos:

```bash
cd C:\laragon\www
git clone [https://github.com/lapaza251ds03-hub/centro-psicologico-completo.git](https://github.com/lapaza251ds03-hub/centro-psicologico-completo.git) sistema-psicologia
cd C:\laragon\www\sistema-psicologia
composer install
copy .env.example .env
```

### 2. Configurar las variables de entorno
Crea una base de datos vacía en PostgreSQL llamada `psicologia_db` con codificación `UTF8` desde pgAdmin. Luego, abre el archivo `.env` en la raíz del proyecto y actualiza la conexión a la base de datos junto con la configuración regional para datos peruanos:

```env
APP_NAME="Centro Psicológico Integral"
APP_TIMEZONE=America/Lima
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_FAKER_LOCALE=es_PE

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=psicologia_db
DB_USERNAME=postgres
DB_PASSWORD=tu_contraseña_de_postgres
```

*(Nota: En `.env.example` deja `DB_PASSWORD=` en blanco por seguridad).*

### 3. Generar clave de aplicación y poblar la base de datos
Ejecuta los siguientes comandos para generar la llave de seguridad, limpiar la caché, crear las 5 tablas del sistema y cargar los datos institucionales de prueba:

```bash
php artisan key:generate
php artisan config:clear
php artisan migrate:fresh --seed
```

### 4. Levantar el servidor local
Inicia el servidor de desarrollo de Laravel (o accede mediante el virtual host `http://sistema-psicologia.test` en Laragon):

```bash
php artisan serve
```

---

## Datos de Prueba (Seeder)

Comando para reconstruir y poblar la base de datos: `php artisan migrate:fresh --seed`

Todas las cuentas generadas por el *seeder* comparten la contraseña **`password`**:

| Usuario | Rol | Estado | Contraseña |
| :--- | :--- | :--- | :--- |
| `admin@centropsicologico.pe` | `admin` (Administrador) | `activo` | `password` |
| `psicologo@centropsicologico.pe` | `psicologo` (Psicólogo) | `activo` | `password` |
| `recepcion@centropsicologico.pe` | `recepcionista` (Recepción) | `activo` | `password` |
| `pendiente@centropsicologico.pe` | `psicologo` (Solicitante)* | `pendiente` | `password` |

*\*Cuenta en estado `pendiente` incluida para probar el flujo de aprobación administrativa (RF02 / RN01).*

---

## Actores y Matriz de Permisos por Rol

### Roles Institucionales
- **Administrador (`admin`):** Director o encargado del Centro Integral. Gestiona usuarios, aprueba solicitudes de acceso, administra terapeutas, accede a reportes globales y tiene control total sobre el sistema.
- **Psicólogo (`psicologo`):** Profesional de la salud mental. Consulta su agenda diaria, registra evaluaciones/sesiones psicológicas y revisa el historial clínico evolutivo de sus pacientes.
- **Recepcionista (`recepcionista`):** Personal de admisión y agenda. Registra y actualiza pacientes, consulta disponibilidad terapéutica y programa, confirma o cancela citas.

### Matriz de Permisos

| Acción | Administrador (`admin`) | Psicólogo (`psicologo`) | Recepcionista (`recepcionista`) | Requerimiento |
|--------|:-----------------------:|:-----------------------:|:-------------------------------:|:-------------:|
| Iniciar y cerrar sesión / Solicitar acceso | ✔ | ✔ | ✔ | RF01, RF03 |
| Gestionar usuarios y aprobar solicitudes de acceso | ✔ | ✖ | ✖ | RF02, RN01 |
| Listar y buscar pacientes (por DNI o apellidos) | ✔ | ✔ | ✔ | RF06 |
| Registrar y editar pacientes (apoderado y consentimiento) | ✔ | ✖ | ✔ | RF04, RF05, RN03 |
| Inactivar pacientes (sin citas pendientes y >1 año inactivo) | ✔ | ✖ | ✔ | RF05, RN03 |
| Gestionar planilla y disponibilidad del equipo terapéutico | ✔ | ✖ | ✖ | RF07, RN04 |
| Consultar directorio de psicólogos (triaje por grupo etario) | ✔ | ✖ | ✔ | RF08, RN05 |
| Programar citas en bloques de 60 min (sin cruces) | ✔ | ✖ | ✔ | RF09, RF10, RN06, RN07 |
| Actualizar estado de citas y consultar agenda diaria | ✔ | ✔ | ✔ | RF11, RN08 |
| Registrar evaluaciones clínicas de citas confirmadas | ✖ | ✔ | ✖ | RF12, RN08 |
| Consultar historial clínico evolutivo confidencial | ✔ | ✔ | ✖ | RF13, RN09 |
| Eliminar registros clínicos del historial | ✔ | ✖ | ✖ | RN09 |
| Ver resumen estadístico en Dashboard | ✔ | ✔ | ✔ | RF15 |
| Exportar reportes consolidados (CSV / PDF) y API REST | ✔ | ✖ | ✖ | RF14 |

---

## Arquitectura de Datos (PostgreSQL)

El esquema relacional consta de **5 tablas** principales:

| Tabla | Columnas Principales | Restricciones y Reglas de Negocio |
| :--- | :--- | :--- |
| `users` | `id`, `dni`, `name`, `email`, `password`, `rol`, `estado` | `dni` char(8) UNIQUE; `rol` ENUM (`admin`, `psicologo`, `recepcionista`); `estado` ENUM (`pendiente`, `activo`, `inactivo`). |
| `psicologos` | `id`, `user_id`, `dni`, `nombres`, `apellidos`, `especialidad`, `grupo_etario`, `colegiatura`, `activo` | `user_id` FK nullable UNIQUE (`nullOnDelete`); `dni` y `colegiatura` (C.Ps.P.) UNIQUE; `grupo_etario` ENUM (`ninos`, `adolescentes`, `adultos`, `adulto_mayor`). |
| `pacientes` | `id`, `dni`, `nombres`, `apellidos`, `fecha_nacimiento`, `sexo`, `telefono`, `motivo_consulta`, `apoderado_nombre`, `apoderado_dni`, `consentimiento_informado`, `activo` | `dni` char(8) UNIQUE; datos de apoderado obligatorios para menores de 18 años; bandera `activo` para inactivación lógica sin borrado físico. |
| `citas` | `id`, `paciente_id`, `psicologo_id`, `fecha_hora`, `fecha_hora_fin`, `modalidad`, `tipo_sesion`, `estado` | FK con `restrictOnDelete()`; bloques fijos de +60 minutos; índices compuestos en `(psicologo_id, fecha_hora)` y `(paciente_id, fecha_hora)`. |
| `evaluaciones_clinicas` | `id`, `cita_id`, `diagnostico_presuntivo`, `evolucion_terapeutica`, `pruebas_aplicadas`, `observaciones_confidenciales` | `cita_id` FK UNIQUE con `restrictOnDelete()` (relación 1:1, máximo una ficha por cita atendida). |

---

## Requerimientos Funcionales y Reglas de Negocio

### Requerimientos Funcionales (RF01 – RF15)
- **RF01:** Inicio y cierre de sesión con correo y contraseña, incluyendo formulario público de solicitud de acceso para nuevo personal.
- **RF02:** Gestión de cuentas del personal: aprobación de solicitudes, asignación de rol (`admin`, `psicologo`, `recepcionista`), registro directo, desactivación temporal o baja.
- **RF03:** Redirección automática al panel según rol tras iniciar sesión y bloqueo de rutas/acciones no autorizadas mediante middleware.
- **RF04:** Registro de pacientes con DNI, datos personales, motivo de consulta, datos de apoderado (menores de edad) y consentimiento informado.
- **RF05:** Edición de datos de pacientes e inactivación lógica condicionada a no tener citas pendientes y registrar más de 1 año sin actividad.
- **RF06:** Listado y búsqueda paginada de pacientes filtrando por DNI o apellidos.
- **RF07:** Gestión de la planilla de psicólogos: DNI, especialidad (`Clínica`, `Infantil`, `Pareja y Familia`, `Neuropsicología`, `Educativa`), grupo etario, colegiatura C.Ps.P. y estado laboral.
- **RF08:** Consulta del directorio terapéutico con especialidades, grupos etarios y disponibilidad para triaje.
- **RF09:** Programación de citas validando compatibilidad etaria, fecha, hora, modalidad (`presencial` o `virtual`) y tipo de sesión.
- **RF10:** Rechazo automático de solapamientos dentro del bloque de 60 minutos para el mismo psicólogo o paciente.
- **RF11:** Actualización de estado de cita (`pendiente`, `confirmada`, `atendida`, `cancelada`) y consulta de agenda diaria por especialista.
- **RF12:** Registro de ficha de evaluación psicológica en citas confirmadas (diagnóstico presuntivo, evolución, pruebas y observaciones confidenciales).
- **RF13:** Consulta paginada y filtrada del historial clínico evolutivo restringida exclusivamente al área clínica y administración.
- **RF14:** Exposición de API REST protegida (`/api/v1`) y exportación de reportes consolidados de atenciones en formato CSV o PDF.
- **RF15:** Dashboard inicial con resumen estadístico en tiempo real de citas del día y total de pacientes registrados.

### Reglas de Negocio (RN01 – RN09)
- **RN01 (Planilla Cerrada):** Ningún usuario ingresa sin estado `activo` aprobado por el Administrador.
- **RN02 (Identidad Única):** El DNI tiene exactamente 8 dígitos numéricos y es único en pacientes y equipo terapéutico.
- **RN03 (Inactivación Lógica):** No existe borrado físico de pacientes; solo pasan a `inactivo` sin citas pendientes y con más de 1 año sin actividad.
- **RN04 (Disponibilidad Laboral):** Psicólogos en estado `inactivo` (vacaciones/licencia) no pueden recibir nuevas citas.
- **RN05 (Triaje Etario):** La edad del paciente debe coincidir con el grupo etario del psicólogo (`ninos`: 0–11, `adolescentes`: 12–17, `adultos`: 18–59, `adulto_mayor`: 60+).
- **RN06 (Bloques de 1 Hora):** Cada cita reserva 60 minutos fijos; cerrar una cita antes de tiempo no libera el margen restante para cruces.
- **RN07 (Control Temporal):** No se permiten citas en fechas u horas anteriores al momento actual del servidor.
- **RN08 (Inmutabilidad Clínica):** Solo citas `confirmadas` permiten evaluación clínica; al guardarla pasan a `atendida`. Citas `atendidas` o `canceladas` no son editables.
- **RN09 (Confidencialidad):** Recepción tiene bloqueado el acceso a evaluaciones clínicas e historial diagnóstico; solo el Administrador puede eliminar registros del historial.

---

## Sincronización entre Computadoras (Flujo Git)

### Al empezar a trabajar en otra PC
Descarga los últimos cambios del repositorio, actualiza librerías y aplica nuevas migraciones (o usa `migrate:fresh --seed` si deseas reiniciar los datos de prueba):

```bash
git pull origin main
composer install
php artisan migrate
```

### Al terminar tus cambios
Guarda tu progreso en el historial local y súbelo al repositorio remoto:

```bash
git add .
git commit -m "tipo: descripción breve del cambio"
git push origin main
```
````