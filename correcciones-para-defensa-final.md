# Correcciones para defensa final

**Proyecto:** CEMJR  
**Fecha:** 2026-12-01  
**Estado:** Plan aprobado por lotes. A6 queda pendiente de decisión. Lote E ya tiene documento e implementación propios.

---

## 1. Resumen ejecutivo

Este documento concentra el diagnóstico, las decisiones tomadas y el plan de corrección para la defensa final. La idea es no volver a discutir los mismos reportes y poder ejecutar por lotes, con criterios de aceptación claros.

### 1.1. Estado de aprobación

| Lote | Estado | Observación |
|---|---|---|
| A — Identidad, roles, permisos, lista negra y bitácora | Aprobado, excepto A6 | A1–A5 y A7 aprobados. A6 (respaldo) queda pendiente. |
| B — Facturación | Aprobado con ajuste | B1 se ajusta a la decisión de no crear un modo directo de venta sin paciente. |
| C — Pacientes, clientes, historial y citas | Aprobado | Ajustes finos de implementación. |
| D — Servicios, doctores y especialidades | Aprobado | Ajustes finos de implementación. |
| E — Inventario, insumos y entradas | Implementado y documentado | Ver `LOTE_E_INVENTARIO.md`. Pendiente validación formal en la revisión lote por lote. |
| F — Navegación, layout, tema y UX global | Aprobado provisionalmente | Se confirma al revisar cada captura. |

### 1.2. Decisiones cerradas

| Tema | Decisión |
|---|---|
| Pago realizado por otra persona | Esa persona debe quedar como **cliente de la factura**, seleccionándola o registrándola. No se agrega un campo separado de “pagador” ni se factura al paciente con un pagador distinto. |
| Moneda en inventario y entradas | El precio canónico guardado es **USD**. La interfaz debe mostrar siempre **USD y Bs (VES)**; Bs se calcula con la tasa y se marca como referencia. |
| Venta sin paciente | **No se agrega un modo directo “Cliente”**. Se conserva el flujo actual paciente → cliente y se aclara en la interfaz/documentación. Si el negocio requiere venta directa sin paciente, se evalúa como cambio aparte. |

### 1.3. Regla de trabajo

- Se implementa **lote por lote**.
- No se paralelizan dos cambios que toquen el mismo archivo.
- Cada lote se cierra con pruebas mínimas y evidencia.
- No se ejecutan pruebas de integración contra la base real.

---

## 2. Diagnóstico general: causas raíz que explican varios reportes

| Causa raíz | Reportes que explica |
|---|---|
| `ModeloPacientes::indexHistorial()` no selecciona `fecha_control` ni los campos clínicos; `pacientes.js` pinta `estado_salud` en la columna “Última visita” | 1 |
| Los modales “más información” de paciente/cliente solo tienen fecha de nacimiento y dirección; el JS solo rellena esos dos campos | 2 y capturas 1–2 |
| La facturación exige un paciente para habilitar servicios/insumos; no existe modo “cliente solamente” | 4 y captura 10 |
| `Paginator` se instancia con `itemsPerPage = 1` en `f.js` para servicios e insumos | 5 y captura 4 |
| En entradas/insumos hay dos precios editables (Bs y USD), validados con expresiones distintas, y el backend guarda `precioD` | 6, 27, 28 y capturas 6–7 |
| `ModeloEntrada::actualizarEntrada()` actualiza `cantidad_entrante` y `cantidad_disponible` al editar un lote | 7 y captura 8 |
| `ModeloFactura::setTotal()` valida el total del navegador con una expresión estricta, aunque el total real se recalcula después | 8 y capturas 14–19 |
| Los roles de usuario/médico no se guardan al editar (`id_rol` se ignora) y las listas de usuarios se separan por especialidad, no por rol | 25 y 30 |
| `roles.js` elimina un rol sin enviar el `id`; el controlador lee un JSON vacío | 24 |
| No existen guardas para editarse a sí mismo, borrarse, ponerse en lista negra ni tocar al Superadmin | 16 y reportes del compañero |
| La copia de seguridad completa exige Binary Log (`SHOW MASTER STATUS`, `--master-data=2`); si XAMPP no lo tiene, falla siempre | 28 |
| El módulo “Validaciones” está metido a mano en `head.php` y exceptuado del router | 14 |
| El modo oscuro solo cambia tokens a azul oscuro; sidebar, navbar y muchos fondos siguen azules o claros | 19 y captura 31 |
| Barras de scroll globales con `scrollbar-width: thin` y colores casi invisibles | 11 y captura 12 |
| Al asignar servicio a un doctor se envía `id_categoria`, no `id_servicioMedico`; el modelo inserta el primer servicio de esa categoría | 20 |
| No hay consulta de “mismo paciente, mismo doctor, mismo día”; solo se bloquea la misma hora | 17 |

---

# Lote A — Identidad, roles, permisos, lista negra y bitácora

## A1. Un usuario no puede modificar sus propios permisos ni tocar al Superadmin

**Estado:** Aprobado.

**Causa:** no hay guarda en backend ni en frontend. `ControllerRoles::modificarRol/eliminarRol` y `ControllerUsuarios::addUserBlackList/borrarUsuario/editarUsuario` aceptan cualquier `id_rol`/`id_usuario`. La UI permite seleccionarse a sí mismo y al Superadmin.

**Solución estándar, sin cambiar el modelo:**

Backend:

- En `ControllerRoles`, rechazar con `409` y mensaje claro si `id_rol === $_SESSION['id_rol']` o si el rol destino es Superadmin (id 10, o nombre `Superadmin`).
- En `ControllerUsuarios`, rechazar si el usuario destino es el de la sesión, si su `id_rol` es 10, o si se intenta cambiar el rol de un Superadmin.
- Aplicar la misma guarda en `addUserBlackList` y `borrarUsuario`.

Frontend:

- En `roles.js`, ocultar/deshabilitar “Modificar”/“Eliminar” para el rol propio y Superadmin; bloquear `permisosAbsolutos`.
- En `usuarios.js` y `modalMostrarUsuario.php`, deshabilitar el selector de rol cuando el usuario es uno mismo o Superadmin.
- Mensaje único: “No puede modificar sus propios permisos. Solicite el cambio a otro administrador.”

**Archivos:** `ControllerRoles.php`, `ControllerUsuarios.php`, `ModeloRoles.php`, `ModeloUsuarios.php`, `roles.js`, `usuarios.js`, `modalMostrarUsuario.php`, `vistaRoles.php`, `vistaListaNegra.php`.

**Aceptación:** intentar editarse, borrarse o ponerse en lista negra devuelve un error amigable; el Superadmin no cambia; el respaldo vuelve a funcionar tras quitarse de la lista negra.

---

## A2. Borrar rol “XXX”

**Estado:** Aprobado.

**Causa:** `roles.js` arma `data = [id, usuario]` pero llama `executePetition('/Roles/eliminarRol', 'POST')` sin enviar `{id}`. El controlador hace `json_decode(php://input)` y recibe `null`; `unhashId(null)` falla. Además `ModeloRoles::eliminar()` no comprueba si el rol tiene usuarios asignados.

**Solución:**

- Enviar `{ id: data[0] }` como payload, igual que en otros módulos.
- En `ModeloRoles::eliminar()`, antes del `UPDATE estado='DES'`, contar usuarios con ese `id_rol`. Si hay usuarios, devolver: “No se puede eliminar: el rol tiene N usuarios asignados. Reasígnelos primero.”
- Mantener borrado lógico `estado='DES'`; no borrar filas.
- Aplicar la guarda A1 (no rol propio, no Superadmin).

**Archivos:** `roles.js`, `ControllerRoles.php`, `ModeloRoles.php`.

**Aceptación:** un rol sin usuarios se elimina y desaparece de las tarjetas; un rol con usuarios se bloquea con mensaje; no se puede borrar Superadmin ni el rol propio.

---

