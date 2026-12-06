# Correcciones pendientes de auditoría

**Proyecto:** CEMJR — Centro de Especialidades Médicas Jehová Rafa  
**Componente inteligente:** AI-T4 / MIDI  
**Fecha:** 2026-12-06  
**Base revisada:** código local con los últimos fixes de hospitalización/facturación; el VPS debe desplegarse aparte.  
**Criterio:** esta lista incluye solo lo que **sigue abierto, parcial o pendiente de verificación**. No está dividida por bloques; se ordena por prioridad para que luego el equipo la reparta.

**Cómo se cierra un ítem:** código aplicado + prueba ejecutada + evidencia (log, captura, SQL o respuesta HTTP). Sin evidencia no se marca cerrado.

---

| # | Prioridad | ID | Módulo | Estado | Qué falta | Corrección concreta | Cómo se cierra / evidencia |
|---:|---|---|---|---|---|---|---|
| 1 | P0 | **SEC-01** | Facturación / tasa | Cerrado | La tasa de cambio puede fijarse desde el navegador y el servidor la usa como oficial. | Persistir la tasa oficial del día en servidor; que `ModeloFactura` use esa tasa y no la de sesión/manual. Si se permite tasa manual, restringirla a supervisor y guardar “tasa oficial” y “tasa aplicada” por separado. | **Evidencia (2026-12-06):** migración `009_tasa_cambio_oficial.sql`; `tasaOficialDelDia()` lee de `tasa_cambio`; `ModeloFactura` rechaza la factura sin tasa oficial y usa la persistida; `valorDolar` exige Administrador/Superadmin y guarda con origen `MANUAL`; `tests/tasa_oficial_seguridad_test.php` 8/8 y `tests/tasa_cambio_test.php` 55/55. |
| 2 | P0 | **SEC-02** | Recuperación de contraseña | Abierto | El código de recuperación móvil viaja dentro del JWT; el correo deja de ser segundo factor. | Guardar en servidor el hash del código, usuario, correo, expiración e intentos; devolver solo un identificador opaco; verificar contra servidor y marcar el token como de un solo uso; aplicar la misma política de contraseña que la web. | Decodificar el `resetToken` no revela el código; código incorrecto falla; código caduca y no se reutiliza. |
| 3 | P0 | **SEC-03** | JWT móvil | Abierto | Un usuario bloqueado o con rol cambiado conserva su JWT hasta 36 h. | En cada petición móvil validar `usuario.estado='ACT'` y el rol actual en BD; invalidar token al bloquear, cambiar rol o contraseña. | Usuario bloqueado: siguiente petición móvil recibe 401; cambio de rol aplica en la siguiente petición. |
| 4 | P0 | **SEC-04** | Usuarios / roles | Abierto | Un Administrador puede crear o promover un Superadmin. | Validar el rol destino en `registrarAdmin`, `editarUsuario` y `editarAdministrador`; solo un Superadmin puede asignar Superadmin; registrar rol anterior/nuevo en bitácora. | Petición de Administrador con `id_rol` Superadmin responde 403/409; Superadmin sí puede. |
| 5 | P0 | **SEC-05** | Sesión web | Cerrado | El redirect por token inválido no detiene la ejecución; la lista negra no invalida la sesión web. | Añadir `exit` tras `header("location: /")`; comparar tokens con `hash_equals`; filtrar `usuario.estado='ACT'`; limpiar/rotar `token_session` al bloquear. | **Evidencia (2026-12-06):** `Rutas::invalidarSesionWeb()` destruye la sesión y termina con `exit`; `hash_equals`; `datosSesionWeb()` filtra `estado='ACT'`; bloquear/desactivar limpia `token_session`; `tests/sesion_web_seguridad_test.php` 11/11. |
| 6 | P0 | **DEF-P01** | Pacientes | Abierto | `ModeloPacientes::insertar()` devuelve `getMessage()` y el controlador publica `SQLSTATE`. | Mensaje genérico al cliente; registrar detalle SQL en `error_log`; nunca devolver nombre de columna, tabla o traza. | POST con `direccion` de 70.000 caracteres: 409 genérico, sin `SQLSTATE`; el detalle queda en log. |
| 7 | P0 | **API-1.4 / SEC-08** | API móvil / login | Abierto | Rate limit evade con `X-Forwarded-For`; contador no atómico; no hay bloqueo por cuenta. | Usar `REMOTE_ADDR` o proxy allowlisted; contador atómico (`INSERT ... ON DUPLICATE KEY` o Redis); agregar columnas `intentos_fallidos`, `bloqueado_hasta`, `ultimo_intento`; backoff por usuario. | Rotar `X-Forwarded-For` no evita el límite; 65 concurrentes no pasan todas; N fallos por usuario bloquean. |
| 8 | P0 | **VPS-BACKUP** | VPS / continuidad | Parcial | A6 implementado en local sin commit; no hay cron, copia externa, restauración ni retención. | Commit del módulo de respaldo; probar respaldo completo sin binlog; programar cron; copiar fuera del VPS; restaurar en staging; definir retención 30/90 días. | Log de respaldo, archivo ZIP válido, restauración exitosa y documento de retención. |
| 9 | P0 | **VPS-3.3** | VPS / MariaDB | Abierto | `Db.php` conecta sin SSL; falta `require_secure_transport`. | Configurar TLS en MariaDB y PDO con CA; activar `require_secure_transport`; documentar certificados. | Conexión con TLS exitosa; conexión sin TLS rechazada. |
| 10 | P0 | **VPS-1.4** | VPS / permisos | Riesgo aceptado | `cemjr_app` existe, pero los grants incluyen `CREATE`, `DROP`, `ALTER`, `EVENT`, `TRIGGER`; falta confirmar VPS. | Revisar `SHOW GRANTS`; reducir a DML + `EXECUTE` + vistas necesarias; separar usuario de respaldo si hace falta; aplicar en VPS. | **Decisión (2026-12-06):** se mantiene `cemjr_app` con los grants actuales; `root` queda reservado para restauración. No se separa usuario de respaldo. Riesgo aceptado por el responsable. |
| 11 | P0 | **DEF-C01** | Citas | Cerrado | Se pueden borrar citas `Realizadas`, repetir el borrado y el botón sigue visible en Realizadas. | Validar estado en `eliminarCitaPrivada()`; solo `Pendiente`; segundo borrado 409; ocultar botón en Realizadas. | **Evidencia (2026-12-06):** `eliminarCitaPrivada()` valida estado y `rowCount`; segunda eliminación 409; UI oculta el botón en Realizadas; `tests/citas_p0_test.php` 18/18. |
| 12 | P0 | **DEF-C04** | Citas | Cerrado | `guardarCita` confirma cualquier reserva `Reservado` del slot sin validar dueño ni paciente. | Agregar propiedad de reserva (`id_usuario`/token) y validarla al confirmar; no permitir que B confirme la reserva de A. | **Evidencia (2026-12-06):** migración 010 (`cita.reservado_por`); `reservar()` guarda el dueño; `insertarCita()` exige `reservado_por` y mismo paciente; `tests/citas_p0_test.php` 18/18. |
| 13 | P0 | **DEF-C02** | Citas | Cerrado (local) | Código de colisión 1062 listo; índice `uq_cita_slot_activo` existe en VPS; falta prueba funcional. | Confirmar expresión de `slot_activo` con estados activos; probar dos sesiones y reprogramación de franja `Expirado`/`DES`. | **Evidencia (2026-12-06):** migración 011 crea `slot_activo` + `uq_cita_slot_activo` (idempotente, respalda duplicados en `cita_dup_backup`); `tests/citas_p0_test.php` verifica 1062 y reutilización de franja 18/18. Falta ejecutar migración y prueba en VPS. |
| 14 | P1 | **DEF-C05** | Citas | Abierto | 500 vacío por `unhashId()` en doctores/horario/borrado sin body. | Envolver `unhashId` en `try` y responder 409/400 JSON; validar segmentos y body. | Hash `abc`, segmento ausente y POST sin body: 409/400 JSON, nunca 500 vacío. |
| 15 | P1 | **DEF-C06** | Citas | Abierto | `mostrarCitaR()` oculta realizadas por `INNER JOIN personal_has_serviciomedico`; no filtra paciente `ACT`. | Cambiar el JOIN para no depender de la asignación actual del doctor; filtrar paciente activo de forma coherente; conciliar conteos. | `COUNT(*)` de citas Realizadas coincide con `recordsTotal`; prueba con doctor que cambió de servicio. |
| 16 | P1 | **DEF-C10** | Citas | Abierto | `ControllerCitas.php:662,704` devuelven `getMessage()`. | Mensaje genérico; log interno con clase/mensaje. | Forzar error de BD: respuesta genérica; detalle solo en log. |
| 17 | P1 | **DEF-C07** | Citas | Abierto | Rango horario invertido se normaliza en silencio a +1 h. | Rechazar si hora final <= hora inicial; no normalizar. | `1:00 PM a 12:00 PM` → 409; no guardar 13:00–14:00. |
| 18 | P1 | **DEF-C08** | Citas | Abierto | “Restablecer” deja la cita en `ACT`, invisible en listados. | Restablecer a `Pendiente`; actualizar UI y listados. | Restaurar cita cancelada: aparece en Pendientes y se puede editar. |
| 19 | P1 | **DEF-C03** | Citas | Abierto | `citas.js:1036` lee `data.id_cita` en vez de `data.data.id_cita`. | Corregir contrato JS; probar cambio de opinión. | Reserva anterior pasa a `Expirado` y el cupo se libera. |
| 20 | P1 | **CM-01** | Control médico | Abierto | Se puede editar un control de otro médico o uno que no es el último del paciente. | Validar médico propietario y “último control” en backend; no depender de la UI. | POST directo de A al control de B: 403/409; solo el último control editable. |
| 21 | P1 | **CM-03** | Control médico | Abierto | `mostrarSPAll`/`mostrarPPAll` llaman `unhashId` sin validar presencia/capturar error. | Validar segmento y hash; responder 409/404 JSON. | Hash inválido o segmento ausente: 409/404, no 500 vacío. |
| 22 | P1 | **CM-05** | Control médico | Abierto | Patologías se unen por `pdp.fecha_registro = c.fecha_control`, no por `id_control`. | Guardar/consultar relación por `id_control`; corregir consulta. | Dos controles del mismo paciente el mismo día: cada uno muestra solo sus patologías. |
| 23 | P1 | **CM-19** | Control médico | Abierto | IDs de síntomas/patologías solo se validan como numéricos; no existencia, estado `ACT` ni duplicados. | Validar existencia, estado y duplicados antes de insertar; rollback sin mensaje SQL crudo. | ID inexistente/inactivo: 409 funcional; no crea relaciones parciales. |
| 24 | P1 | **CM-02** | Control médico | Abierto | Endpoints de detalle consultan por `id_control` sin validar propietario/rol. | Validar usuario, rol y pertenencia del control antes de consultar. | A pide el control de B: 403/409, sin datos. |
| 25 | P1 | **CM-10** | Control médico | Abierto | Campos TEXT sin máximo de aplicación; desbordamiento SQL se publica al cliente. | Definir máximos de aplicación; no devolver `getMessage()`; registrar detalle. | Texto mayor al límite: 409 genérico; sin nombre de columna. |
| 26 | P1 | **INV-03** | Inventario | Abierto | Ante fallo de BD, `insumosAjax()` responde 200 `[]` y los conteos dejan escapar excepción. | Capturar excepciones y responder 5xx JSON controlado; log interno. | Simular fallo: 5xx JSON, no 200 vacío ni 500 sin cuerpo. |
| 27 | P1 | **INV-04** | Inventario | Abierto | Proveedores solo captura `InvalidArgumentException`; `strtoupper()` recibe arrays. | Validar tipos y capturar `Throwable`; normalizar parámetros DataTables. | `nombre[]=X` y `order[0][dir][]=ASC`: 4xx funcional, no 500. |
| 28 | P1 | **INV-10** | Inventario / hospitalización | Parcial | Consultas del módulo filtran vencidos/inactivos, pero `DescontarLotes` fue revertido y el consumo desde hospitalización no está cerrado. | Unificar regla de elegibilidad: insumo activo, entrada activa, lote no vencido y stock suficiente en búsqueda, reserva y descuento; probar concurrencia. | Lote vencido/inactivo no se consume; el lote registrado es el descontado; sin stock negativo. |
| 29 | P1 | **API-2.3** | API móvil / FastAPI | Parcial | Citas/hospitalización filtran por doctor; `ControllerApi` no valida paciente del doctor y FastAPI confía en headers sin firma. | Validar `id_personal`/`id_usuario` por paciente en `ControllerApi`; firmar identidad o validar servidor a servidor. | Doctor no obtiene controles/patologías de paciente ajeno. |
| 30 | P1 | **API-3.2** | API móvil | Parcial | Perfil ya no usa `SELECT *`, pero sigue devolviendo cédula/teléfono/correo/rol; hospitalización devuelve diagnóstico/historia/severidad/total/IDs. | Devolver solo campos por pantalla; enmascarar datos; separar detalle clínico con permiso. | JSON sin campos internos innecesarios. |
| 31 | P1 | **API-DEF** | API móvil / login | Abierto | `password` como objeto produce 500 vacío. | Validar escalar en `setPassword`/controlador y responder 409/400. | `password={}`: 409/400 controlado, no 500. |
| 32 | P1 | **API-SEC-09 / SEC-09** | API móvil | Abierto | Varios `catch` devuelven `$e->getMessage()`. | Mensaje genérico; log con ID de correlación; reutilizar `facturaResponderError` donde aplique. | Error de BD: respuesta genérica; detalle solo en log. |
| 33 | P1 | **API-4.3** | API móvil | Abierto | `mostrarTodasCitasHoy()` y `mostrarHospitalizacionesApk()` sin `LIMIT`. | Agregar paginación (`page`/`offset`/`LIMIT`). | Con volumen alto el dispositivo no recibe todo de golpe. |
| 34 | P1 | **API-5.1** | API móvil | Abierto | La bitácora solo registra login móvil; no IP, User-Agent ni endpoint. | Registrar usuario, IP, UA y endpoint en cada llamada móvil. | Filas en `segurity.bitacora` para Citas, Hospitalización, Perfil e Inicio. |
| 35 | P1 | **VPS-3.2** | VPS / BD | Verificar | `usuario UNIQUE` existe en local, pero no está versionado en `database/segurity.sql` ni confirmado en VPS. | Agregar `UNIQUE(usuario)` al dump y migración; probar duplicado. | Instalación desde dump rechaza usuario duplicado. |
| 36 | P1 | **VPS-4.3** | VPS | Abierto | Alertas de CPU/memoria no activas. | Activar umbrales en aaPanel/Cloudzy y probar notificación. | Notificación real recibida. |
| 37 | P1 | **H-03** | AI-T4 | Abierto | La cola de validación confía en `X-Usuario-Rol`; no hay identidad firmada. | Firmar identidad o validar rol servidor a servidor; no confiar en header. | Petición con rol falso: 403. |
| 38 | P1 | **H-04** | AI-T4 | Abierto | `GET /auditoria` solo exige API key. | Exigir rol de auditor/superusuario. | API key sin rol: 403. |
| 39 | P1 | **H-05/H-09** | AI-T4 / VPS | Verificar | Backup MIDI no ejecutado a las 02:00; restauración no probada. | Ejecutar backup real, revisar log y restaurar snapshot con `PRAGMA integrity_check` y `foreign_key_check`. | Log de ejecución y restauración exitosa. |
| 40 | P1 | **H-10** | AI-T4 / VPS | Abierto | Supervisor corre `chatbotfastapi` como `root`; instalador propone `www`. | Elegir gestor (Supervisor o systemd), migrar a `www`, revisar permisos de `storage/midi.db`. | Servicio corre como usuario no root; `/salud` responde. |
| 41 | P1 | **AI-PAC** | AI-T4 / API | Abierto | `ControllerApi` valida “personal del centro”, no que el paciente sea del doctor. | Validar propiedad por paciente en cada herramienta. | Doctor no obtiene datos de paciente ajeno. |
| 42 | P1 | **AI-ROL** | AI-T4 | Parcial | FastAPI devuelve borrador de paciente sin validar rol; PHP guarda con sesión/CSRF. | Validar rol en ambos lados para generar/confirmar borrador. | Rol no autorizado no puede generar/confirmar. |
| 43 | P1 | **AI-VAL** | AI-T4 / PHP | Abierto | CEMJR eliminó `Validaciones`; AI-T4 sigue describiendo la cola en PHP. | Restaurar una UI mínima o retirar la referencia y definir revisión del superusuario. | Cola accesible o funcionalidad retirada/documentada. |
| 44 | P1 | **AI-TOOL** | AI-T4 | Abierto | Solo hay un evento por turno; no traza por herramienta. | Registrar cada llamada a `mis_datos()`, catálogo, controles y patologías. | Auditoría con una entrada por herramienta. |
| 45 | P2 | **DEF-C09** | Citas | Abierto | Contrato inconsistente: `false` con 200, listas sin `{ok,data}`, 500 vacío, 302. | Definir sobre único `{ok,data,error}` y códigos HTTP estables. | Probar éxito, validación, inexistente y error con el mismo contrato. |
| 46 | P2 | **DEF-C11** | Citas | Abierto | Regex de nombres rechaza apóstrofos, guiones y partículas reales. | Ampliar `ValidacionNombre`; conservar rechazo de HTML/números. | `O'Brien`, `María-José`, `De la Rosa` aceptan; `<script>` rechaza. |
| 47 | P2 | **CM-06** | Control médico | Abierto | `mostrarDoctor()` agrupa por `p.nombre` y selecciona columnas no agregadas. | Agrupar por ID y usar columnas deterministas. | Dos doctores homónimos aparecen ambos. |
| 48 | P2 | **CM-07** | Control médico | Verificar | `agregarSintoma` mapeado a `editar`, pero el botón se pinta con `guardar`. | Alinear equivalencia y UI. | Rol con `guardar` sin `editar`: UI y endpoint coinciden. |
| 49 | P2 | **CM-08** | Control médico | Abierto | `eliminarControl` figura en equivalencias pero no existe en el controlador. | Crear función o retirar equivalencia. | Llamar la ruta: existe o desaparece de equivalencias. |
| 50 | P2 | **CM-12** | Control médico | Abierto | Síntomas: sin comprobar duplicados; regex acepta 2 y el mensaje promete 3. | Comprobar duplicados y alinear mínimo. | Duplicado rechazado; 2 caracteres rechazados si la regla es 3. |
| 51 | P2 | **CM-13** | Control médico | Abierto | `length`/`start` de DataTables sin tope. | Acotar valores y rechazar negativos/excesivos. | `length=100000` y `start` negativo no saturan. |
| 52 | P2 | **CM-17** | Control médico | Abierto | Respuestas JSON con `Content-Type: text/html`. | Declarar `application/json; charset=utf-8`. | Cabecera correcta en éxito y 403. |
| 53 | P2 | **CM-21** | Control médico | Abierto | Parámetros DataTables no escalares llegan a `strtoupper()` y producen 500. | Validar `is_string` y responder 4xx. | `order[0][dir][]=ASC`: 4xx funcional. |
| 54 | P2 | **CM-22** | Control médico | Abierto | IDs internos sin hashear en respuestas. | Hashear `personal_id_personal` e `id_patologiaDePaciente`. | JSON sin IDs numéricos internos. |
| 55 | P2 | **INV-01/02/09** | Inventario | Verificar | Vistas ejecutadas en VPS; están pendientes en local y en `database/bd.sql`. | Aplicar mismas definiciones en local/staging; actualizar dump; verificar stock 0 y papelera. | Local y dump se comportan como VPS. |
| 56 | P2 | **INV-05** | Inventario | Abierto | Ningún controlador de inventario declara `application/json`. | Declarar cabecera JSON en éxito y error. | Cabecera correcta en todas las respuestas. |
| 57 | P2 | **INV-07** | Inventario | Abierto | `setRif()` no valida formato en backend; solo el navegador. | Validar RIF en modelo; mantener bloqueo de duplicado. | POST directo con RIF inválido: 409. |
| 58 | P2 | **INV-08** | Inventario | Abierto | `id_insumo_e` de la vista no está en `setHashKeys`. | Agregar alias a la lista de hashes. | JSON de entradas/papelera sin ID en claro. |
| 59 | P2 | **INV-11** | Inventario | Abierto | Contrato de error no uniforme: 200 `false`, 200 `[]`, 409, 403 y 500 vacío. | Unificar sobre `{ok,data,error}` y códigos estables. | Misma estructura en validación, CSRF, hash, inexistente y error de BD. |
| 60 | P2 | **DEF-P02** | Pacientes | Parcial | La UI limita dirección a 150, pero `setDireccion()` no tiene máximo. | Validar máximo en backend (recomendado 150). | 150 acepta; 151/5.000 rechazan 409. |
| 61 | P2 | **DEF-05** | Hospitalización | Parcial | La reserva es transaccional, pero selecciona un solo lote; falta stock distribuido. | Consumir varios lotes FIFO con bloqueo o rechazar con mensaje funcional. | Stock repartido entre dos lotes se consume completo; sin negativos. |
| 62 | P2 | **DEF-06** | Hospitalización | Parcial | El módulo filtra vencidos/inactivos, pero `DescontarLotes` fue revertido; no está cerrado extremo a extremo. | Actualizar procedimiento o eliminar su uso; aplicar la misma regla en reserva, descuento y devolución. | Lote vencido/inactivo no se consume; lote registrado coincide con el descontado. |
| 63 | P2 | **OBS-01** | Facturación | Parcial | Acepta `1` y `1.00`, pero faltan casos funcionales completos. | Ejecutar batería positiva/negativa de totales; documentar resultados. | Casos válidos/inválidos adjuntos. |
| 64 | P2 | **OBS-02** | Facturación | Parcial | Filtros de lote vencido en código, sin prueba funcional completa. | Probar disponibilidad, mensaje y facturación con lote vencido. | Mensaje y stock correctos. |
| 65 | P2 | **OBS-05** | Facturación | Abierto | No distingue paciente inexistente de paciente existente sin cita facturable. | Separar mensajes según el estado real. | Los dos casos muestran mensajes distintos. |
| 66 | P2 | **OBS-07** | Hospitalización | Abierto | No diferencia actualización sin cambios de registro inexistente. | Comparar filas afectadas/estado y devolver mensaje adecuado. | Registro existente sin cambios, inexistente y con cambios: respuestas correctas. |
| 67 | P2 | **OBS-11** | Hospitalización | Parcial | `guardarH` sigue devolviendo `$_POST` en el éxito. | Devolver solo datos seguros; no eco del POST ni CSRF. | Respuesta sin `$_POST`; contrato JSON uniforme. |
| 68 | P2 | **OBS-13** | Hospitalización | Abierto | Registro huérfano pendiente de conciliación. | Revisar con historia/bitácora y respaldo; no borrar automáticamente. | Registro conciliado y documentado. |
| 69 | P2 | **API-3.3** | API móvil | Abierto | JSON inconsistente: listas crudas, `{pacientes,stats}`, 401 sin cifrar. | Definir sobre `{ok,data,error}` y cifrarlo siempre. | Login, Citas, Hospitalización, Inicio y 401/403 con el mismo contrato. |
| 70 | P2 | **API-4.1** | API móvil | Verificar | No hay nueva medición de TTFB. | Medir Citas, Hospitalización, Perfil, especialidades y login en VPS. | Medianas y picos adjuntos; comparar con 500 ms. |
| 71 | P2 | **API-1.2** | App móvil | Abierto | No hay SSL Pinning. | Implementar pinning de certificado/clave en la app. | Prueba con proxy MITM: la app rechaza el certificado. |
| 72 | P2 | **API-FECHA** | API móvil | Verificar | `inicio=hoy` y límites de fecha no se reejecutaron. | Repetir `inicio=hoy`, parámetro suelto y rango invertido. | Casos de la auditoría con resultado documentado. |
| 73 | P2 | **VPS-4.1** | VPS | Parcial | Error log de MariaDB sin ruta, rotación ni monitoreo documentado. | Definir ruta, rotación y revisión; documentar en runbook. | Runbook y evidencia de revisión. |
| 74 | P2 | **DB-03** | BD / vistas | Abierto | Vistas locales con `DEFINER=cemjr_app`, dump con `root`. | Recrear vistas con `SQL SECURITY INVOKER` o definer correcto en dump/migración. | Instalación nueva funciona con usuario de app. |
| 75 | P2 | **DB-05** | BD / procedimientos | Verificar | `DescontarLotes` y `devolver_insumo_hospitalizacion` siguen en BD, sin uso en código. | Confirmar que no hay procesos externos; eliminar de BD y `bd.sql` o documentar como legacy. | `SHOW PROCEDURE STATUS` sin rutinas legacy o documento de deprecación. |
| 76 | P2 | **DB-06** | BD / hospitalización | Abierto | `hospitalizacion.total`, `total_MoEx`, `precio_horas` y `precio_horas_MoEx` siguen en `FLOAT` en local. | Migrar a `DECIMAL(12,2)` en local y dump; VPS ya migrado. | `SHOW COLUMNS` con decimal; importes exactos. |
| 77 | P2 | **DB-SCHEMA** | BD / migraciones | Parcial | `personal_id_personal NULL` y DECIMAL están en local/VPS, pero no hay `schema_migrations` ni migración versionada. | Crear migración idempotente para el esquema y, si se decide, `schema_migrations`; registrar lo aplicado. | Esquema de dump/VPS/local coincide; registro de migraciones. |
| 78 | P2 | **H-06/H-07/H-08** | AI-T4 / backups | Abierto | `.env` sin GPG; checksums/GFS incompletos; `rclone delete` amplio. | Probar `BACKUP_GPG_RECIPIENT`; incluir checksums en GFS; limitar borrado remoto. | Backup cifrado, `sha256sum -c` OK y prefijo remoto seguro. |
| 79 | P2 | **H-11** | AI-T4 | Abierto | Sin CI ni smoke test contra PHP/proveedor. | Pipeline mínimo con `pytest` y `/orientar` en staging. | CI verde y smoke test documentado. |
| 80 | P2 | **H-14** | AI-T4 | Abierto | Sin línea base de precisión/latencia para defensa. | Documentar latencia por etapa, precisión y comparación antes/después. | Tabla de métricas y guion de demo. |
| 81 | P2 | **H-15** | AI-T4 | Verificar | Matriz de auditoría iniciada, no cerrada. | Completar hallazgo → acción → evidencia y firmar cierre. | Matriz cerrada y fechada. |
| 82 | P2 | **AI-CTX** | AI-T4 | Verificar | `context/php/ControllerChat.php` no envía `peticion_id`; el EGM dice que sí. | Regenerar copia desde CEMJR y comparar payload. | Copia y contrato coinciden. |
| 83 | P3 | **SEC-06** | Seguridad / repo | Abierto | Credenciales de TestLink/Selenium en `tests/caja_negra` versionadas. | Revocar/rotar claves; sacar archivos del repo; limpiar historial; usar `.env`; escáner de secretos. | `git grep` sin secretos; claves antiguas inválidas. |
| 84 | P3 | **SEC-07** | Rutas | Abierto | Rutas exentas y funciones auxiliares expuestas; `mostrarHorario`/`servicios` sin guarda. | Añadir guardas; allowlist de métodos; mover auxiliares a servicios; no despachar por `function_exists`. | Ruta sin sesión: 401/403; helpers no son rutas. |
| 85 | P3 | **SEC-10** | Usuarios | Abierto | `listaNegraAjax` no aplica guarda de rol. | Añadir `usuariosPuedeGestionarBlacklist()` y 403. | Rol no autorizado: 403. |
| 86 | P3 | **SEC-11** | HTTP | Parcial | CORS ya se cerró; faltan CSP sin `unsafe-inline` y HSTS. | Migrar CSP a nonces/hashes; añadir HSTS cuando HTTPS esté verificado. | CSP estricta y HSTS presente. |
| 87 | P3 | **SEC-12** | Frontend | Abierto | `f.js` usa `innerHTML` con datos de BD. | Usar `textContent`/nodos o helper de escape. | Nombre con `<` se muestra literal. |
| 88 | P3 | **SEC-13** | Login/logout | Abierto | Login y logout sin CSRF. | Añadir CSRF al login; logout por POST con token. | Login sin token rechazado; logout solo POST autenticado. |
| 89 | P3 | **SEC-14** | Proceso | Abierto | Fechas de commit inconsistentes; mensajes informales; migración manual. | Sincronizar NTP; convención de mensajes; tags/releases; registrar migraciones. | Historial y reloj consistentes. |
| 90 | P3 | **RUTAS-WARN** | Router | Abierto | Warning por segmentos ausentes en `Rutas.php`; `header` sin `exit` en algunos flujos. | Validar `partes[1]`/`partes[2]`; responder 404/400; `exit` tras redirect. | Sin warnings en log; rutas incompletas controladas. |
| 91 | P3 | **FACTURA-TEC** | Facturación | Abierto | `facturaTokenCsrf()` lee dos veces la misma clave; `INSERT INTO usuario VALUES` sin columnas. | Corregir lectura del token; especificar columnas en el INSERT. | Cambio sin regresión; login/registro funcionan. |
| 92 | P3 | **AI-DOCS** | AI-T4 | Verificar | Documentación de AI-T4 con referencias antiguas y conteos dispares. | Revisar `docs/05`, `docs/08`, `SEGURIDAD_PROMPT`; unificar conteo de pruebas y referencias de línea. | Documentos coherentes con el código. |

