# EduMentor RAG: versión Laravel 12

Grupo 03, Aplicaciones Distribuidas I (UNS). Este paquete solo trae los archivos propios del proyecto. El esqueleto de Laravel y `vendor/` se instalan con Composer.

**Sistema desplegado:** https://aplicacionesdistribuidas.solucionesinformaticas.pe/ad1/Grupo03_EduMentor/UNIDAD_III/02_Codigo_Fuente/

## Requisitos

- PHP 8.4 o superior, con pdo_mysql, mbstring, openssl y fileinfo (las dependencias de `vendor/` exigen PHP 8.4)
- Composer 2
- MySQL o MariaDB (XAMPP sirve)

## Instalación local

1. Crear un Laravel limpio:
   ```bash
   composer create-project laravel/laravel:^12.0 edumentor
   ```
2. Copiar el contenido de esta carpeta encima del proyecto creado y aceptar reemplazar los archivos (`bootstrap/app.php`, `routes/web.php`, etc.).
3. Borrar el modelo y las migraciones de ejemplo, porque la base de datos ya existe:
   ```bash
   rm app/Models/User.php
   rm database/migrations/*.php
   ```
   En Windows se pueden borrar desde el explorador.
4. Importar `database/edumentor.sql` en phpMyAdmin (base `edumentor`). **No ejecutar `php artisan migrate`.**
5. Copiar `.env.example` a `.env`, revisar los datos de la base y generar la clave:
   ```bash
   php artisan key:generate
   ```
6. Si hay archivos PDF/DOCX de la versión anterior (carpeta `uploads/`), copiarlos a `storage/app/private/materiales/`.
7. Levantar el servidor:
   ```bash
   php artisan serve
   ```
   Abrir http://localhost:8000 e ingresar con uno de los usuarios de prueba.

## Usuarios de prueba

Cuentas de demostración incluidas en `database/edumentor.sql` (datos ficticios):

| Rol | Nombre | Correo | Contraseña | Cursos |
|---|---|---|---|---|
| Administrador | Administrador EduMentor | `admin@uns.edu.pe` | `admin123` | — |
| Docente | Jorge Martin Torres Gutierres | `docente@uns.edu.pe` | `docente123` | Aplicaciones Distribuidas I |
| Docente | Rosa Paredes Vega | `docente2@uns.edu.pe` | `docente123` | Base de Datos II, Ingeniería de Software |
| Docente | Fernando Salinas Huamán | `docente3@uns.edu.pe` | `docente123` | Comunicación de Datos |
| Docente | Patricia Vásquez León | `docente4@uns.edu.pe` | `docente123` | Sistemas de Información II |
| Docente | Martín Ruiz Castañeda | `docente5@uns.edu.pe` | `docente123` | Arquitectura de Software |
| Estudiante | Ana Torres Salazar | `estudiante@uns.edu.pe` | `estudiante123` | Aplicaciones Distribuidas I, Base de Datos II |
| Estudiante | Luis Castillo Reyes | `estudiante2@uns.edu.pe` | `estudiante123` | Ingeniería de Software |
| Estudiante | María Fernanda Quispe Rojas | `estudiante3@uns.edu.pe` | `estudiante123` | Aplicaciones Distribuidas I, Base de Datos II, Sistemas de Información II |
| Estudiante | José Antonio Gutiérrez Silva | `estudiante4@uns.edu.pe` | `estudiante123` | Aplicaciones Distribuidas I, Ingeniería de Software, Sistemas de Información II |
| Estudiante | Lucía Rodríguez Chávez | `estudiante5@uns.edu.pe` | `estudiante123` | Aplicaciones Distribuidas I, Base de Datos II, Arquitectura de Software |
| Estudiante | Diego Alonso Flores Medina | `estudiante6@uns.edu.pe` | `estudiante123` | Aplicaciones Distribuidas I, Ingeniería de Software, Arquitectura de Software |
| Estudiante | Valeria Sánchez Cruz | `estudiante7@uns.edu.pe` | `estudiante123` | Aplicaciones Distribuidas I, Comunicación de Datos, Arquitectura de Software |
| Estudiante | Kevin Ramírez Espinoza | `estudiante8@uns.edu.pe` | `estudiante123` | Aplicaciones Distribuidas I, Comunicación de Datos, Arquitectura de Software |
| Estudiante | Camila Herrera Polo | `estudiante9@uns.edu.pe` | `estudiante123` | Base de Datos II, Comunicación de Datos, Arquitectura de Software |
| Estudiante | Bruno Vargas Delgado | `estudiante10@uns.edu.pe` | `estudiante123` | Base de Datos II, Ingeniería de Software, Sistemas de Información II |

