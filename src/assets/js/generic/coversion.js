import { formatBS, parseMonto } from "./moneda.js";

/**
 * Tasa de cambio del dólar.
 *
 * Fuente: https://ve.dolarapi.com/v1/dolares/oficial
 *
 * La tasa se guarda en localStorage para no depender de la API en cada carga,
 * pero se marca con la fecha en que se obtuvo (CLAVE_TASA_FECHA). Así el
 * llamador puede saber si la tasa que va a usar es de hoy o de ayer.
 */

const CLAVE_TASA = "valorDelDolar";
const CLAVE_TASA_FECHA = "valorDelDolarFecha";
const URL_API = "https://ve.dolarapi.com/v1/dolares/oficial";

/**
 * Redondea la tasa a 2 decimales, igual que hace el lado PHP (tasaCambio.php).
 * Sin esto el navegador guardaba/comparaba 886.2271 mientras el servidor
 * redondeaba a 886.23: el mismo flujo calculaba importes distintos.
 */
const redondearTasa = (tasa) => Math.round(tasa * 100) / 100;

// Tasa en memoria, compartida por los módulos de la página.
let tipoCambio = 0;

// Promesa en vuelo: si dos módulos piden la tasa al mismo tiempo, solo se
// hace una petición a la API.
let promesaEnVuelo = null;

/** Fecha de hoy en formato YYYY-MM-DD (hora local, no UTC). */
const hoyISO = () => {
  const d = new Date();
  const mes = String(d.getMonth() + 1).padStart(2, "0");
  const dia = String(d.getDate()).padStart(2, "0");
  return `${d.getFullYear()}-${mes}-${dia}`;
};

/**
 * Tasa guardada en localStorage, o 0 si no hay ninguna válida.
 *
 * Si localStorage no está disponible (modo privio estricto, cookies bloqueadas
 * por el navegador), getItem lanza SecurityError. Se devuelve 0 para que el
 * resto del código siga funcionando en vez de romperse.
 */
export const tasaGuardada = () => {
  try {
    const valor = parseFloat(localStorage.getItem(CLAVE_TASA));
    const redondeada = Number.isFinite(valor) ? redondearTasa(valor) : 0;
    return redondeada > 0 ? redondeada : 0;
  } catch (_) {
    return 0;
  }
};
tipoCambio = tasaGuardada();

/** Fecha en que se obtuvo la tasa guardada ("" si nunca se obtuvo). */
export const fechaTasaGuardada = () => {
  try {
    return localStorage.getItem(CLAVE_TASA_FECHA) || "";
  } catch (_) {
    return "";
  }
};

/**
 * Guarda la tasa y su fecha. Devuelve false si el navegador no lo permite.
 * Así el llamador puede avisar en vez de quedarse sin tasa.
 */
const persistirTasa = (tasa, fecha) => {
  try {
    localStorage.setItem(CLAVE_TASA, String(tasa));
    localStorage.setItem(CLAVE_TASA_FECHA, fecha);
    return true;
  } catch (_) {
    return false;
  }
};

/** true si la tasa guardada es de hoy. */
export const tasaEsDeHoy = () => fechaTasaGuardada() === hoyISO();

/**
 * Permite a un supervisor fijar la tasa oficial del día.
 * Primero se persiste en el servidor; si el usuario no está autorizado (403)
 * no se cambia nada en pantalla ni en localStorage.
 */
export const guardarTasaManual = async (valor) => {
  const tasa = redondearTasa(parseFloat(valor));
  if (!Number.isFinite(tasa) || tasa <= 0) {
    throw new Error("La tasa debe ser un número mayor que cero.");
  }

  await enviarValorDolar(tasa);

  const guardada = persistirTasa(tasa, hoyISO());
  tipoCambio = tasa;
  if (!guardada) {
    throw new Error(
      "La tasa se guardó en el servidor, pero el navegador bloquea el almacenamiento local.",
    );
  }
  return tasa;
};

const URL_TASA_SERVIDOR = "/Inicio/tasaOficial";

/**
 * Pide al servidor la tasa con la que realmente se cobrará.
 *
 * Es la fuente correcta: la API externa puede cambiar durante el día, pero el
 * servidor conserva en `tasa_cambio` la tasa oficial con la que calcula la
 * factura. Si el navegador usara otra, el total mostrado no cuadraría con el
 * guardado ("Falta cubrir X Bs").
 */
const consultarTasaServidor = async () => {
  const respuesta = await fetch(URL_TASA_SERVIDOR, {
    headers: { Accept: "application/json" },
    credentials: "same-origin",
    cache: "no-store",
  });

  if (!respuesta.ok) {
    throw new Error(`El servidor respondió HTTP ${respuesta.status}`);
  }

  const cuerpo = await respuesta.json();
  const tasa = redondearTasa(Number(cuerpo?.tasa));

  if (!cuerpo?.ok || !Number.isFinite(tasa) || tasa <= 0) {
    throw new Error("El servidor no devolvió una tasa válida");
  }

  return { tasa, fecha: cuerpo.fecha || hoyISO() };
};