---

## Ya cerrados / no volver a incluirlos

No repetir en la lista de trabajo:

- **SEC-01** tasa oficial persistida en `tasa_cambio`; la factura usa solo la del servidor y el ajuste manual queda restringido a Administrador/Superadmin (migración 009).
- **SEC-05** sesión web invalidada por token/estado, comparación con `hash_equals`, `exit` tras redirect y limpieza de `token_session` al bloquear/desactivar.
- **DEF-C01** solo se eliminan citas Pendientes; segundo borrado 409 y botón oculto en Realizadas.
- **DEF-C04** la reserva registra `reservado_por`; solo el dueño y el mismo paciente pueden confirmarla.
- **DEF-C02** índice único `uq_cita_slot_activo` versionado en la migración 011; prueba local de colisión 1062 y reutilización de franja.
- CORS `Access-Control-Allow-Origin: *` de endpoints móviles.
- Teléfono de paciente 212 y alineación en el alta desde Citas.
- Cédula de facturación de 6 a 8 dígitos.
- Trigger `ENFERMO` y unicidad de patologías por paciente/día.
- `DEF-07` control asociado a hospitalización.
- `CM-09` tildes/signos clínicos y `CM-20` patologías duplicadas.
- Facturación: total autoritativo del servidor, anulación con reposición de stock, doble anulación, `DEF-03` cantidad `3.9`, `DEF-09` anulación por GET.
- Hospitalización: CSRF, doctores inactivos, `OBS-03` cita del día, `OBS-04` límite de camillas, `OBS-06` cédula de 6, `OBS-08` SQL duplicado, `OBS-09` decimales, `OBS-10` liberación de camilla, `OBS-12` devolución al lote de origen, `OBS-07` verificación de `rowCount`.
- UI/operación de hospitalización: redirección a `facturarHospitalizacion`, `data-cliente`, servicios incluidos, totales Bs/USD, tarifa USD/hora, tasa oficial de solo lectura.
- Borrado lógico de hospitalización y alta médica (string/array).
- Serialización CSRF para sesiones antiguas.
- Ingreso/Total en listados de hospitalización.
- CORS y `DEF-02` de facturación; `OBS-06` de cédula.
- Vistas de inventario en VPS (pendiente solo versionar en local/dump).

## Fuera de alcance por decisión

- **VPS-1.4 (permisos de `cemjr_app`)**: se mantiene un solo usuario con los grants actuales; `root` queda para restauración. Riesgo aceptado el 2026-12-06.
- **Visibilidad de controles** para Superadmin/Administrador con especialidad: el control se guarda, pero puede quedar oculto por `mostrarControlPacienteU`. Se pospone.
- **API-1.4** se mantiene como deuda de backend, no solo de la app: el rate limit y `X-Forwarded-For` están en PHP.
- **`schema_migrations`**: si no se implementa, registrar manualmente cada migración en `database/migraciones/README.md`.

## Legacy / no tocar hoy

- `hospitalizacionEditar.js` y `modalHopitalizacion.php` son restos de la versión anterior; no se usan en la vista actual. Se pueden eliminar en una limpieza posterior.
- La factura hospitalaria queda funcional, aunque su UI se pueda rediseñar más adelante.