## A3. Rol editado no aparece en la lista correcta / tarjetas de roles

**Estado:** Aprobado.

**Causa doble, verificada:**

- `ControllerUsuarios::editarUsuario()` y `editarAdministrador()` no hacen `setIdRol()` aunque el formulario lo envíe; `ModeloUsuarios::updateUsuario()` solo actualiza usuario e imagen. El rol nunca se guarda.
- Las consultas `ModeloUsuarios::select()` y `selectAdmin()` separan “Usuarios” y “Administradores” por `p.id_especialidad IS NOT NULL / IS NULL`, no por rol. Un usuario con especialidad sigue apareciendo en Usuarios aunque se le asigne rol Administrador.
- `ModeloRoles::roles()` solo devuelve `id_rol`, `nombre`, `descripcion`; no hay conteo de usuarios por rol. Si se esperaba un contador, esa consulta no existe.

**Solución:**

- Agregar `setIdRol(unhashId($_POST['id_rol']))` en ambos controladores, y actualizar `seguridad.usuario.id_rol` en `updateUsuario()`.
- Prellenar el select de rol en `modalEditarAdmin.php` / `modalMostrarUsuario.php` con el rol actual.
- Definir la clasificación por rol, no por especialidad: roles administrativos (Administrador, Superadmin) en Administradores; el resto en Usuarios. Si se quiere conservar la clasificación por especialidad, agregar una columna/filtro “Rol” visible y no mezclar ambos criterios.
- Opcional: en `ModeloRoles::roles()` agregar `COUNT(DISTINCT u.id_usuario) AS usuarios` con `LEFT JOIN usuario`; usarlo en la tarjeta.
- Respetar A1: no permitir cambiar el rol propio ni el de Superadmin.

**Archivos:** `ControllerUsuarios.php`, `ModeloUsuarios.php`, `ModeloRoles.php`, `roles.js`, `modalEditarAdmin.php`, `modalMostrarUsuario.php`, `vistaRoles.php`.

**Aceptación:** cambiar el rol de un usuario se refleja en la BD y en la lista/tarjeta correspondiente; el rol actual aparece seleccionado al editar.

---

## A4. Explicar qué es la lista negra

**Estado:** Aprobado.

**Causa:** la vista y el modal solo muestran la tabla y el botón “Agregar a la lista negra”; no explican el efecto real (`usuario.estado = 'BLOQUED'`) ni cómo revertirlo.

**Solución:** agregar un bloque de ayuda reutilizando el patrón de alerta/form-text existente:

> “La lista negra bloquea el acceso de la cuenta (estado BLOQUED). No elimina al usuario, su historial ni sus datos. Para rehabilitarlo, use el botón Restablecer. No puede agregarse a sí mismo ni a un Superadmin.”

Incluirlo en `vistaListaNegra.php` y en `modalAddUserBlackList.php`.

**Archivos:** `vistaListaNegra.php`, `modalAddUserBlackList.php`, `blackListUser.js`.

**Aceptación:** el usuario entiende qué hace antes de agregar; no hay sorpresas con el respaldo.

---

## A5. Eliminar el módulo “Validaciones”

**Estado:** Aprobado.

**Causa:** está hardcodeado en `head.php` para `id_rol === '10'` y exceptuado en `Rutas.php`; no está en el menú por permisos ni en `modulos` de la BD (en el esquema no hay filas de Validaciones).

**Solución:**

- Quitar el bloque del menú en `head.php`.
- Quitar la excepción y la lista blanca de métodos de `ControllerValidaciones` en `Rutas.php`.
- Eliminar `ControllerValidaciones.php` y `src/vistas/vistaValidaciones/` (cola, detalle, propuestas).
- Verificar que no queden referencias. No hace falta migración SQL en este repositorio.
- No tocar el chatbot ni `IA_API_URL`.

**Archivos:** `head.php`, `Rutas.php`, `ControllerValidaciones.php`, `vistaValidaciones/*`.

**Aceptación:** no aparece en el menú, `/Validaciones/...` no existe y no se rompe ninguna otra ruta.

---

## A6. El respaldo no funciona

**Estado:** Pendiente de aprobación. No implementar hasta confirmar el alcance.

**Causa principal:** `ModeloMantenimiento::generateBackup()` en el respaldo completo exige `SHOW MASTER STATUS` y usa `mysqldump --flush-logs --master-data=2`. En XAMPP/MariaDB con Binary Log desactivado, eso falla siempre. Además `ControllerMantenimiento::generarRespaldo()` hace `if (!$_SESSION["validarPBD"])`, que genera warning si no está definida. La lista negra autoimpuesta también hace fallar `verifU()`, porque exige `usuario.estado='ACT'` y rol Superadmin.

**Solución propuesta:**

- En `generateBackup()`, para tipo completo:
  - Intentar `SHOW MASTER STATUS` solo como dato opcional.
  - Si no hay Binary Log, ejecutar `mysqldump` sin `--flush-logs` ni `--master-data` y generar el ZIP igualmente.
- Para diferencial/incremental, mantener la exigencia de checkpoint, pero devolver un error claro: “Active el Binary Log para respaldos incrementales.”
- Cambiar `if (!$_SESSION["validarPBD"])` por `if (empty($_SESSION['validarPBD']))`.
- En `mantenimiento.js`, mostrar el error real del servidor, no solo “Error”.
- A1 impide autobloquearse y bloquea al Superadmin.
- Probar en local con Binary Log apagado y en VPS con Binary Log encendido.

**Archivos:** `ModeloMantenimiento.php`, `ControllerMantenimiento.php`, `mantenimiento.js`.

**Aceptación:** respaldo completo genera ZIP válido en XAMPP sin Binary Log; restauración sigue funcionando; error claro si el ZIP o el volcado fallan.

**Decisión pendiente:** confirmar si el respaldo completo debe funcionar sin Binary Log (opción recomendada) o si se exigirá Binary Log también para el completo. Si no se aprueba A6, el respaldo seguirá fallando en XAMPP sin Binary Log.

---

## A7. Bitácora: volver a la bitácora general y usar tabs

**Estado:** Aprobado.

**Causa:** `bitacora.php` usa enlaces separados y oculta la pestaña “Administrador” cuando `$cargo` es verdadero (médicos con especialidad). No hay tabs reales. Además `ControllerBitacora` está exceptuado del router y `bitacoraAjaxAdmin` no valida permisos, así que la ruta general es accesible por cualquier sesión.

**Solución:**

- Convertir la barra superior en `nav-tabs` de Bootstrap: “Mi bitácora” y “General”.
- `bitacora.js` carga el DataTable correspondiente al tab activo (`bitacoraAjaxUser` / `bitacoraAjaxAdmin`) sin recargar la página; destruye y reinicializa la tabla al cambiar.
- Mostrar “General” si el usuario tiene permiso de Bitácora/Roles/Usuarios; no ocultarlo por `$cargo`.
- Agregar guarda de permisos en `ControllerBitacora::bitacora` y `bitacoraAjaxAdmin` (reutilizar `ModeloPermisos::gestionarPermisos`), porque el router no la aplica.

**Archivos:** `bitacora.php`, `bitacora.js`, `ControllerBitacora.php`.

**Aceptación:** se puede volver a la bitácora general con un clic; el tab activo se marca; un usuario sin permiso no puede leer la general.

---

# Lote B — Facturación

## B1. Facturación al cliente/pagador y aclaración del flujo actual

**Estado:** Aprobado con alcance ajustado.

**Causa:** `f.js` oculta `botonAgregar`/`btnInsumos` hasta que hay paciente (`setAccionesVisibles`), y el flujo principal es `buscarPacienteConCita` → `buscarPaciente`. No existe un modo directo de venta sin paciente. El backend ya está preparado para que `factura.id_cliente` sea obligatorio y `id_paciente` pueda ser 0; `validarFacturaMenorEdad()` retorna si no hay paciente; `consultarFacturaSinCita()` usa cliente.

