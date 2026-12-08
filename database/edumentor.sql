-- =====================================================================
-- EduMentor RAG - Script de base de datos (versión 2, tras observaciones)
-- Grupo 03 - Aplicaciones Distribuidas I - UNS
--
-- Cambios respecto a la versión 1:
--   * Tablas nuevas (2): estudiante_curso y pregunta_opciones.
--   * usuarios.rol: el rol 'admin' gestiona las cuentas de usuario.
--   * usuarios.activo: las cuentas se desactivan en lugar de borrarse.
--   * cursos.codigo: ahora es UNIQUE.
--   * cursos.eliminado_en: un curso con consultas se archiva (eliminación
--     lógica); uno sin consultas se elimina físicamente desde la aplicación.
--   * materiales.eliminado_en: eliminación lógica (conserva la trazabilidad).
--   * consulta_fuentes: FK a fragmentos con RESTRICT y columnas puntaje/posicion.
--   * consultas: columnas de registro experimental (modalidad, parámetros,
--     tiempo_ms, abstencion, es_experimento).
--   * preguntas_banco: se eliminan opcion_correcta y opciones_incorrectas
--     (pasan a pregunta_opciones -> cumple 1FN).
--   * estudiante_curso guarda el resumen de evaluación (intentos, última y
--     mejor nota) para el seguimiento del estudiante.
--
-- El script es autocontenido: se ejecuta completo sobre un servidor MySQL
-- sin errores de integridad referencial.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS edumentor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edumentor;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS pregunta_opciones;
DROP TABLE IF EXISTS preguntas_banco;
DROP TABLE IF EXISTS valoraciones;
DROP TABLE IF EXISTS consulta_fuentes;
DROP TABLE IF EXISTS consultas;
DROP TABLE IF EXISTS fragmentos;
DROP TABLE IF EXISTS materiales;
DROP TABLE IF EXISTS estudiante_curso;
DROP TABLE IF EXISTS cursos;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Usuarios y roles
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(100) NOT NULL UNIQUE,
  clave VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt de la contraseña',
  rol ENUM('docente','estudiante','admin') NOT NULL DEFAULT 'estudiante',
  activo TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 = cuenta desactivada (no puede iniciar sesión)',
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Cursos
CREATE TABLE cursos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  docente_id INT NOT NULL,
  codigo VARCHAR(10) NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  ciclo TINYINT,
  descripcion TEXT,
  eliminado_en DATETIME NULL COMMENT 'Curso archivado: NULL = activo',
  UNIQUE KEY uq_cursos_codigo (codigo),
  FOREIGN KEY (docente_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- 3. Estudiantes asignados a cada curso (NUEVA)
--    Define qué cursos puede consultar cada estudiante y guarda el resumen
--    de su desempeño en las evaluaciones del curso.
CREATE TABLE estudiante_curso (
  estudiante_id INT NOT NULL,
  curso_id INT NOT NULL,
  asignado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  intentos INT NOT NULL DEFAULT 0,
  ultima_nota DECIMAL(4,1) NULL,
  mejor_nota DECIMAL(4,1) NULL,
  ultimo_intento_en DATETIME NULL,
  PRIMARY KEY (estudiante_id, curso_id),
  FOREIGN KEY (estudiante_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
);

-- 4. Materiales académicos autorizados
CREATE TABLE materiales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  curso_id INT NOT NULL,
  titulo VARCHAR(150) NOT NULL,
  unidad VARCHAR(60),
  tipo VARCHAR(50) DEFAULT 'Separata',
  archivo VARCHAR(255) NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  eliminado_en DATETIME NULL COMMENT 'Eliminación lógica: NULL = activo',
  FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
);

-- 5. Fragmentos (base de conocimiento del asistente)
CREATE TABLE fragmentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  material_id INT NOT NULL,
  pagina INT,
  texto TEXT NOT NULL,
  FULLTEXT KEY ft_fragmentos_texto (texto),
  FOREIGN KEY (material_id) REFERENCES materiales(id) ON DELETE CASCADE
);