/**
 * Devuelve la tasa vigente.
 *
 * Orden: servidor (tasa oficial persistida) → API externa → caché local.
 * El servidor manda siempre para que lo mostrado y lo cobrado coincidan.
 * La caché solo se usa si ambos orígenes fallan.
 *
 * @param {{forzar?: boolean}} opciones  `forzar` ignora la caché local.
 * @returns {Promise<{
 *   tasa: number,
 *   origen: 'servidor'|'api'|'cache',
 *   fecha: string,
 *   actualizada: boolean,
 *   persistida?: boolean,
 *   error?: string
 * }>}
 */
export const valorDolar = async ({ forzar = false } = {}) => {
  // Si ya hay una consulta en curso se comparte: dos módulos pidiendo la tasa
  // al mismo tiempo hacen una sola peticion.
  if (promesaEnVuelo) return promesaEnVuelo;

  promesaEnVuelo = (async () => {
    let errorServidor = "";

    // 1) La tasa oficial del servidor es la única con la que se cobra.
    try {
      const oficial = await consultarTasaServidor();
      const guardada = persistirTasa(oficial.tasa, oficial.fecha);
      tipoCambio = oficial.tasa;

      return {
        tasa: oficial.tasa,
        origen: "servidor",
        fecha: oficial.fecha,
        actualizada: true,
        persistida: guardada,
      };
    } catch (error) {
      errorServidor = error?.message ?? String(error);
      console.warn("No se pudo obtener la tasa del servidor:", errorServidor);
    }

    // Si no se forzó una consulta y ya hay una tasa de hoy, se prefiere la
    // caché antes que la API externa: es más probable que coincida con la del
    // servidor que un valor que acaba de cambiar en un tercero.
    if (!forzar && tasaGuardada() > 0 && tasaEsDeHoy()) {
      tipoCambio = tasaGuardada();
      return {
        tasa: tipoCambio,
        origen: "cache",
        fecha: fechaTasaGuardada(),
        actualizada: false,
        error: `Servidor: ${errorServidor}`,
      };
    }

    // 2) Respaldo: API externa. Se usa solo si el servidor no respondió.
    try {
      const control = new AbortController();
      // 5 s: si la API se cuelga no se deja la pantalla esperando.
      const temporizador = setTimeout(() => control.abort(), 5000);

      const respuesta = await fetch(URL_API, { signal: control.signal });
      clearTimeout(temporizador);

      // 1) ¿Respondio el servidor? Un 500/503 no es "tasa invalida", es caida.
      if (!respuesta.ok) {
        throw new Error(`La API respondio con HTTP ${respuesta.status}`);
      }

      // 2) ¿Vienen datos? Se espera {"promedio": 875.65, ...}
      const cuerpo = await respuesta.json();
      if (!cuerpo || typeof cuerpo !== "object") {
        throw new Error("La API no devolvio un objeto valido");
      }

      const tasa = redondearTasa(Number(cuerpo.promedio));

      // 3) ¿El valor sirve? Debe ser un numero mayor que cero.
      //    Antes se guardaba tal cual: si la API mandaba null o 0, se guardaba
      //    null/0 y la pantalla empezaba a cobrar en cero.
      if (!Number.isFinite(tasa) || tasa <= 0) {
        throw new Error(
          cuerpo.promedio == null
            ? "La API no envio el campo 'promedio'"
            : `El valor de la API no es valido (${cuerpo.promedio})`,
        );
      }

      // 4) Solo ahora se pisa localStorage. La caché no debe quedar por encima
      //    de una tasa válida recién obtenida.
      const guardada = persistirTasa(tasa, hoyISO());
      tipoCambio = tasa;

      return {
        tasa,
        origen: "api",
        fecha: hoyISO(),
        actualizada: true,
        // Si el navegador no deja guardar, el valor sigue sirviendo para esta
        // pantalla pero se pierde al recargar: hay que avisarlo.
        persistida: guardada,
        error: errorServidor ? `Servidor: ${errorServidor}` : undefined,
      };
    } catch (error) {
      // Al no llegar aqui, localStorage queda intacto con la ultima tasa buena.
      const tasa = tasaGuardada();
      tipoCambio = tasa;
      return {
        tasa,
        origen: "cache",
        fecha: fechaTasaGuardada(),
        actualizada: false,
        error: [errorServidor, error?.message ?? String(error)]
          .filter(Boolean)
          .join(" | "),
      };
    } finally {
      promesaEnVuelo = null;
    }
  })();

  return promesaEnVuelo;
};

const enviarValorDolar = async (tipo) => {
  const respuesta = await fetch("/Inicio/valorDolar/" + tipo);
  const datos = await respuesta.json().catch(() => null);

  if (!respuesta.ok || !datos || datos.ok !== true) {
    throw new Error(
      datos?.error || `El servidor rechazó la tasa (HTTP ${respuesta.status}).`,
    );
  }

  return datos;
};