**Decisión aplicada:** no se agrega un modo directo “Cliente” ni un tab “Paciente/Cliente” para vender sin paciente. Se conserva el flujo actual y se aclara que la factura se emite al cliente seleccionado.

**Solución:**

- Mantener el flujo actual paciente → cliente.
- Si otra persona paga, esa persona debe seleccionarse o registrarse como **cliente** de la factura. No se agrega `id_pagador` ni se factura al paciente con pagador distinto.
- En `modal-cliente`, quitar o renombrar el switch “factura a nombre de otra persona”, que hoy confunde: la factura siempre se emite al `id_cliente` seleccionado.
- Agregar texto de ayuda visible: “La factura se emite al cliente seleccionado. Si paga otra persona, selecciónela o regístrela como cliente.”
- Para venta sin paciente, no habilitar un modo nuevo: documentar el flujo vigente y, si no hay paciente, indicar que debe registrarse/seleccionarse uno. Una venta directa sin paciente queda como requerimiento futuro.
- El backend ya resuelve: si no hay `id_cliente` y sí `id_paciente`, busca/crea cliente; si hay `id_cliente`, factura a ese cliente.
- No cambiar el esquema de facturación.

**Archivos:** `factura.php`, `modalAgregarFactura.php`, `f.js`, `ControllerFactura.php` (solo si hace falta aclarar el error), `ModeloFactura.php` (no debería cambiar).

**Aceptación:** la factura guarda el `id_cliente` del pagador; si otra persona paga, queda registrada/seleccionada como cliente; el comprobante muestra al cliente; el flujo de menor sigue exigiendo representante adulto; no existe un modo nuevo de venta sin paciente.

---

## B2. Facturación más intuitiva, sin rediseñar

**Estado:** Aprobado.

**Causa:** antes de seleccionar paciente/cliente, la pantalla queda casi vacía; no hay instrucciones ni estado de pasos. Además los botones desaparecen hasta tener datos.

**Solución, usando Bootstrap existente:**

- Estado vacío con una tarjeta/`alert-light`: “Busque un paciente para comenzar. Luego confirme el cliente/pagador. Puede facturar servicios e insumos del flujo actual.”
- Indicador de pasos simple: 1. Paciente → 2. Cliente/pagador → 3. Servicios/Insumos → 4. Pago → 5. Confirmar.
- Mantener el total fijo/visible.
- No cambiar la estructura de la pantalla: solo agregar textos, un alert y estados vacíos.
- Los botones “Agregar Servicio/Insumo” deben estar visibles pero deshabilitados, no ocultos, para que el usuario sepa que existen.

**Archivos:** `factura.php`, `modalAgregarFactura.php`, CSS de facturación (`styleAdicional.css`).

**Aceptación:** la pantalla ya no está en blanco; se entiende qué hacer sin explicación externa.

---

## B3. Modal de servicios: paginación de 1 en 1 y una sola card

**Estado:** Aprobado.

**Causa:** `f.js:271` y `f.js:282` crean `new Paginator([], 1, ...)`. Con 8 servicios hay 8 páginas y una card de 280 px alineada a la izquierda.

**Solución:**

- Cambiar `itemsPerPage` a 4 para servicios e insumos (o 3 en móvil si se prefiere).
- Ajustar `#div-modal-servicio` / `#div-modal-insumo` a `display:flex; flex-wrap:wrap; gap:1rem; justify-content:flex-start;` o CSS Grid `repeat(auto-fill, minmax(240px, 1fr))`.
- Mantener `Paginator` y su búsqueda; no crear otro paginador.
- El insumo ya tiene stock y clamp; solo cambiar la cantidad por página.

**Archivos:** `f.js`, `styleAdicional.css` / `style.css` (scoped a `#modal-agregar` y `#modal-agregar-insumos`).

**Aceptación:** 4 servicios/insumos por página, sin espacio vacío lateral, búsqueda y “Agregar” siguen funcionando.

---

## B4. Mostrar Bs y USD correctamente

**Estado:** Aprobado.

**Causa:** `montoDualHTML` por defecto usa USD como principal; `totalFacturaDivisa` muestra USD secundario; las líneas de pago nacen en USD para métodos divisa.

**Solución:**

- En totales y resúmenes de facturación usar `montoDualHTML(..., "BS")` (Bs resaltado, USD entre paréntesis).
- Mostrar siempre ambas monedas con etiquetas explícitas: **Bs (VES)** y **USD**.
- Mantener el importe canónico de facturación en céntimos de Bs; el toggle solo cambia la presentación, no el valor.
- En las líneas de pago, iniciar en Bs para efectivo y en USD solo para métodos divisa; el botón “Ver en Bs/USD” ya existe y debe conservar el valor.
- No tocar `moneda.js` en su lógica de formato; solo el orden visual.
- Esta regla aplica a facturación. En inventario/entradas la regla es distinta: USD canónico y Bs de referencia (ver E1).

**Archivos:** `f.js`, `moneda.js` (solo si se requiere un helper), `modalAgregarFactura.php`.

**Aceptación:** el total y los montos se leen primero en Bs; cambiar a USD y volver a Bs no altera el importe; ambas monedas están visibles y etiquetadas.

---

## B5. Avisar cuando hay vuelto

**Estado:** Aprobado.

**Causa:** `ponerMetricas` muestra “Vuelto”, pero no hay aviso explícito; el cajero puede confirmar sin notar el cambio.

**Solución:**

- En `refrescarResumenesPago` / `construirConfirmacion`, si `estado.vuelto > 0`, mostrar un `alert alert-info` dentro del modal: “Vuelto: Bs X ($ Y). Entregue el vuelto al cliente.”
- Al entrar a confirmación, una sola alerta (SweetAlert2 ya está) con el mismo texto; no bloquear.
- Si el método no admite vuelto, mantener el error actual y explicar: “Este método no permite vuelto; ajuste el monto.”

**Archivos:** `f.js`, `modalAgregarFactura.php`.

**Aceptación:** cualquier pago con exceso muestra el vuelto de forma visible antes de confirmar.

---

## B6. Verificación de montos, decimales y manipulación

**Estado:** Aprobado.

**Causa:** `ModeloFactura::setTotal()` valida el total del POST con `preg_match` muy estricto antes de que el servidor recalcule. Un total con decimales flotantes o un valor manipulado puede rechazar la factura, aunque luego se ignore. El servidor ya recalcula desde `detalle_factura` y exige que la suma de pagos cubra el total; la debilidad está en la validación previa y en los mensajes.

**Solución:**

- En `ControllerFactura::guardarFactura`, no usar el total del navegador como dato de negocio. Enviar un valor seguro o eliminar `total` de los campos obligatorios.
- En `ModeloFactura`:
  - `setTotal()` debe aceptar un número y redondear a 2 decimales, o dejar de validarlo; el total autoritativo es `calcularTotalDesdeDetalle()`.
  - Quitar `total` de `validarCamposObligatorios` o inicializarlo internamente.
  - Mantener la comparación de pagos en céntimos y la tolerancia de redondeo solo para diferencias de céntimos, no para pagos incompletos.
- En `f.js`:
  - Enviar total con `toFixed(2)` y no recalcular con `parseFloat` flotante.
  - Mostrar mensajes distintos: “Falta X”, “Te pasaste de X; el vuelto es Y”, “El método no permite vuelto”.
- Mantener el servidor como autoridad de precios, tasa e IVA.
- No permitir que editar el input hidden cambie el total real; el servidor ya lo ignora, solo hay que dejar de rechazarlo.

**Archivos:** `ControllerFactura.php`, `ModeloFactura.php`, `f.js`, `modalAgregarFactura.php`.

**Aceptación:** manipular el total oculto no cambia la factura; totales con decimales normales no se rechazan; pagos exactos, con vuelto y mixtos guardan correctamente.

---

## B7. Montos rápidos y estados visuales

**Estado:** Aprobado.