-- 6. Consultas al asistente (con registro experimental)
CREATE TABLE consultas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT NOT NULL,
  curso_id INT NOT NULL,
  pregunta TEXT NOT NULL,
  respuesta TEXT,
  modalidad ENUM('palabras_clave','llm_base','rag') NOT NULL DEFAULT 'palabras_clave',
  modelo VARCHAR(80) NULL COMMENT 'Modelo de lenguaje usado (NULL en palabras_clave)',
  temperatura DECIMAL(3,2) NULL,
  max_tokens INT NULL,
  top_k TINYINT NULL COMMENT 'Fragmentos recuperados como máximo',
  umbral DECIMAL(4,2) NULL COMMENT 'Umbral mínimo de coincidencia',
  tiempo_ms INT NULL COMMENT 'Tiempo de procesamiento en milisegundos',
  abstencion TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = el sistema respondió que no hay información',
  es_experimento TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = consulta del conjunto de prueba',
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (estudiante_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
);

-- 7. Fuentes usadas en cada consulta (N:M)
--    RESTRICT hacia fragmentos: un fragmento citado no puede borrarse,
--    así se conserva la trazabilidad histórica de las respuestas.
CREATE TABLE consulta_fuentes (
  consulta_id INT NOT NULL,
  fragmento_id INT NOT NULL,
  puntaje DECIMAL(6,2) NULL COMMENT 'Puntaje de relevancia en la recuperación',
  posicion TINYINT NULL COMMENT 'Orden del fragmento en el ranking',
  PRIMARY KEY (consulta_id, fragmento_id),
  FOREIGN KEY (consulta_id) REFERENCES consultas(id) ON DELETE CASCADE,
  FOREIGN KEY (fragmento_id) REFERENCES fragmentos(id) ON DELETE RESTRICT
);

-- 8. Valoraciones y reportes de calidad
CREATE TABLE valoraciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  consulta_id INT NOT NULL,
  utilidad ENUM('util','parcial','no_util') NULL,
  reporte ENUM('incorrecta','incompleta','fuente_no_relacionada','no_sustentada') NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_valoracion_consulta (consulta_id),
  FOREIGN KEY (consulta_id) REFERENCES consultas(id) ON DELETE CASCADE
);

-- 9. Banco de preguntas
CREATE TABLE preguntas_banco (
  id INT AUTO_INCREMENT PRIMARY KEY,
  curso_id INT NOT NULL,
  enunciado TEXT NOT NULL,
  explicacion TEXT NULL,
  FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
);

-- 10. Alternativas de cada pregunta (NUEVA, cumple 1FN)
CREATE TABLE pregunta_opciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pregunta_id INT NOT NULL,
  texto VARCHAR(255) NOT NULL,
  es_correcta TINYINT(1) NOT NULL DEFAULT 0,
  orden TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (pregunta_id) REFERENCES preguntas_banco(id) ON DELETE CASCADE
);

-- =====================================================================
-- DATOS DE PRUEBA (sintéticos, no corresponden a personas reales)
-- Contraseñas: docentes -> docente123 | estudiantes -> estudiante123 | admin -> admin123
-- Salvo el docente del curso (Mirko Manrique Ronceros), los nombres son ficticios.
-- =====================================================================

