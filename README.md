# EduMentor RAG - Plataforma de Tutoría Académica

Plataforma web de apoyo académico donde los estudiantes hacen preguntas sobre sus cursos y el asistente busca la respuesta en el material que registró el docente, indicando de qué documento salió.

> **Primer avance:** el asistente funciona por búsqueda de palabras clave (línea base). La integración con un modelo de lenguaje (RAG) y la extracción automática del texto de PDF/DOCX están pendientes.

**Curso:** Aplicaciones Distribuidas I · **Grupo 03**
**Universidad Nacional del Santa** · E.P. Ingeniería de Sistemas e Informática
**Docente:** Dr. Mirko Manrique Ronceros

## Ejecutar: https://aplicacionesdistribuidas.solucionesinformaticas.pe/ad1/Grupo03_EduMentor/02_Codigo_Fuente/

## Cuentas de prueba

| Rol | Nombre | Correo | Contraseña | Cursos |
|---|---|---|---|---|
| Administrador | Administrador EduMentor | admin@uns.edu.pe | admin123 | — |
| Docente | Jorge Martin Torres Gutierres | docente@uns.edu.pe | docente123 | Aplicaciones Distribuidas I |
| Docente | Rosa Paredes Vega | docente2@uns.edu.pe | docente123 | Base de Datos II, Ingeniería de Software |
| Docente | Fernando Salinas Huamán | docente3@uns.edu.pe | docente123 | Comunicación de Datos |
| Docente | Patricia Vásquez León | docente4@uns.edu.pe | docente123 | Sistemas de Información II |
| Docente | Martín Ruiz Castañeda | docente5@uns.edu.pe | docente123 | Arquitectura de Software |
| Estudiante | Ana Torres Salazar | estudiante@uns.edu.pe | estudiante123 | Aplicaciones Distribuidas I, Base de Datos II |
| Estudiante | Luis Castillo Reyes | estudiante2@uns.edu.pe | estudiante123 | Ingeniería de Software |
| Estudiante | María Fernanda Quispe Rojas | estudiante3@uns.edu.pe | estudiante123 | Aplicaciones Distribuidas I, Base de Datos II, Sistemas de Información II |
| Estudiante | José Antonio Gutiérrez Silva | estudiante4@uns.edu.pe | estudiante123 | Aplicaciones Distribuidas I, Ingeniería de Software, Sistemas de Información II |
| Estudiante | Lucía Rodríguez Chávez | estudiante5@uns.edu.pe | estudiante123 | Aplicaciones Distribuidas I, Base de Datos II, Arquitectura de Software |
| Estudiante | Diego Alonso Flores Medina | estudiante6@uns.edu.pe | estudiante123 | Aplicaciones Distribuidas I, Ingeniería de Software, Arquitectura de Software |
| Estudiante | Valeria Sánchez Cruz | estudiante7@uns.edu.pe | estudiante123 | Aplicaciones Distribuidas I, Comunicación de Datos, Arquitectura de Software |
| Estudiante | Kevin Ramírez Espinoza | estudiante8@uns.edu.pe | estudiante123 | Aplicaciones Distribuidas I, Comunicación de Datos, Arquitectura de Software |
| Estudiante | Camila Herrera Polo | estudiante9@uns.edu.pe | estudiante123 | Base de Datos II, Comunicación de Datos, Arquitectura de Software |
| Estudiante | Bruno Vargas Delgado | estudiante10@uns.edu.pe | estudiante123 | Base de Datos II, Ingeniería de Software, Sistemas de Información II |

*(Son cuentas de demostración. Salvo la del docente del curso, los nombres son ficticios.)*

## Integrantes

* Luis Santiago Patricio Miranda (Coordinador)
* Eddy Joseph Giraldo Barreto
* Diego Jeanpiere Hinostroza Melo
* David Jesús Valverde Maldonado
* Victor Rodolfo Tufinio Moreno

## Funcionalidades

### Módulo Administrador
* **Usuarios:** Creación de cuentas de docentes y estudiantes, edición de nombre y correo, restablecimiento de contraseña y activación o desactivación de cuentas (no se eliminan, para conservar su historial). El administrador no accede a cursos ni al asistente.

### Módulo Docente
* **Cursos:** Registro, listado, edición y eliminación de las asignaturas que dicta. Un curso sin consultas se elimina por completo; si ya tiene consultas se archiva para conservar su historial.
* **Estudiantes:** Asignación y retiro de estudiantes por curso, con su resumen de evaluación.
* **Material académico:** Subida de archivos (PDF o DOCX), edición de sus datos (título, tipo y unidad), registro manual del contenido por fragmentos y retiro lógico de materiales (se conservan para el historial).
* **Banco de preguntas:** Creación, edición y eliminación de preguntas de práctica para cada curso.
* **Consultas:** Revisión de las preguntas que hacen los estudiantes.
* **Estadísticas:** Total de consultas, utilidad percibida de las respuestas y reportes de calidad.

### Módulo Estudiante
* **Asistente RAG:** Preguntas en lenguaje natural sobre el material de un curso.
* **Fuentes:** Cada respuesta muestra el documento, la unidad y la página usados.
* **Valoración:** Se puede marcar la respuesta como útil, parcialmente útil o no útil, y reportar si es incorrecta, incompleta, de fuente no relacionada o no sustentada.
* **Historial:** Consulta de preguntas y respuestas anteriores.
* **Evaluaciones:** Práctica con las preguntas del curso, calificación automática y resumen de intentos (cantidad, última y mejor nota).