**Causa:** el cajero debe escribir el monto exacto con decimales; los errores de falta/vuelto no son suficientemente visibles.

**Solución:**

- En cada línea de pago agregar botones pequeños: “Restante”, “Mitad”, “Total”.
  - “Restante” calcula `total - pagado` y lo asigna a esa línea.
  - “Mitad” asigna `total / 2` redondeado a céntimos.
  - “Total” asigna el total.
- Reutilizar `lineasPago`, `calcularEstadoPago` y `refrescarResumenesPago`; no cambiar el modelo.
- Colorear: rojo si falta, amarillo si hay exceso sin vuelto posible, verde si exacto o con vuelto válido.
- Mantener los inputs editables, pero con ayudas.

**Archivos:** `f.js`, `modalAgregarFactura.php`, CSS.

**Aceptación:** se puede cubrir el total sin escribir decimales; los estados se ven antes de confirmar.

---

## B8. Responsive y botones que cambian de sitio

**Estado:** Aprobado.

**Causa:** los modales de pago/validación/confirmación tienen columnas fijas `col-4`, footers que cambian al aparecer/ocultarse botones y contenido que se desborda en móvil. `btnTipoDePago` y `btnValidacion` se ocultan hasta que hay selección, moviendo el footer.

**Solución:**

- Reservar espacio: mostrar siempre el botón “Siguiente” en estado `disabled`, no `d-none`.
- `#metricasValidacion .col-4` → `col-12 col-sm-4`; líneas de pago a ancho completo en móvil; `modal-dialog-scrollable`.
- Footer con `flex-wrap` y botones a ancho completo en `<576px`.
- Tablas de confirmación dentro de `.table-responsive`.
- No cambiar el diseño de escritorio; solo reglas `@media` y estados deshabilitados.

**Archivos:** `modalAgregarFactura.php`, `styleAdicional.css`, `style.css`, `base.css` (scoped).

**Aceptación:** a 320/768 px no hay desbordamiento; los botones no saltan al seleccionar métodos.

---

## B9. Botones “VACIAR/SIGUIENTE” ilegibles y “sugiente”

**Estado:** Aprobado.

**Causa:** `factura.php` usa `btn-agregarConsulta`, que es transparente con borde inferior azul; se ve como texto, no como botón. En `modalAgregarFactura.php` la clase está escrita `suguiente`.

**Solución:**

- Cambiar VACIAR a `btn btn-outline-secondary` y SIGUIENTE a `btn btn-modals` (o el mismo estilo sólido de los modales), conservando tamaños.
- Corregir `suguiente` → `siguiente` y el texto si aplica.
- Aplicarlo también en `facturaCita.php` y `facturaHospitalizacion.php` para consistencia.
- No cambiar la lógica de los botones.

**Archivos:** `factura.php`, `facturaCita.php`, `facturaHospitalizacion.php`, `modalAgregarFactura.php`.

**Aceptación:** ambos botones se reconocen como botones, tienen contraste y mantienen su función.

---

# Lote C — Pacientes, clientes, historial y citas

## C1. Historial de salud incompleto

**Estado:** Aprobado.

**Causa verificada:**

- `ModeloPacientes::indexHistorial()` selecciona `c.id_control`, `c.id_paciente`, `p.cedula`, `p.nacionalidad`, `nombre_paciente`, `p.estado_salud`, `c.diagnostico`; no selecciona `c.fecha_control`.
- `tablaHistorialSalud.php` tiene columnas Cédula, Nombre, Diagnóstico, Última visita.
- `pacientes.js` (`columsHistorial`) mapea la cuarta columna a `estado_salud`, no a una fecha. Por eso “Última visita” muestra algo que no es una fecha y faltan datos clínicos.
- `getHistorialSaludAjax` mapea columnas de paciente (`id_paciente`, `cedula`, `nombre`, `apellido`...) que no coinciden con la tabla de historial.
- La búsqueda en el modelo usa `cedula`, `nombre`, `apellido` sin prefijo `p.` en un `JOIN`; conviene calificarlo.

**Solución:**

- En `indexHistorial`, agregar `c.fecha_control`, `c.fechaRegreso`, `c.severidad`, `c.historiaclinica`, `c.medicamentosRecetados`, y el doctor (`personal.nombre`/`apellido` vía `control.id_usuario`).
- Calificar búsqueda y orden: `p.cedula`, `p.nombre`, `p.apellido`, `c.fecha_control`.
- Filtrar controles válidos (`c.estado = 'ACT'` o el criterio que ya usa el módulo) para no mostrar eliminados.
- Cambiar la tabla a: Cédula, Paciente, Fecha de control, Diagnóstico, Severidad, Doctor, Acciones.
- En `pacientes.js`, mapear `fecha_control` en “Última visita”; si se requiere detalle, agregar una acción “Ver” con un modal pequeño que muestre historia clínica, medicamentos y fecha de regreso (reutilizando el patrón de modales, sin endpoint nuevo o con uno de solo lectura).
- Alinear `columnasMapeadas` de `getHistorialSaludAjax` con las columnas reales.

**Archivos:** `ModeloPacientes.php`, `ControllerPacientes.php`, `tablaHistorialSalud.php`, `pacientes.js`, opcional `pacientes.php` (modal de detalle).

**Aceptación:** “Última visita” muestra `fecha_control`; el historial incluye diagnóstico y datos clínicos; la búsqueda y el orden funcionan; no aparece `estado_salud` como fecha.

---

## C2. Más detalles en “detalles paciente”

**Estado:** Aprobado.

**Causa:** `modalAgregarPaciente.php` solo tiene `fn-text` y `direccion-text`; `infoPatients()` solo asigna `paciente.fn` y `paciente.direccion`. El resto de datos ya viene en el DataTable (nacionalidad, cédula, nombre, apellido, teléfono, género).

**Solución:**

- Agregar campos al modal de información: cédula, nombre, apellido, teléfono, género, fecha de nacimiento, dirección, estado de salud y edad calculada.
- En `infoPatients`, rellenar desde el objeto `dataPacientes`; usar `textContent` y “—” para `null`.
- No crear endpoint nuevo: los datos ya están en la fila.

**Archivos:** `modalAgregarPaciente.php`, `pacientes.js`.

**Aceptación:** el modal muestra todos los datos disponibles del paciente, sin campos vacíos inexplicables.

---

## C3. Más detalles en “detalles cliente”

**Estado:** Aprobado.

**Causa:** mismo patrón que C2: `infoCustomer()` solo asigna `fn` y `direccion`.

**Solución:** agregar cédula, nombre, apellido, teléfono, género, fecha de nacimiento, dirección y edad; rellenar desde `dataCustomer`.

**Archivos:** `modalAgregarCliente.php`, `clientes.js`.

**Aceptación:** el modal de cliente deja de estar vacío.

---

## C4. La sidebar no responde a la página actual

**Estado:** Aprobado, con verificación de la captura 5.

**Causa probable:** `head.php` marca el menú con comparaciones exactas (`$vistaActiva == 'pacientes'`, `'servicios'`, `'doctores'`), pero varios controladores usan valores genéricos o distintos: historial, papelera, entradas, vencidos, etc. En historial de salud, “Pacientes” no se marca activo; en papelera de doctores/servicios tampoco hay un valor único. Si la captura se refiere al filtro de especialidades del directorio, ese ya usa `is-active` en `doctor.js`; hay que confirmar la captura.

**Solución:**

- Normalizar `$vistaActiva` por módulo y subruta: `pacientes`, `pacientesHistorial`, `pacientesPapelera`; `servicios`, `serviciosPapelera`; `doctores`, `doctoresPapelera`, etc.
- En `head.php`, marcar el padre con `in_array($vistaActiva, [...])` en lugar de igualdad exacta.
- Mantener el submenú activo para Citas, Insumos, Usuarios y Mantenimiento.
- No cambiar el router ni permisos.