const formulariosInicializados = new WeakSet();

export const initConversion = (form) => {
  if (!(form instanceof Element) || formulariosInicializados.has(form)) return;

  const dolares = Array.from(form.querySelectorAll(".precioDolares"));
  const bolivares = Array.from(form.querySelectorAll(".precioBolivares"));
  const pares = dolares.slice(0, Math.min(dolares.length, bolivares.length))
    .map((usd, index) => ({
      usd,
      bs: bolivares[index],
      // El precio en Bs puede ser solo una referencia calculada desde USD.
      soloLectura: bolivares[index].readOnly || bolivares[index].disabled,
    }));

  if (pares.length === 0) return;
  formulariosInicializados.add(form);

  const paresEditados = new Map();
  let actualizando = false;
  let indicacion = form.querySelector(".currency-conversion-hint");

  if (!indicacion) {
    indicacion = document.createElement("p");
    indicacion.className = "currency-conversion-hint form-text";
    indicacion.setAttribute("role", "status");
    indicacion.setAttribute("aria-live", "polite");
    const campoBs = pares[0].bs.closest(".campo-custom");
    if (campoBs) {
      campoBs.insertAdjacentElement("afterend", indicacion);
    } else {
      form.append(indicacion);
    }
  }

  const mostrarTasa = (resultado = {}) => {
    if (!tipoCambio || tipoCambio <= 0) {
      indicacion.textContent =
        "No hay una tasa de cambio disponible. Verifica la tasa para convertir el precio.";
      indicacion.classList.add("text-danger");
      return;
    }

    const fecha = fechaTasaGuardada();
    const fechaTexto = fecha ? ` · actualizada ${fecha}` : "";
    const avisoError = resultado.error
      ? " No se pudo actualizar; se usa la última tasa disponible."
      : "";
    indicacion.textContent = haySoloLectura
      ? `El precio se guarda en USD; los Bs son una referencia calculada con la tasa: ${formatBS(tipoCambio)} por USD${fechaTexto}.${avisoError}`
      : `Escribe el precio en cualquiera de las monedas; el otro se calcula automáticamente. Tasa: ${formatBS(tipoCambio)} por USD${fechaTexto}.${avisoError}`;
    indicacion.classList.toggle("text-danger", Boolean(resultado.error));
  };

  const haySoloLectura = pares.some((par) => par.soloLectura);

  const actualizarPar = (par, origen) => {
    if (actualizando) return;
    if (par.soloLectura && origen === "bs") return;

    paresEditados.set(par, origen);
    const destino = origen === "usd" ? par.bs : par.usd;
    const monto = parseMonto(origen === "usd" ? par.usd.value : par.bs.value);

    if (monto === null || (origen === "usd" ? par.usd.value : par.bs.value).trim() === "") {
      destino.value = "";
      actualizando = true;
      destino.dispatchEvent(new Event("input", { bubbles: true }));
      actualizando = false;
      return;
    }

    if (!Number.isFinite(tipoCambio) || tipoCambio <= 0) {
      destino.value = "";
      actualizando = true;
      destino.dispatchEvent(new Event("input", { bubbles: true }));
      actualizando = false;
      mostrarTasa();
      return;
    }

    const convertido = origen === "usd" ? monto * tipoCambio : monto / tipoCambio;
    destino.value = convertido.toFixed(2);
    actualizando = true;
    destino.dispatchEvent(new Event("input", { bubbles: true }));
    actualizando = false;
  };

  pares.forEach((par) => {
    par.usd.addEventListener("input", () => actualizarPar(par, "usd"));
    if (!par.soloLectura) {
      par.bs.addEventListener("input", () => actualizarPar(par, "bs"));
    }

    const entradas = par.soloLectura ? [par.usd] : [par.usd, par.bs];
    entradas.forEach((input) => {
      input.addEventListener("blur", () => {
        const monto = parseMonto(input.value);
        if (monto === null || input.value.trim() === "") return;
        input.value = monto.toFixed(2);
        actualizarPar(par, input === par.usd ? "usd" : "bs");
      });
    });
  });

  mostrarTasa();
  valorDolar().then((resultado) => {
    tipoCambio = resultado.tasa;
    mostrarTasa(resultado);
    if (tipoCambio <= 0) return;

    pares.forEach((par) => {
      const origen = par.soloLectura
        ? "usd"
        : paresEditados.get(par) ??
          (par.usd.value.trim() !== "" ? "usd" : "bs");
      const monto = parseMonto(origen === "usd" ? par.usd.value : par.bs.value);
      if (monto !== null) actualizarPar(par, origen);
    });
  });

  form.addEventListener("submit", () => {
    pares.forEach(({ usd, bs }) => {
      [usd, bs].forEach((input) => {
        const monto = parseMonto(input.value);
        if (monto !== null && input.value.trim() !== "") {
          input.value = monto.toFixed(2);
        }
      });
    });
  });
};