## Cómo instalarlo

### Requisitos
* XAMPP (Apache, PHP y MySQL)
* Un navegador web
* Git (opcional, también sirve descargar el ZIP desde GitHub)

### Pasos
1. Copia la carpeta `edumentor` dentro de `C:\xampp\htdocs\`.
2. Abre el panel de XAMPP e inicia **Apache** y **MySQL**.
3. Entra a `http://localhost/phpmyadmin`, ve a la pestaña **Importar** y selecciona el archivo `database/edumentor.sql`. Esto crea la base de datos `edumentor` con sus tablas y datos de ejemplo.
4. Abre `http://localhost/edumentor/` e inicia sesión con una de las cuentas de prueba.

> Si vuelves a importar `edumentor.sql`, se borran los datos guardados y la base regresa a su estado inicial.

## Prueba rápida

1. Entra como docente y registra un curso nuevo en **Mis cursos**.
2. En **Material académico**, sube un archivo y pega parte de su texto (separa los párrafos con una línea en blanco).
3. En **Estudiantes**, asigna a `estudiante@uns.edu.pe` al curso nuevo.
4. Cierra sesión y entra como estudiante.
5. En **Asistente RAG**, elige el curso y pregunta algo del texto que pegaste.
6. Revisa la respuesta con su fuente, valórala y mírala en **Mi historial**.

Los datos se guardan en MySQL, puedes comprobarlos en phpMyAdmin dentro de la base `edumentor`.

## Estructura del proyecto

* `*.php` (login, cursos, materiales, asistente...): páginas que ve el usuario.
* `backend/`: lógica del sistema (sesión, acceso a datos, asistente y API en JSON).
* `database/`: script `edumentor.sql` y conexión a MySQL.
* `includes/`: menú y pie de página compartidos.
* `css/` y `js/`: estilos y comportamiento de la interfaz.
* `uploads/`: archivos subidos por el docente (acceso directo bloqueado con `.htaccess`).

## Arquitectura y Tecnologías

* **Lenguaje:** PHP
* **Base de Datos:** MySQL (XAMPP) con 10 tablas relacionadas
* **Acceso a datos:** PDO con consultas preparadas
* **Frontend:** HTML5, CSS3 y JavaScript
* **Sesiones y roles:** control de acceso diferenciado para administrador, docente y estudiante
* **Conexión a la base de datos:** única y reutilizada (patrón Singleton, en `conexion.php`)
* **Control de versiones:** Git / GitHub

## Base de datos

Tablas: `usuarios`, `cursos`, `estudiante_curso`, `materiales`, `fragmentos`, `consultas`, `consulta_fuentes`, `valoraciones`, `preguntas_banco` y `pregunta_opciones`.

* `estudiante_curso` define qué cursos ve cada estudiante y guarda su resumen de evaluación.
* `pregunta_opciones` guarda las alternativas de cada pregunta (una fila por alternativa).
* `consultas` registra la modalidad del asistente, sus parámetros, el tiempo de respuesta y si se abstuvo, para el experimento.
* Los materiales se retiran con eliminación lógica (`eliminado_en`), así no se pierden las fuentes de consultas anteriores.

La tabla `consulta_fuentes` une cada consulta con los fragmentos que sirvieron para responderla, y así se pueden mostrar las fuentes de cada respuesta.

## Si algo no funciona

* **"No se pudo conectar con la base de datos":** revisa que MySQL esté en verde en XAMPP y que hayas importado `edumentor.sql`.
* **La página no abre (error 404):** revisa que Apache esté en verde y que la carpeta se llame `edumentor` dentro de `htdocs`.
* **"Correo o contraseña incorrectos":** usa las cuentas de prueba tal cual están escritas o vuelve a importar el SQL.
* **No se puede subir un archivo:** verifica que exista la carpeta `uploads/` y que el archivo sea PDF o DOCX de hasta 10 MB.
* **MySQL no inicia:** otro programa puede estar usando el puerto 3306.
* **MySQL con contraseña:** la conexión usa `root` sin contraseña. Si la tuya tiene, edita `database/conexion.php` solo en tu computadora.

## Estado del proyecto (Primer avance)

### Ya funciona
* Navegación con menús según el rol y control de acceso en el servidor.
* Cada docente ve solo sus cursos y cada estudiante solo los cursos asignados.
* Registro de cursos, asignación de estudiantes, materiales (con archivo real), consultas, valoraciones, preguntas y resumen de evaluaciones en MySQL.
* Contraseñas guardadas con hash bcrypt.
* Token CSRF en todos los formularios y en las peticiones al asistente.
* Los archivos de `uploads/` no se pueden abrir por URL directa: se entregan con `archivo.php` solo a usuarios con acceso al curso.
* Estadísticas de uso por docente.

### Pendiente para los siguientes avances
* **Modelo de lenguaje:** integrar un LLM por API y compararlo (con y sin recuperación) contra la línea base actual.
* **Extracción automática del texto** de PDF y DOCX con su página real (hoy el texto se pega manualmente y el número de fragmento es correlativo).
* **Historial detallado de intentos** de evaluación (hoy se guarda un resumen por estudiante y curso).
* **Migración a Laravel** con patrón MVC.

## Datos

Los cursos, documentos, preguntas y consultas incluidos son **datos de ejemplo creados por el grupo**, no información real de estudiantes.