**Archivos:** `head.php`, controladores que asignan `$vistaActiva` (Pacientes, Servicios, Doctores, Insumos, Entrada, Proveedores, Usuarios, Citas).

**Aceptación:** en cualquier subpágina se resalta el módulo padre y, si aplica, la subopción correcta.

---

## C5. Iconos del modal de cita deformados

**Estado:** Aprobado.

**Causa:** los encabezados de `modalesCitas-Control.php` usan `<a type="button">` con `<svg width="80" height="40" class="bi bi-x-circle uk-modal-close-default azul">`; otros usan 30×30. `base.css` aplica `svg { max-width: 100%; height: auto; }`, por lo que el SVG de 80×40 se estira/deforma y compite con las clases de botón. Las clases `uk-modal-close-default` y `azul` están pensadas para otros componentes.

**Solución:**

- Reemplazar esos cierres por `<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>`, que ya tiene estilo de 44×44 en `base.css`.
- Si se quiere conservar el icono, encapsularlo en un `<span class="modal-close-icon">` con tamaño fijo y no usar `width`/`height` gigantes.
- Aplicar el mismo patrón a los modales de factura/insumos que usan el SVG de 80×40.
- No tocar los iconos de los botones de acción.

**Archivos:** `modalesCitas-Control.php`, `modalAgregarFactura.php` (los cierres equivalentes), `base.css` / `style.css` scoped.

**Aceptación:** la X del modal se ve nítida y del mismo tamaño en todos los modales; no se deforma al redimensionar.

---

## C6. Avisar cita duplicada del mismo paciente con el mismo doctor el mismo día

**Estado:** Aprobado.

**Causa:** `ModeloCita::validarHorariosDisponlibles` y `reservar`/`insertarCita` solo bloquean la misma hora. No existe consulta de “mismo paciente + mismo doctor + misma fecha”.

**Solución:**

- Agregar un método de solo lectura en `ModeloCita`, por ejemplo `citasMismoDiaPacienteDoctor($idPaciente, $idDoctor, $fecha, $idCitaExcluir = 0)`, que consulte citas no canceladas (Pendiente, Realizadas y Reservado vigente) y devuelva hora/estado.
- Agregar endpoint `ControllerCitas::advertenciaCitaMismoDia` (permiso consultar).
- En `citas.js`, llamar al endpoint cuando ya estén paciente, doctor y fecha; mostrar `alertInfo` “Este paciente ya tiene una cita con el Dr. X el mismo día a las HH:MM” y permitir continuar.
- Opcional: repetir el aviso después de guardar si el usuario no lo vio.
- No bloquear la cita, tal como pide el requerimiento.

**Archivos:** `ModeloCita.php`, `ControllerCitas.php`, `citas.js`, `modalesCitas-Control.php` (aviso inline).

**Aceptación:** se muestra el aviso, la cita se guarda igual y no se duplica el bloqueo de horario.

---

# Lote D — Servicios, doctores y especialidades

## D1. Revisar Servicios y duplicidad

**Estado:** Aprobado.

**Causa:**

- `ModeloServicios::insertarSevicio()` no valida duplicados; `nombreServicio()` solo se usa al editar. Se pueden crear servicios repetidos.
- `ModeloCategoria::registrarCategoria()` sí valida duplicado activo; es el patrón a reutilizar.
- Al eliminar una categoría con servicios activos, los servicios quedan huérfanos lógicos; al eliminar un servicio asignado a doctores, queda la relación en `personal_has_serviciomedico`.
- Hay dos formas de gestionar categorías: el botón superior “Gestionar Categoría” y el modal anidado que abre otro modal “Registrar Categoría”. Es la duplicidad visual de la captura 24.
- En el estado actual el botón de categoría ya está arriba en `vistaServiciosMedicos.php`; si la captura es de otra rama, se conserva esa ubicación y se elimina el anidamiento.

**Solución:**

- Reutilizar la validación de `ModeloCategoria::BCategoria()` para categorías y agregar una validación equivalente en `ModeloServicios` para `(id_categoria, tipo, precio)` o `(id_categoria, tipo)` según la regla de negocio; devolver mensaje “Ya existe un servicio con esa categoría/tipo/precio”.
- No borrar datos existentes automáticamente; si se quiere limpiar duplicados, hacerlo con un script/consulta revisada, no en la corrección.
- Impedir eliminar categoría si tiene servicios activos: mensaje “Reasigne o elimine los servicios primero”.
- Impedir eliminar servicio si está asignado a un doctor o usado en una cita futura; como mínimo avisar y bloquear la relación huérfana.
- Consolidar la UI: botón superior “Registrar Categoría” que abre un solo modal con lista + formulario inline; eliminar el modal anidado `modalAgregarPatologias` o reutilizarlo sin anidar. Mantener el modal de gestión para ver/eliminar.
- Reutilizar `categoria.js` y `servicios.js`; no crear un módulo nuevo.

**Archivos:** `ModeloServicios.php`, `ModeloCategoria.php`, `ControllerServicios.php`, `vistaServiciosMedicos.php`, `modalesCategoria.php`, `servicios.js`, `categoria.js`.

**Aceptación:** no se crean duplicados; no quedan relaciones huérfanas; hay una sola forma clara de agregar categorías, ubicada arriba.

---

## D2. Asignar servicios a doctor: se registra, pero no se ve y asigna mal

**Estado:** Aprobado.

**Causa:**

- `doctor.js` llena `#select-servicio` con `result[1]`, que son categorías (`id_categoria`), no servicios.
- `ControllerDoctores::asignarServicioDoctor()` hace `setIdCategoria()`.
- `ModeloServicios::insertarDoctorServicio()` busca `SELECT id_categoria, id_servicioMedico FROM serviciomedico WHERE id_categoria=:id_categoria` y usa el primer `id_servicioMedico`. Si la categoría tiene varios servicios, asigna uno arbitrario.
- La relación se guarda en `personal_has_serviciomedico`, no en `serviciomedico`; por eso “no se ve en la BD” si se busca en la tabla equivocada.
- La información del doctor sí tiene `p-servicios`, pero el servicio asignado puede no ser el que el usuario eligió.

**Solución:**

- Hacer que `serviciosDoctor`/`mostrarServicios` devuelva la lista de servicios (`id_servicioMedico`, `id_categoria`, `categoria`, `tipo`, `precio`) además de doctores.
- En `doctor.js`, llenar el select con `id_servicioMedico` y mostrar texto “Categoría — Tipo — $precio”.
- En `ControllerDoctores::asignarServicioDoctor`, recibir `id_servicioMedico` y validar que exista/activo.
- En `ModeloServicios::insertarDoctorServicio`, insertar exactamente ese `id_servicioMedico`; eliminar la búsqueda por categoría y el `LIMIT` implícito.
- Mostrar la asignación:
  - En el modal de información del doctor, `servicios` ya existe; agregar precio/tipo si se desea.
  - En la tabla de Servicios, agregar columna/expansión “Doctores asignados” usando `mostrarServiciosDoctor()`.
- Documentar la consulta en el propio sistema o en la guía: `SELECT * FROM personal_has_serviciomedico WHERE serviciomedico_id_servicioMedico = ?`.
- Precio: el precio pertenece a `serviciomedico`, no al doctor. No “casar” precios por doctor sin cambiar el modelo; si se necesita precio por doctor, es otro requerimiento con tabla nueva. Documentarlo para evitar expectativas.

**Archivos:** `ModeloServicios.php`, `ControllerDoctores.php`, `doctor.js`, `vistaDoctores.php`, `modalAgregarDoctores.php`, `vistaServiciosMedicos.php`, `servicios.js`.

**Aceptación:** se asigna el servicio exacto; se ve en la ficha del doctor y en Servicios; en BD está en `personal_has_serviciomedico`; no se asigna el primer servicio de la categoría por error.

---

## D3. Modal de nueva especialidad usa textos de patología

**Estado:** Aprobado.

