// esto es para los iconos y los input
import {
  executePetition,
  alertConfirm,
  alertError,
  alertSuccess,
  clearStyleVInputs,
} from "../js/generic/funtionGeneric.js";
import { inicializarValidacionFormulario } from "./generic/expresionesModulares.js";

addEventListener("DOMContentLoaded", function () {
  const url = "/Mantenimiento";
  const modalBaseDatos = new bootstrap.Modal(
    document.getElementById("modalBaseDatos"),
  );
  const modalVerif = new bootstrap.Modal(document.getElementById("Verificar"));
  // Archivo del VPS que se descargará después de verificar la contraseña.
  let archivoDescargaFila = "";

  const escapeHtml = (text) =>
    String(text ?? "").replace(
      /[&<>"']/g,
      (caracter) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[caracter],
    );

  // Fuerza la descarga normal del navegador (carpeta de Descargas del PC).
  const descargarArchivo = (href, nombre = "") => {
    const enlace = document.createElement("a");
    enlace.href = href;
    enlace.download = nombre;
    enlace.rel = "noopener";
    document.body.appendChild(enlace);
    enlace.click();
    enlace.remove();
  };

  const formatearTamano = (bytes) => {
    const valor = Number(bytes) || 0;
    if (valor < 1024) return `${valor} B`;
    if (valor < 1024 * 1024) return `${(valor / 1024).toFixed(1)} KB`;
    return `${(valor / 1024 / 1024).toFixed(1)} MB`;
  };

  const nombreAmigable = (nombre) =>
    String(nombre ?? "")
      .replace("full_", "")
      .replace("diff_", "")
      .replace("inc_", "")
      .replace("bd-", "Copia del ")
      .replace(/^importado_\d{8}_\d{6}_/, "");

  const renderTablaRespaldos = (selector, items, origen) => {
    const tbody = document.querySelector(selector);
    if (!tbody) return;

    if (!Array.isArray(items) || items.length === 0) {
      tbody.innerHTML =
        "<tr><td colspan='2' class='text-center text-muted'>No hay respaldos disponibles</td></tr>";
      return;
    }

    tbody.innerHTML = items
      .map((item) => {
        const nombre = String(item.nombre || item.archivo || "");
        const archivo = String(
          item.archivo || item.archivos?.bd || item.nombre || "",
        );
        const checksum = item.checksum
          ? " · <span class='text-success'>SHA-256</span>"
          : "";

        // El respaldo "vps" está en el servidor: se puede descargar al PC.
        // Los de nube/importados ya están fuera del VPS o en el equipo.
        const botonDescargar =
          origen === "vps"
            ? `<button data-archivo="${escapeHtml(archivo)}"
                  class="descargarRespaldos seleccionar rounded-5 p-2 btn btn-secondary btnrestablecer"
                  type="button">Descargar</button>`
            : "";

        return `<tr>
              <td>
                <strong>${escapeHtml(nombreAmigable(nombre))}</strong>
                <div class="small text-muted">${escapeHtml(item.fecha || "")} · ${formatearTamano(item.tamano)}${checksum}</div>
              </td>
              <td>
                <div class="d-flex flex-wrap gap-2">
                  ${botonDescargar}
                  <button data-origen="${origen}" data-archivo="${escapeHtml(archivo)}"
                    class="restaurarBDatos seleccionar rounded-5 p-2 btn btn-modals btnrestablecer"
                    type="button">Restaurar</button>
                </div>
              </td>
            </tr>`;
      })
      .join("");

    tbody.querySelectorAll(".descargarRespaldos").forEach((boton) => {
      boton.addEventListener("click", function () {
        archivoDescargaFila = this.getAttribute("data-archivo") || "";
        if (!archivoDescargaFila) return;

        modalBaseDatos.hide();
        clearStyleVInputs();
        formularioVU.reset();
        modalV.setAttribute("data-verific", "descargarFila");
        modalVerif.show();
      });
    });

    tbody.querySelectorAll(".restaurarBDatos").forEach((boton) => {
      boton.addEventListener("click", function () {
        const origenBoton = this.getAttribute("data-origen");
        const archivoBoton = this.getAttribute("data-archivo");
        modalBaseDatos.hide();
        alertConfirm(
          "¿Desea restaurar este respaldo? La base actual será reemplazada.",
          restaurarRespaldo,
          [origenBoton, archivoBoton],
        );
      });
    });
  };

  const cargarRespaldos = async () => {
    try {
      if (!document.querySelector("#datosTableVps")) {
        alertError(
          "Error",
          "La vista de mantenimiento está desactualizada. Recargue con Ctrl + F5.",
        );
        return;
      }

      const resultado = await executePetition(
        url + "/listarRespaldosMantenimiento/",
        "GET",
      );

      if (!resultado || resultado.ok !== true) {
        throw new Error(
          resultado?.error || "No se pudieron listar los respaldos.",
        );
      }

      renderTablaRespaldos("#datosTableVps", resultado.vps, "vps");
      renderTablaRespaldos("#datosTableNube", resultado.nube, "nube");
      renderTablaRespaldos(
        "#datosTableImportados",
        resultado.importados,
        "importado",
      );
    } catch (error) {
      alertError("Error", error?.message || String(error));
    }
  };

  // buscar en las tres tablas
  document.getElementById("buscarBD").addEventListener("input", function () {
    const texto = this.value.toUpperCase();
    document
      .querySelectorAll(
        "#datosTableVps tr, #datosTableNube tr, #datosTableImportados tr",
      )
      .forEach((tr) => {
        const valor = (tr.cells[0]?.textContent || "").toUpperCase();
        tr.style.display = valor.includes(texto) ? "" : "none";
      });
  });

  // Pestañas VPS / Nube / Importados
  const panelesRespaldos = {
    vps: "#panelRespaldosVps",
    nube: "#panelRespaldosNube",
    importados: "#panelRespaldosImportados",
  };

  document.querySelectorAll("#tabsRespaldos [data-origen]").forEach((tab) => {
    tab.addEventListener("click", function () {
      const origen = this.getAttribute("data-origen");

      document
        .querySelectorAll("#tabsRespaldos [data-origen]")
        .forEach((t) => t.classList.remove("active"));
      this.classList.add("active");

      Object.entries(panelesRespaldos).forEach(([clave, selector]) => {
        document
          .querySelector(selector)
          ?.classList.toggle("d-none", clave !== origen);
      });
    });
  });

  // Subida de un respaldo desde el PC
  const MAX_UPLOAD =
    Number(
      document.querySelector("#formSubirRespaldo")?.dataset.maxBytes,
    ) || 256 * 1024 * 1024;

  document
    .querySelector("#formSubirRespaldo")
    ?.addEventListener("submit", async function (evento) {
      evento.preventDefault();

      const input = this.querySelector('input[type="file"]');
      const archivo = input?.files?.[0];

      if (!archivo) {
        alertError("Error", "Seleccione un archivo .zip o .sql.gz.");
        return;
      }

      if (archivo.size > MAX_UPLOAD) {
        alertError("Error", "El archivo supera el máximo permitido (256 MB).");
        return;
      }

      try {
        const datos = new FormData(this);
        const respuesta = await executePetition(
          url + "/subirRespaldo/",
          "POST",
          datos,
        );

        if (!respuesta?.ok) {
          throw new Error(respuesta?.error || "No se pudo subir el respaldo.");
        }

        alertSuccess(respuesta.message || "Respaldo subido correctamente.");
        this.reset();
        await cargarRespaldos();
      } catch (error) {
        alertError("Error", error?.message || String(error));
      }
    });

  // Se registra una sola vez, no cada vez que se abre el modal.
  document.getElementById("btnRestaurar").addEventListener("click", function () {
    modalBaseDatos.hide();
    alertConfirm(
      "¿Desea restaurar la copia de seguridad más reciente del VPS?",
      restaurarRespaldo,
      ["vps", "nohay"],
    );
  });

  const formularioVU = document.querySelector("#fVerificacionU");
  let semaforo = 0;

  const VerificacionUsuario = async (tipoBtn) => {
    if (semaforo === 1) return false;

    semaforo = 1;
    document.querySelector("#loaderModal").classList.add("desvanecimiento");

    try {
      // llamo la función
      const data = new FormData(formularioVU);
      const resultadoVU = await executePetition(
        url + "/verificacionU/",
        "POST",
        data,
      );

      const esValido =
        resultadoVU === true ||
        resultadoVU === 1 ||
        resultadoVU?.ok === true;

      if (!esValido) {
        alertError(
          "Error",
          resultadoVU?.error ||
            "Contraseña incorrecta, o el usuario no tiene el permiso.",
        );
        return false;
      }

      if (tipoBtn === "modalDescargarBD") {
        document
          .querySelector("#loaderModal")
          .classList.remove("desvanecimiento");
        modalVerif.hide();
        alertConfirm("¿Desea descargar la base de datos?", generarResp);
      } else if (tipoBtn === "modalRestablecerBD") {
        await cargarRespaldos();
        // abre el modal de Bootstrap
        modalBaseDatos.show();
        modalVerif.hide();
      }

      return true;
    } catch (error) {
      alertError("Error", error?.message || String(error));
      return false;
    } finally {
      semaforo = 0;
      document
        .querySelector("#loaderModal")
        .classList.remove("desvanecimiento");
    }
  };

  let semaforoDos = 0;
  const generarResp = async () => {
    if (semaforoDos === 1) return;

    semaforoDos = 1;
    document.querySelector("#loaderModal").classList.add("desvanecimiento");

    try {
      const data = new FormData();
      data.append("tipo", "completo");

      const resp = await executePetition(
        url + "/generarRespaldo/",
        "POST",
        data,
      );

      if (resp && resp.ok) {
        alertSuccess(resp.message || "La copia de seguridad se creó con éxito.");

        // La copia se genera en el VPS y se descarga al PC en el mismo paso.
        if (resp.descarga) {
          descargarArchivo(resp.descarga, resp.archivo || "");
        }
      } else {
        throw new Error(
          resp?.error || "No se pudo crear la copia de seguridad.",
        );
      }
    } catch (error) {
      alertError("Error", error?.message || String(error));
    } finally {
      semaforoDos = 0;
      document
        .querySelector("#loaderModal")
        .classList.remove("desvanecimiento");
    }
  };

  let semaforoTres = 0;
  async function restaurarRespaldo(datos) {
    if (semaforoTres === 1) return;

    let origen = "vps";
    let archivo = "nohay";

    if (Array.isArray(datos)) {
      origen = datos[0] || "vps";
      archivo = datos[1] || "nohay";
    } else if (typeof datos === "string" && datos !== "") {
      archivo = datos;
    }

    let endpoint = url + "/restaurarRespaldo/";
    if (origen === "nube") {
      endpoint = url + "/restaurarRespaldoNube/";
    } else if (origen === "importado") {
      endpoint = url + "/restaurarRespaldoImportado/";
    }

    semaforoTres = 1;
    document.querySelector("#loaderModal").classList.add("desvanecimiento");

    try {
      const data = new FormData();

      const resp = await executePetition(
        endpoint + encodeURIComponent(archivo),
        "POST",
        data,
      );

      if (resp && resp.ok) {
        alertSuccess(resp.message || "La base de datos se restauró con éxito.");
        modalBaseDatos.hide();
        await cargarRespaldos();
      } else {
        throw new Error(
          resp?.error || "No se pudo restaurar la base de datos.",
        );
      }
    } catch (error) {
      alertError("Error", error?.message || String(error));
    } finally {
      semaforoTres = 0;
      document
        .querySelector("#loaderModal")
        .classList.remove("desvanecimiento");
    }
  }

  document.querySelectorAll(".btnVerificarV").forEach((btn) => {
    btn.addEventListener("click", function () {
      clearStyleVInputs();
      formularioVU.reset();
    });
  });

  const modalV = document.querySelector("#Verificar");

  document.querySelector("#descarBd").addEventListener("click", function () {
    modalV.setAttribute("data-verific", "descargar");
  });
  document.querySelector("#btnRD").addEventListener("click", function () {
    modalV.setAttribute("data-verific", "restaurar");
  });

  let verificarFormularioV = inicializarValidacionFormulario(formularioVU);

  formularioVU.addEventListener("submit", async function (e) {
    e.preventDefault();

    const esValido = verificarFormularioV();

    if (esValido) {
      const verificar = modalV.getAttribute("data-verific");
      let resultado = false;

      if (verificar === "descargar") {
        resultado = await VerificacionUsuario("modalDescargarBD");
      }
      if (verificar === "restaurar") {
        resultado = await VerificacionUsuario("modalRestablecerBD");
      }
      if (verificar === "descargarFila") {
        resultado = await VerificacionUsuario("soloVerificar");

        if (resultado && archivoDescargaFila) {
          const token =
            document
              .querySelector('meta[name="csrf-token"]')
              ?.getAttribute("content") || "";
          const href =
            url +
            "/descargarRespaldo/" +
            encodeURIComponent(archivoDescargaFila) +
            "?token=" +
            encodeURIComponent(token);

          modalVerif.hide();
          descargarArchivo(href, archivoDescargaFila);
          archivoDescargaFila = "";
        }
      }

      if (resultado) {
        formularioVU.reset();
        clearStyleVInputs();
      }
    } else {
      alertError(
        "Error",
        "Por favor verifique que todos los datos estén correctos.",
      );
    }
  });

  document.querySelectorAll(".toggle-password").forEach(function (toggle) {
    toggle.addEventListener("click", function () {
      const input = document.getElementById(this.getAttribute("data-target"));
      const ojoVer = this.querySelector(".ojo-ver");
      const ojoOcultar = this.querySelector(".ojo-ocultar");

      if (input.type === "password") {
        input.type = "text";
        ojoVer.classList.add("d-none");
        ojoOcultar.classList.remove("d-none");
      } else {
        input.type = "password";
        ojoVer.classList.remove("d-none");
        ojoOcultar.classList.add("d-none");
      }
    });
  });
});
