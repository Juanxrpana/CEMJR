# Lote E — Inventario, insumos y entradas

Documento de trabajo para no repetir el diagnóstico. Resume las decisiones, los cambios aplicados y cómo se verificó cada punto.

## Decisión principal

- **El precio canónico es USD** (`precioD`). Se guarda en `entrada_insumo.precio` e `insumo.precio`.
- **Bs es solo una referencia visual**, calculada desde USD con la tasa del día. En entradas e insumos el campo Bs queda `readonly`.
- No se convierte Bs → USD en el backend. Si en el futuro se quisiera que Bs sea el valor canónico, habría que cambiar el backend para convertir y guardar USD; no se hace solo en la UI.

## E1 — Precios Bs/USD inconsistentes

### Qué se corrigió

- `coversion.js` detecta si el campo Bs es `readonly`/`disabled`:
  - Solo escucha cambios en USD.
  - Calcula Bs con la tasa (`tasaGuardada()` / `valorDolar()`).
  - No permite el flujo inverso Bs → USD cuando Bs es referencia.
  - El texto de ayuda indica que el valor guardado es USD.
- `entradas.js` ya no lee `localStorage.getItem("valorDelDolar")` en crudo. Usa `tasaGuardada()` y el flujo de `initConversion` para precargar/actualizar Bs sin `NaN`.
- `modalEntrada.php` y `modalInsumos.php`:
  - `precioD` es editable y se etiqueta como “valor guardado”.
  - `precio` (Bs) es `readonly`, con `data-referencia="true"` y etiqueta “referencia”.
  - Se agregó nota “Referencia calculada desde el precio en USD”.
- Tablas:
  - Entradas y Vencidos muestran “Precio USD” y “Precio Bs (ref.)”.
  - El backend agrega `precio_entrada_bs` calculado con `tasaCambioActual()`.
  - Papelera de insumos muestra “Precio USD”.
- Se unificó la expresión de precio: número > 0, hasta 2 decimales, aceptando `1`, `1.0`, `1.00`.
- `ModeloEntrada::setPrecio()` y `ModeloInsumo::setPrecio()` aplican la misma regla.

### Archivos

`coversion.js`, `entradas.js`, `entradasVencidas.js`, `expresionesModulares.js`, `modalEntrada.php`, `modalInsumos.php`, `vistaEntrada.php`, `vistaEntradaDesactiva.php`, `vistaInsumosVencidos.php`, `insumosPapelera.php`, `ControllerEntrada.php`, `ControllerInsumos.php`, `ModeloEntrada.php`, `ModeloInsumo.php`.

## E2 — La cantidad de un lote no se edita

### Qué se corrigió

- `entradas.js`:
  - Al editar, el input `cantidad` se deshabilita.
  - Se muestra “Cantidad original: X (no editable)”.
  - Al registrar una entrada nueva se vuelve a habilitar y se limpia la nota.
- `ControllerEntrada::editar()`:
  - `cantidad` ya no es obligatoria.
  - Ya no llama a `setCantidadEntrante()`.
- `ModeloEntrada::actualizarEntrada()`:
  - Dejó de actualizar `cantidad_entrante` y `cantidad_disponible`.
  - Solo actualiza vencimiento, precio, lote y proveedor.
  - Si el lote ya tiene movimientos (`cantidad_disponible < cantidad_entrante`), bloquea el cambio de precio con un mensaje que pide un ajuste explícito.
- El borrado sigue siendo lógico (`estado = 'DES'`).

### Archivos

`entradas.js`, `ControllerEntrada.php`, `ModeloEntrada.php`, `modalEntrada.php`.

## E3 — Medidas de insumo

### Qué se corrigió

- El campo `medida` se mantiene como texto libre, pero con `datalist` de ejemplos: `100 ml`, `1 L`, `10 g`, `1 kg`, `1 m`, `1 cm`, `1 mm`, `1 unidad`, `1 caja`, `1 frasco`, `1 tableta`.
- Placeholder: “Ej.: 200 ml, 10 g, 1 caja”.
- Frontend y backend aceptan las mismas unidades, con o sin espacio, en mayúsculas o minúsculas.
- Mensaje claro: “La medida debe ser número + unidad (ej.: 200 ml, 10 g, 1 caja).”
- `ModeloInsumo::setMedida()` normaliza espacios antes de validar.
- No se migran datos históricos: los registros existentes se muestran tal cual.

### Archivos

`modalInsumos.php`, `expresionesModulares.js`, `ModeloInsumo.php`.

## E4 — Validación de insumos sin mensaje / falla al marcar 1

### Qué se corrigió

- La expresión de `precio`, `precioD` y `precioBs` acepta `1` y `1.00` (y en general > 0 con hasta 2 decimales).
- `descripcion` y `medida` tienen mensaje de error visible.
- `inicializarValidacionFormulario()` ahora, al enviar:
  - Recorre todos los campos visibles.
  - Ejecuta la validación real (no solo revisa clases `valido`).
  - Pinta el error correspondiente.
  - Hace foco/scroll al primer campo inválido.
  - Ignora campos ocultos, deshabilitados o de referencia (`readonly` / `data-referencia`).
- `insumo.js` y `entradas.js` muestran un resumen concreto: “Revise: Precio, Medida”.
- Los campos Bs de referencia no bloquean el envío.

### Archivos

`expresionesModulares.js`, `insumo.js`, `entradas.js`, `modalInsumos.php`, `modalEntrada.php`, `ModeloInsumo.php`, `ModeloEntrada.php`.

## E5 — Lote agotado aparecía como vencido

### Qué se corrigió

- `ModeloInsumo::InsumosVencidos()` agrega `AND ei.cantidad_disponible > 0`.
- `ModeloInsumo::contarTotalInsumosVencidos()` agrega la misma condición.
- `view_resumen_insumos` no se modificó.

### Archivos

`ModeloInsumo.php`.

## Verificación

- `php -l` en todos los PHP modificados: sin errores.
- `node --check` en todos los JS modificados: sin errores.
- No se ejecutaron pruebas contra base de datos porque MySQL no estaba disponible en el entorno de trabajo (`Connection refused`).
- Se actualizó `tests/control_inventario_test.php` (I5): antes esperaba que editar un lote moviera `cantidad_disponible`; ahora comprueba que la cantidad histórica no cambia y que el lote/proveedor/vencimiento se restauran al terminar la prueba.

## Notas

- No se migran precios ni medidas históricas.
- Si se requiere precio distinto por doctor o por lote con movimientos, debe hacerse con un ajuste explícito o una tabla nueva, no editando el histórico.
- El valor confiable para facturación/inventario sigue siendo el precio USD almacenado.