**Causa:** `modalesEspecialidades.php` tiene títulos “Registrar Patologia”, label “Nombre de la patologia”, placeholder “Nombre del sintoma”; `doctor.js` usa `textLabelModal: "Registrar Patologia"`.

**Solución:** cambiar únicamente textos a “Registrar Especialidad”, “Nombre de la especialidad”, “Ej.: Cardiología”; actualizar `textLabelModal` y textos de ayuda. No tocar la lógica.

**Archivos:** `modalesEspecialidades.php`, `doctor.js`.

**Aceptación:** el modal de especialidad habla de especialidad, no de patología/síntoma.

---

## D4. No hay papelera en especialidad

**Estado:** Aprobado.

**Causa:** `ModeloDoctores::selectTodasEspecialidades()` y `contarTotalEspecialidades()` filtran `estado='ACT'`; la tabla solo muestra activas. `EspecialidadEliminar()` ya soporta `estado='DES'/'ACT'`, pero no hay UI para ver inactivas.

**Solución:**

- Agregar parámetro `$estado` a `selectTodasEspecialidades()` y `contarTotalEspecialidades()`.
- En `ControllerDoctores::selectEspcAjax`, leer `$_GET['estado']` (ACT/DES) y devolver también `estado`.
- En el modal “Gestionar Especialidades”, agregar dos tabs o botones “Activas” / “Papelera”, y una columna de acción:
  - Activas: botón eliminar.
  - Papelera: botón restablecer.
- Reutilizar `deleteEspecialidad(data)` con estado 0/1; no crear endpoint nuevo.
- Mantener `selectEspecialidad()` solo ACT para los selects de doctores.

**Archivos:** `ModeloDoctores.php`, `ControllerDoctores.php`, `doctor.js`, `modalesEspecialidades.php`.

**Aceptación:** la papelera lista especialidades DES; restablecer las devuelve a ACT y a los selects; no se duplican.

---

## D5. Error amigable al duplicar especialidad

**Estado:** Aprobado.

**Causa:** `especialidadRegistrarDB()` inserta sin comprobar nombre; no hay `unique constraint`. El error de BD no es amigable.

**Solución:**

- Antes de insertar, buscar por nombre:
  - Si existe ACT: lanzar `DomainException`/`InvalidArgumentException` “La especialidad ya existe.”
  - Si existe DES: reactivarla (`UPDATE estado='ACT'`) en lugar de insertar otra.
- En `ControllerDoctores::registrarEspecialidad`, devolver `409` con ese mensaje.
- En `doctor.js`, mostrar `alertError("Especialidad duplicada", result.error)` en lugar de un error genérico.
- Reutilizar el patrón de `ModeloCategoria::BCategoria()`.

**Archivos:** `ModeloDoctores.php`, `ControllerDoctores.php`, `doctor.js`.

**Aceptación:** duplicar no crea filas; mensaje claro; una especialidad en papelera se reactiva.

---

## D6. Editar médico no retorna el rol

**Estado:** Aprobado.

**Causa:** `DoctoresAjax` no incluye `id_rol` en el resultado; `doctor.js` en edición solo rellena inputs 1–6 (cédula, nombre, apellido, teléfono, correo, especialidad) y no el select `#rol`; `ControllerDoctores::editarDoctor` no hace `setIdRol`; `ModeloDoctores::updateDoctorDB` no actualiza `seguridad.usuario.id_rol`.

**Solución:** implementar el flujo completo o retirar el campo del modal de edición. Se recomienda implementarlo:

- Agregar `'id_rol' => $doctor['id_rol']` en `DoctoresAjax`.
- Agregar `data-rol` al botón de editar y asignar `#rol.value` en `doctor.js`.
- En `editarDoctor`, `setIdRol(unhashId($_POST['id_rol']))`.
- En `updateDoctorDB`, actualizar `seguridad.usuario.id_rol` junto con correo/imagen.
- Aplicar A1: si el médico es el usuario de la sesión o Superadmin, no permitir cambiar el rol; deshabilitar el select.
- Alternativa conservadora: ocultar el select de rol en edición y gestionar roles solo desde Usuarios/Roles. Es válida si se prefiere no mezclar responsabilidades.

**Archivos:** `ControllerDoctores.php`, `ModeloDoctores.php`, `doctor.js`, `modalAgregarDoctores.php`.

**Aceptación:** al abrir “Modificar Doctor” el rol actual aparece seleccionado; al guardar se actualiza; las guardas A1 se respetan.

---

# Lote E — Inventario, insumos y entradas

> **Estado:** implementado y documentado en `LOTE_E_INVENTARIO.md`. Queda pendiente la validación formal en la revisión lote por lote.

## E1. Precios en Bs/USD inconsistentes en entradas e insumos

**Estado:** Implementado. Pendiente validación.

**Decisión cerrada:** el precio canónico es **USD** (`precioD`); Bs es referencia visual y se muestra siempre junto a USD.

**Causa:**

- Hay dos inputs editables: `precioDolares` (`name="precioD"`) y `precioBolivares` (`name="precio"`).
- El backend guarda `precioD` en `entrada_insumo.precio` e `insumo.precio`; Bs es solo referencia.
- `initConversion` usa tipo de cambio inicial de `tasaGuardada()`; si aún no hay tasa, editar Bs limpia USD y no vuelve a convertir hasta que la API responde.
- `entradas.js` lee `localStorage.getItem("valorDelDolar")` crudo, que puede ser `null`, y lo usa para precargar Bs.
- `precioBolivares` usa la expresión `precio`, que rechaza valores que empiezan por 0 o 1 (`1`, `1.00`), mientras `precioD` sí los acepta.

**Solución implementada:**

- USD canónico: `precioD` editable; `precioBolivares` de solo lectura calculado con `tasaGuardada()`/`valorDolar()`.
- Reemplazar el `localStorage` crudo por `tasaGuardada()` y `valorDolar()` (async) en `entradas.js`/`insumo.js`.
- Al cambiar la tasa, recalcular Bs en pantalla; no al revés.
- Mostrar en tablas “Precio USD” y “Precio Bs (ref.)” con etiquetas explícitas, para que no se confunda el valor almacenado.
- Unificar validación de precio: aceptar número > 0 con hasta 2 decimales, incluido `1.00`/`1`, en frontend y `ModeloEntrada::setPrecio`/`ModeloInsumo::setPrecio`.

**Archivos:** `entradas.js`, `insumo.js`, `coversion.js`, `modalEntrada.php`, `modalInsumos.php`, `expresionesModulares.js`, `ModeloEntrada.php`, `ModeloInsumo.php`.

**Aceptación:** escribir USD actualiza Bs y viceversa según el campo canónico; `1.00` se acepta; no hay `NaN`; la tabla muestra USD y Bs (VES) con etiquetas.

---

## E2. No se debe cambiar la cantidad de productos dentro de un lote

**Estado:** Implementado. Pendiente validación.

**Causa:** `entradas.js` permite editar cantidad; `ControllerEntrada::editar` la exige; `ModeloEntrada::actualizarEntrada()` calcula un delta y actualiza `cantidad_entrante` y `cantidad_disponible`. Eso altera stock histórico, precios y estadísticas.

**Solución:**

- En `entradas.js`, al editar un lote:
  - Deshabilitar/ocultar el input cantidad y mostrar “Cantidad original: X (no editable)”.
  - No enviar cantidad o enviarla solo como referencia.
- En `ControllerEntrada::editar`, quitar cantidad de los requeridos y no llamar `setCantidadEntrante`.
- En `ModeloEntrada::actualizarEntrada()`, eliminar la actualización de `cantidad_entrante` y `cantidad_disponible`; actualizar solo vencimiento, precio/lote/proveedor según se permita.
- Opcional de integridad: si el lote ya tiene movimientos (`cantidad_disponible < cantidad_entrante`), bloquear también el cambio de precio; si se necesita corregir, usar un ajuste explícito, no editar el histórico.
- No borrar lotes con consumo; seguir usando borrado lógico.