INSERT INTO usuarios (id, nombre, correo, clave, rol) VALUES
(1, 'Mirko Manrique Ronceros', 'docente@uns.edu.pe', '$2y$10$ky5FymM/XVOrAa2IymMWyu2Y6rYebRve3.HRKTkIntDyH.UHYRLZW', 'docente'),
(2, 'Ana Torres Salazar', 'estudiante@uns.edu.pe',  '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
(3, 'Rosa Paredes Vega',  'docente2@uns.edu.pe',    '$2y$10$ky5FymM/XVOrAa2IymMWyu2Y6rYebRve3.HRKTkIntDyH.UHYRLZW', 'docente'),
(4, 'Luis Castillo Reyes','estudiante2@uns.edu.pe', '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
-- Docentes adicionales
(5,  'Fernando Salinas Huamán',    'docente3@uns.edu.pe',     '$2y$10$ky5FymM/XVOrAa2IymMWyu2Y6rYebRve3.HRKTkIntDyH.UHYRLZW', 'docente'),
(6,  'Patricia Vásquez León',      'docente4@uns.edu.pe',     '$2y$10$ky5FymM/XVOrAa2IymMWyu2Y6rYebRve3.HRKTkIntDyH.UHYRLZW', 'docente'),
(7,  'Martín Ruiz Castañeda',      'docente5@uns.edu.pe',     '$2y$10$ky5FymM/XVOrAa2IymMWyu2Y6rYebRve3.HRKTkIntDyH.UHYRLZW', 'docente'),
-- Estudiantes adicionales
(8,  'María Fernanda Quispe Rojas', 'estudiante3@uns.edu.pe',  '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
(9,  'José Antonio Gutiérrez Silva','estudiante4@uns.edu.pe',  '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
(10, 'Lucía Rodríguez Chávez',      'estudiante5@uns.edu.pe',  '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
(11, 'Diego Alonso Flores Medina',  'estudiante6@uns.edu.pe',  '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
(12, 'Valeria Sánchez Cruz',        'estudiante7@uns.edu.pe',  '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
(13, 'Kevin Ramírez Espinoza',      'estudiante8@uns.edu.pe',  '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
(14, 'Camila Herrera Polo',         'estudiante9@uns.edu.pe',  '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
(15, 'Bruno Vargas Delgado',        'estudiante10@uns.edu.pe', '$2y$10$D7lcU2z9YhDIIuDP1IL66.18xS8irEaCeIUO0vQSmQLDzDjtgCryy', 'estudiante'),
-- Administrador (contraseña: admin123)
(16, 'Administrador EduMentor',     'admin@uns.edu.pe',        '$2y$10$O0ZUvTlLxYWKmqMAiHj3a.9VnXcdB.apKLdZNmKTfF3B1mdrEW28y', 'admin');

INSERT INTO cursos (id, docente_id, codigo, nombre, ciclo, descripcion) VALUES
(1, 1, '101234', 'Aplicaciones Distribuidas I', 6, 'Arquitecturas cliente-servidor, sistemas distribuidos, patrón MVC, API REST y servicios web.'),
(2, 3, '101235', 'Base de Datos II', 6, 'Optimización de consultas SQL, modelado relacional, normalización, transacciones ACID y NoSQL.'),
(3, 3, '101236', 'Ingeniería de Software', 6, 'Metodologías ágiles Scrum, requerimientos de software, pruebas unitarias y calidad.'),
(4, 5, '101237', 'Comunicación de Datos', 6, 'Modelo OSI y TCP/IP, medios de transmisión, codificación, modulación y diseño de redes.'),
(5, 6, '101238', 'Sistemas de Información II', 6, 'Metodologías RUP y XP, análisis y diseño de sistemas de información.'),
(6, 7, '101239', 'Arquitectura de Software', 6, 'Estilos y patrones arquitectónicos, arquitectura en capas, microservicios y atributos de calidad.');

-- Ana Torres: cursos 1 y 2 | Luis Castillo: solo curso 3 | demás estudiantes en varios cursos
INSERT INTO estudiante_curso (estudiante_id, curso_id, intentos, ultima_nota, mejor_nota, ultimo_intento_en) VALUES
(2, 1, 2, 13.3, 13.3, '2026-11-20 10:15:00'),
(2, 2, 0, NULL, NULL, NULL),
(4, 3, 0, NULL, NULL, NULL),
-- Aplicaciones Distribuidas I
(8, 1, 1, 20.0, 20.0, '2026-11-21 09:40:00'),
(9, 1, 3, 13.3, 13.3, '2026-11-22 18:05:00'),
(10, 1, 1, 6.7, 6.7, '2026-11-23 11:30:00'),
(11, 1, 0, NULL, NULL, NULL),
(12, 1, 0, NULL, NULL, NULL),
(13, 1, 0, NULL, NULL, NULL),
-- Base de Datos II
(8, 2, 0, NULL, NULL, NULL),
(10, 2, 0, NULL, NULL, NULL),
(14, 2, 0, NULL, NULL, NULL),
(15, 2, 0, NULL, NULL, NULL),
-- Ingeniería de Software
(9, 3, 0, NULL, NULL, NULL),
(11, 3, 0, NULL, NULL, NULL),
(15, 3, 0, NULL, NULL, NULL),
-- Comunicación de Datos
(12, 4, 0, NULL, NULL, NULL),
(13, 4, 0, NULL, NULL, NULL),
(14, 4, 0, NULL, NULL, NULL),
-- Sistemas de Información II
(8, 5, 0, NULL, NULL, NULL),
(9, 5, 0, NULL, NULL, NULL),
(15, 5, 0, NULL, NULL, NULL),
-- Arquitectura de Software
(10, 6, 0, NULL, NULL, NULL),
(11, 6, 0, NULL, NULL, NULL),
(12, 6, 0, NULL, NULL, NULL),
(13, 6, 0, NULL, NULL, NULL),
(14, 6, 0, NULL, NULL, NULL);

-- Los archivos físicos de estos materiales de ejemplo no se incluyen en uploads/
INSERT INTO materiales (id, curso_id, titulo, unidad, tipo, archivo) VALUES
(1, 1, 'Separata Unidad 1: Fundamentos de Arquitecturas Distribuidas', 'Unidad 1', 'Separata', 'separata_u1_sistemas_distribuidos.pdf'),
(2, 1, 'Diapositivas Unidad 2: Patrón MVC y APIs REST con PHP', 'Unidad 2', 'Diapositivas', 'diapositivas_u2_mvc_api_rest.pdf'),
(3, 2, 'Guía de Laboratorio: Normalización y Modelado ER', 'Unidad 1', 'Guía', 'guia_lab_bd2_modelado.pdf');

INSERT INTO fragmentos (id, material_id, pagina, texto) VALUES
(1, 1, 4, 'En la arquitectura cliente-servidor, un nodo central atiende solicitudes. En contraste, una arquitectura distribuida reparte la computación, el almacenamiento y la coordinación entre múltiples nodos que cooperan a través de una red sin un único punto de fallo.'),
(2, 1, 8, 'Las ventajas clave de las aplicaciones distribuidas incluyen alta disponibilidad, tolerancia a fallos y escalabilidad horizontal, permitiendo agregar más máquinas conforme crece la demanda del sistema.'),
(3, 2, 3, 'El patrón Modelo-Vista-Controlador (MVC) separa la aplicación en tres capas: el Modelo gestiona los datos y reglas de negocio, la Vista presenta la interfaz al usuario, y el Controlador coordina el flujo entre ambos procesando las peticiones HTTP.'),
(4, 2, 12, 'Una API REST utiliza métodos HTTP estándar (GET, POST, PUT, DELETE) e intercambia datos en formato JSON de forma desacoplada y sin estado entre clientes web, móviles y el servidor.'),
(5, 3, 2, 'La normalización de bases de datos minimiza la redundancia y evita anomalías de inserción, actualización y borrado mediante las formas normales 1FN, 2FN y 3FN.');

INSERT INTO consultas (id, estudiante_id, curso_id, pregunta, respuesta, modalidad, top_k, umbral, tiempo_ms, abstencion, es_experimento) VALUES
(1, 2, 1, '¿Cuál es la diferencia entre arquitectura cliente-servidor y arquitectura distribuida?', 'De acuerdo con el material oficial del curso (Unidad 1): En la arquitectura cliente-servidor, un nodo central atiende solicitudes. En contraste, una arquitectura distribuida reparte la computación, el almacenamiento y la coordinación entre múltiples nodos que cooperan a través de una red sin un único punto de fallo.', 'palabras_clave', 1, 0.50, 12, 0, 0),
(2, 2, 1, '¿Para qué sirve el patrón MVC?', 'De acuerdo con el material oficial del curso (Unidad 2): El patrón Modelo-Vista-Controlador (MVC) separa la aplicación en tres capas: el Modelo gestiona los datos y reglas de negocio, la Vista presenta la interfaz al usuario, y el Controlador coordina el flujo entre ambos procesando las peticiones HTTP.', 'palabras_clave', 1, 0.50, 9, 0, 0),
(3, 2, 1, '¿Qué es Kubernetes?', 'No se encontró información suficiente en los materiales académicos autorizados para Aplicaciones Distribuidas I.', 'palabras_clave', 1, 0.50, 7, 1, 0);

INSERT INTO consulta_fuentes (consulta_id, fragmento_id, puntaje, posicion) VALUES
(1, 1, 3.00, 1),
(2, 3, 2.00, 1);

INSERT INTO valoraciones (id, consulta_id, utilidad, reporte) VALUES
(1, 1, 'util', NULL),
(2, 2, 'util', NULL),
(3, 3, 'parcial', 'incompleta');

INSERT INTO preguntas_banco (id, curso_id, enunciado, explicacion) VALUES
(1, 1, '¿Cuál es la característica principal de una arquitectura distribuida?', 'Fuente: Separata Unidad 1 (pág. 4).'),
(2, 1, 'En el patrón MVC, ¿qué componente es responsable de gestionar las reglas del negocio y datos?', 'Fuente: Diapositivas Unidad 2 (pág. 3).'),
(3, 1, '¿Qué formato estándar de datos se utiliza usualmente en una API REST?', 'Fuente: Diapositivas Unidad 2 (pág. 12).');

INSERT INTO pregunta_opciones (pregunta_id, texto, es_correcta, orden) VALUES
(1, 'Los componentes y el cómputo se reparten en múltiples nodos interconectados.', 1, 1),
(1, 'Todo el procesamiento se concentra en una sola máquina sin conexión a red.', 0, 2),
(1, 'No utiliza protocolos de comunicación estándares.', 0, 3),
(1, 'Solo puede ejecutarse en dispositivos móviles.', 0, 4),
(2, 'El Modelo', 1, 1),
(2, 'La Vista', 0, 2),
(2, 'El Controlador', 0, 3),
(2, 'El Router HTTP', 0, 4),
(3, 'JSON (JavaScript Object Notation)', 1, 1),
(3, 'Binario no estructurado', 0, 2),
(3, 'Archivos INI planos', 0, 3),
(3, 'Imágenes comprimidas', 0, 4);

-- =====================================================================
-- CONSULTAS DE VERIFICACIÓN (para las evidencias del informe)
-- =====================================================================
-- SHOW TABLES;
-- SELECT 'usuarios' AS tabla, COUNT(*) AS registros FROM usuarios
-- UNION ALL SELECT 'cursos', COUNT(*) FROM cursos
-- UNION ALL SELECT 'estudiante_curso', COUNT(*) FROM estudiante_curso
-- UNION ALL SELECT 'materiales', COUNT(*) FROM materiales
-- UNION ALL SELECT 'fragmentos', COUNT(*) FROM fragmentos
-- UNION ALL SELECT 'consultas', COUNT(*) FROM consultas
-- UNION ALL SELECT 'consulta_fuentes', COUNT(*) FROM consulta_fuentes
-- UNION ALL SELECT 'valoraciones', COUNT(*) FROM valoraciones
-- UNION ALL SELECT 'preguntas_banco', COUNT(*) FROM preguntas_banco
-- UNION ALL SELECT 'pregunta_opciones', COUNT(*) FROM pregunta_opciones;
-- Esperado: 16, 6, 27, 3, 5, 3, 2, 3, 3, 12