*(Son cuentas de demostración. Salvo la del docente del curso, los nombres son ficticios.)*

- El estudiante solo ve los cursos que el docente le asignó. Para probar el asistente, ingresar como `estudiante@uns.edu.pe`, que ya tiene cursos asignados.
- Son contraseñas de demostración: en un uso real deben cambiarse desde el módulo **Usuarios** del administrador.

## Puntos importantes

- **La base de datos no cambia.** Los modelos Eloquent usan las tablas existentes (`usuarios`, `cursos`, `materiales`, `fragmentos`, `consultas`, etc.).
- La sesión y la caché se guardan en archivos (`SESSION_DRIVER=file`, `CACHE_STORE=file`). Si se dejan en `database`, Laravel pediría tablas que no están en el script.
- La contraseña de la base va solo en `.env`, que Laravel ya excluye de Git. Reemplaza al antiguo `database/config.local.php`.
- Si la hora aparece desfasada, en `config/app.php` poner `'timezone' => 'America/Lima'`.

## Estructura

| Antes (PHP plano)      | Ahora (Laravel)                                  |
|------------------------|--------------------------------------------------|
| `login.php`            | `AuthController` + `auth/login.blade.php`        |
| `dashboard.php`        | `PanelController` + `panel.blade.php`            |
| `cursos.php`           | `CursoController` + `cursos/*`                   |
| `estudiantes.php`      | `EstudianteCursoController`                      |
| `materiales.php`, `archivo.php` | `MaterialController`                    |
| `asistente.php`, `backend/api.php` | `AsistenteController` + `AsistenteService` |
| `historial.php`        | `HistorialController` + `ConsultaService`        |
| `evaluaciones.php`     | `EvaluacionController` + `EvaluacionService`     |
| `estadisticas.php`     | `EstadisticaController` + `EstadisticasService`  |
| `usuarios.php`         | `UsuarioController`                              |
| `backend/auth.php` (roles) | middlewares `rol` y `cuenta.activa`          |

## Procesamiento documental

Al cargar un material, `app/Services/ProcesadorDocumentos.php` extrae el texto del archivo y lo divide en fragmentos de unos 300 a 1200 caracteres, que se guardan en `fragmentos` (base de conocimiento del asistente).

- **DOCX:** se lee con la extensión `zip` de PHP (habilitar `extension=zip` en php.ini si no lo está).
- **PDF:** requiere la librería `smalot/pdfparser`:
  ```bash
  composer require smalot/pdfparser
  ```
- Los PDF escaneados no tienen texto; para esos se usa el campo opcional "Texto adicional".
- Los materiales cargados antes de esta versión sin fragmentos muestran **Sin procesar** y un botón **Procesar archivo**.

## Asistente con IA (RAG con Gemini)

- `app/Services/RecuperadorService.php`: busca hasta `RAG_TOP_K` fragmentos del curso con el índice FULLTEXT `ft_fragmentos_texto`.
- `app/Services/GeminiClient.php`: llama a la API de Gemini (`gemini-3.1-flash-lite`).
- `app/Services/AsistenteService.php`: arma el prompt, exige citas [n], detecta la abstención (`SIN_INFORMACION`) y guarda solo las fuentes citadas. Si Gemini falla o no hay API key, responde con el motor de palabras clave.
- En `consultas` se registra `modalidad` (`rag` o `palabras_clave`), modelo, temperatura, max_tokens, top_k, tiempo y abstención. No se modificó la base de datos.

Prueba desde la terminal (no guarda nada):

```bash
php artisan edumentor:probar-ia
php artisan edumentor:probar-ia 1 "¿Qué es una arquitectura cliente-servidor?"
```

Los errores de Gemini quedan en `storage/logs/laravel.log`.

## Despliegue en el hosting (resumen)

- Subir el proyecto completo, incluido `vendor/` (en el hosting normalmente no hay Composer).
- La carpeta pública es `public/`. Si el servidor no permite apuntar a ella, se usa un `.htaccess` en la raíz que redirija a `public/`.
- Crear allí un `.env` con los datos de la base del hosting, `APP_ENV=production`, `APP_DEBUG=false` y la `APP_URL` real.
- `storage/` y `bootstrap/cache/` deben tener permisos de escritura.