**Archivos:** `entradas.js`, `ControllerEntrada.php`, `ModeloEntrada.php`, `modalEntrada.php`.

**Aceptación:** no se puede cambiar la cantidad por UI ni por POST manipulado; el stock y los precios históricos no cambian; vencimiento/lote sí se pueden corregir.

---

## E3. Revisión de medidas de insumo en el modal

**Estado:** Implementado. Pendiente validación.

**Causa:** medida es texto libre, pero la expresión exige `^\d+(\.\d+)?\s?(ml|L|g|kg|m|cm|mm)$`; valores como “Caja”, “Frasco”, “100 ml” con mayúscula o “200ml” pueden fallar, y el mensaje de error está vacío.

**Solución:**

- Convertir el campo en un select o `datalist` con unidades estándar: `ml`, `L`, `g`, `kg`, `m`, `cm`, `mm`, `unidad`, `caja`, `frasco`, `tableta`.
- Si se mantiene texto libre, normalizar espacios y validar con una lista de unidades; agregar mensaje: “La medida debe ser número + unidad (ej.: 200 ml, 10 g, 1 caja).”
- Alinear la validación frontend y el setter backend de `ModeloInsumo`/`ModeloEntrada` para aceptar las mismas unidades.
- No migrar datos históricos; mostrar los existentes tal cual.

**Archivos:** `modalInsumos.php`, `modalEntrada.php`, `expresionesModulares.js`, `ModeloInsumo.php`, `ModeloEntrada.php`.

**Aceptación:** las medidas habituales se aceptan; una medida inválida muestra mensaje claro; no se rompen registros existentes.

---

## E4. Validación de insumos sin mensaje / falla al marcar 1

**Estado:** Implementado. Pendiente validación.

**Causa:** el campo `precioBolivares` (`name="precio"`) se valida con `/^(?!(0|1)([.,]|$))\d+([.,]\d+)?$/`, que rechaza `1` y `1.00`. Aunque el backend use `precioD`, el formulario exige que Bs sea válido. Además `inicializarValidacionFormulario()` solo comprueba clases `valido` en el submit; si el usuario nunca tocó un campo, no se muestran los errores específicos. `medida` tiene mensaje vacío.

**Solución:**

- Unificar la expresión de `precio`/`precioBs` con `precioD`: número > 0, hasta 2 decimales, aceptando `1.00` y `1`.
- Poner mensajes en `medida`, `descripcion`, etc.
- Mejorar `inicializarValidacionFormulario()` para que, al verificar, recorra todos los inputs y ejecute la validación; si hay error, haga foco en el primero y muestre el `.error-msg` correspondiente.
- En `insumo.js`/`entradas.js`, al fallar, mostrar un resumen: “Revise: Precio, Medida”.
- No validar campos de referencia si se dejan de solo lectura (E1).

**Archivos:** `expresionesModulares.js`, `insumo.js`, `entradas.js`, `modalInsumos.php`, `modalEntrada.php`, `ModeloInsumo.php`, `ModeloEntrada.php`.

**Aceptación:** marcar 1 no bloquea; los campos inválidos se pintan en rojo con mensaje; no aparece solo el alert genérico.

---

## E5. Lote sin cantidades aparece como vencido

**Estado:** Implementado. Pendiente validación.

**Causa:** `ModeloInsumo::InsumosVencidos()` y `contarTotalInsumosVencidos()` filtran solo `ei.fechaDeVencimiento <= CURRENT_DATE`; no filtran `cantidad_disponible > 0`. Un lote agotado con fecha pasada sigue apareciendo en Vencidos.

**Solución:**

- Agregar `AND ei.cantidad_disponible > 0` a la consulta y al conteo de Vencidos.
- Si se quiere conservar trazabilidad, mostrar los agotados en Entradas con una etiqueta “Sin stock”, pero no en Vencidos.
- Mantener `view_resumen_insumos` como está (ya suma disponibles y no vencidos).

**Archivos:** `ModeloInsumo.php` (`InsumosVencidos`, `contarTotalInsumosVencidos`).

**Aceptación:** un lote con 0 disponibles no aparece en Vencidos; los vencidos con stock sí aparecen.

---

# Lote F — Navegación, layout, tema y UX global

## F1. Quitar el chatbot del menú

**Estado:** Aprobado provisionalmente.

**Causa:** `head.php` tiene un `<a href="#chatModal" data-bs-toggle="modal">Asistente IA</a>` adicional al botón flotante de `modalChat.php`.

**Solución:** eliminar ese bloque del menú. Mantener únicamente el botón flotante y el modal cargado en `head.php`. Revisar que no se use el id duplicado `menuReportesEstadisticos` para otra cosa.

**Archivos:** `head.php`, `modalChat.php` (solo verificar).

**Aceptación:** una sola forma de abrir el chat, siempre flotante; no se rompe el modal.

---

## F2. Barras de scroll muy finas

**Estado:** Aprobado provisionalmente.

**Causa:** `style.css` aplica globalmente `* { scrollbar-width: thin; scrollbar-color: #f2f9ff #387adf; }`; el thumb claro sobre track azul es casi invisible. `sistema.css` reduce `.scrollable` a 6 px.

**Solución:**

- Quitar la regla global de `*`.
- Definir un estilo global estándar:
  - `scrollbar-width: auto` o `10px`.
  - `scrollbar-color: #387adf #e9eef4` en claro; equivalente oscuro.
  - `::-webkit-scrollbar { width: 10px; height: 10px; }`, `::-webkit-scrollbar-thumb` con `#387adf`, `border-radius`, `border: 2px solid transparent`, `background-clip: padding-box`.
- Aumentar `.scrollable` a 10–12 px.
- No ocultar las barras; no usar `scrollbar-width: none`.
- Aplicar también a `.modal-body`, `.sidenav`, `#datosTable` y tablas con `overflow`.

**Archivos:** `style.css`, `sistema.css`, `base.css`, `dashboard.css` (si aplica).

**Aceptación:** las barras se ven y se pueden arrastrar en Chrome/Firefox, claro/oscuro; no desaparecen.

---

## F3. Mover perfil y menú de perfil a la barra superior derecha

**Estado:** Aprobado provisionalmente.

**Causa:** `head.php` coloca el bloque de usuario (`collapseUsuario`, Perfil, Ayuda, Salir) dentro de `#mySidenav`.

**Solución:**

- Quitar ese bloque de la sidebar.
- Agregar en `.navbarHorizontal`, a la derecha (junto a la campana), un dropdown de Bootstrap con avatar/nombre y las mismas acciones: Perfil, Ayuda, Cerrar sesión.
- Mantener el modal `#cerrar` y el id de ayuda `$ayuda`.
- En móvil, que el dropdown funcione dentro del navbar; no duplicar IDs.
- No cambiar la lógica de sesión ni permisos.

**Archivos:** `head.php`, `style.css`/`base.css` (scoped al navbar).

**Aceptación:** el perfil ya no está en la sidebar; se accede desde arriba a la derecha; Perfil/Ayuda/Salir siguen funcionando.

---

## F4. Mejorar modo oscuro

**Estado:** Aprobado provisionalmente.

**Causa:** `style.css` define `[data-theme="dark"]` pero mantiene `--color-bg-card: #415a77` y `--color-surface: #415a77` (azules); `.sidenav` y `.navbarHorizontal` están hardcodeados a `#387adf`; muchos fondos son `#f8fcff`, `#fff`, bordes claros. El modo oscuro se percibe como “todo azul”.

**Solución, sin rediseñar:**

- Ajustar tokens oscuros a neutros:
  - `--color-bg-main: #0f1720` o similar.
  - `--color-bg-card: #1b2634`.
  - `--color-surface: #18222f`.
  - `--color-border: #2c3a4a`.
  - Texto claro existente.
- Overrides `[data-theme="dark"]` para `.sidenav`, `.navbarHorizontal`, `.fondo-tabla`, `.contenido`, `.card`, `.modal-content`, `.accordion-item`, tablas e inputs duros.
- Mantener `--color-primary: #387adf` como acento, no como fondo general.
- No tocar el modo claro.
- Probar contraste en dashboard, tablas, modales y facturación.

**Archivos:** `style.css`, `base.css`, `dashboard.css`, `styleAdicional.css`, `roles.css`, `sistema.css` (solo reglas `[data-theme="dark"]`).

**Aceptación:** en oscuro, sidebar/navbar/tarjetas/fondos son oscuros; el azul queda como acento; el texto se lee; el modo claro no cambia.

---

## F5. Página en blanco / estados vacíos

**Estado:** Aprobado provisionalmente.

Ya cubierto en B2 para facturación. Si la captura corresponde a otro módulo, aplicar el mismo patrón: `alert-light` con instrucciones y un botón de acción primaria, sin crear componentes nuevos. Confirmar la captura 3 para ubicarlo exacto.

---

# 3. Matriz de duplicados: reportes del compañero → ítem del plan

| Reporte del compañero | Se resuelve en |
|---|---|
| Detalles paciente sin información (1) | C2 |
| Detalles cliente sin información (2) | C3 |
| Página en blanco (3) | B2 / F5 |
| Solo una card y 8 páginas (4) | B3 |
| Sidebar no responde a página actual (5) | C4 |
| Validación rota en insumos al marcar 1 (6) | E4 |
| Bs no cambia a USD (7) | E1 |
| Se modifica cantidad de lote (8) | E2 |
| “Vaciar/Siguiente” ilegibles (9) | B9 |
| Cliente ya puede pagar / cobrar a otra persona (10) | B1 |
| Faltan “restante/mitad” y errores visuales (11) | B7 |
| “Y el botón” / no dice si se pasó (12) | B6 + B8 |
| Scrollbars invisibles (12) | F2 |
| “sugiente” (13) | B9 |
| “Funcionará?” decimales/manipulación (14–19) | B6 |
| Responsive roto (20–21) | B8 |
| Botones cambian de sitio (22–23) | B8 |
| “Gestionar categorías” duplicado (24) | D1 |
| Perfil en sidebar (25) | F3 |
| Validaciones (26) | A5 |
| Lista negra sin descripción (27) | A4 |
| Respaldo no sirve (28) | A6 |
| Auto-lista negra / Superadmin (NA) | A1 |
| Bitácora sin tabs / no volver (29) | A7 |
| Chatbot en menú (30) | F1 |
| Modo oscuro (31) | F4 |

---

# 4. Orden de ejecución recomendado

Para no romper el sistema y evitar conflictos de archivos:

## Fase 0 — Cierre de decisiones

- Aprobar o rechazar A6.
- Validar formalmente el lote E ya implementado.
- Confirmar la captura 5 de C4 y la captura 3 de F5.

## Fase 1 — Seguridad y datos sensibles

**A1, A2, A3, A5, A7.**

No requiere tocar facturación ni inventario. Corrige bloqueos de roles, lista negra y elimina Validaciones. **A6 se implementa solo si se aprueba.**

## Fase 2 — Catálogo médico

**D1, D2, D3, D4, D5, D6.**

Necesario antes de facturación porque los servicios/precios deben ser confiables.

## Fase 3 — Inventario

**E1, E2, E3, E4, E5.**

Ya implementado/documentado; en esta fase se valida y se corrige cualquier regresión antes de facturar insumos.

## Fase 4 — Facturación

**B1, B2, B3, B4, B5, B6, B7, B8, B9.**

Depende de catálogo e inventario. B1 se limita a la aclaración del flujo actual y a que el pagador quede como cliente.

## Fase 5 — Pacientes, cliente y citas

**C1, C2, C3, C5, C6.**

C4 se agrupa con Fase 6 porque toca `head.php`.

## Fase 6 — Layout y tema global

**C4, F1, F2, F3, F4.**

`head.php` se toca una sola vez aquí; el modo oscuro y scrollbars van al final.

## Fase 7 — QA completo y retesteo

- Pruebas mínimas por lote.
- Pruebas cruzadas de facturación, inventario y roles.
- Revisión visual en claro/oscuro y responsive.

### Regla de archivos compartidos

No paralelizar dos lotes que editen el mismo archivo. Los principales puntos de colisión son:

- `head.php`: F1 / F3 / C4.
- `f.js`: B2–B9.
- `ControllerFactura.php` / `ModeloFactura.php`: B1 / B6.
- `ControllerDoctores.php` / `doctor.js`: D2 / D4 / D6.
- `expresionesModulares.js`: E1 / E3 / E4.

---

# 5. Pruebas mínimas antes de dar por cerrada cada fase

## Seguridad y roles

- Editarse a sí mismo.
- Editar al Superadmin.
- Autobloquearse.
- Borrar un rol con usuarios.
- Borrar un rol vacío.
- Respaldo con y sin lista negra (cuando A6 esté aprobado).

## Catálogo

- Duplicar especialidad, categoría y servicio.
- Asignar un servicio exacto a un doctor.
- Verlo en la ficha del doctor y en la BD (`personal_has_serviciomedico`).
- Papelera y restauración de especialidad.
- Cambiar el rol de un médico.

## Inventario

- Entrada con precio `1.00`.
- Editar cantidad de un lote viejo por UI y por POST manipulado.
- Lote vencido con stock 0.
- Medida inválida.
- Precio USD y Bs (VES) visibles y consistentes.

## Facturación

- Factura a paciente adulto.
- Factura a paciente menor con representante adulto.
- Factura con otra persona como cliente/pagador.
- Servicio + insumo con IVA.
- Pago exacto.
- Pago con vuelto en efectivo.
- Pago con transferencia sin vuelto.
- Pago mixto.
- Total manipulado en hidden.
- Decimales.
- Recarga/duplicado.
- Cambio de tasa y total en Bs/USD.
- Intento de venta sin paciente: debe quedar claro que el flujo actual no lo permite como modo directo.

## UI

- 320, 768 y 1024 px.
- Modo claro y oscuro.
- Scrollbars visibles.
- Perfil en navbar.
- Chatbot solo flotante.
- Tabs de bitácora.
- Iconos de cita.
- Estados vacíos.

## Técnicas

- `php -l` por archivo.
- `node --check` para JS.
- PHPUnit solo contra base aislada.
- No ejecutar pruebas de integración contra la base real.

---

# 6. Decisiones y pendientes

## 6.1. Cerradas

1. **Pago de tercero:** la persona que paga queda como cliente de la factura, seleccionada o registrada. No hay campo separado de pagador.
2. **Moneda en inventario/entradas:** se guarda USD; se muestran siempre USD y Bs (VES), con Bs como referencia.
3. **Venta sin paciente:** no se agrega modo directo; se aclara el flujo actual y se conserva paciente → cliente.

## 6.2. Pendientes

1. **A6 — Respaldo:** confirmar si el respaldo completo debe funcionar sin Binary Log. Recomendación: completo sin Binary Log; incremental/diferencial con Binary Log y error claro.
2. **Lote E:** validar formalmente lo ya implementado en `LOTE_E_INVENTARIO.md`.
3. **C4 / F5:** confirmar las capturas 5 y 3 para ubicar con precisión el ajuste visual.
4. **Facturación en USD:** si se quisiera que la facturación también use USD como moneda canónica, sería un cambio aparte. En este plan, facturación mantiene su cálculo actual en Bs y muestra ambas monedas.

---

# 7. Criterio de cierre para la defensa

Un lote se considera cerrado cuando:

- El cambio está implementado en los archivos indicados.
- Pasa `php -l` / `node --check`.
- Cumple los criterios de aceptación del ítem.
- Tiene evidencia de prueba funcional (captura, video corto o registro de prueba).
- No rompe los lotes anteriores.
- La causa raíz quedó explicada en la defensa: **qué fallaba, por qué fallaba y cómo se demostró la corrección**.
