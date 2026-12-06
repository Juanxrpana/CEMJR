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

  const csrfToken =
    document
      .querySelector('meta[name="csrf-token"]')
      ?.getAttribute("content") || "";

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

  // buscar en la tabla
  document.getElementById("buscarBD").addEventListener("input", function () {
    const textMayuscl = this.value.toUpperCase();
    const trs = document.querySelectorAll("#datosTable tr");

    trs.forEach((tr) => {
      // nombre de la celda
      const valor = tr.cells[0].textContent.toUpperCase();
      tr.style.display = valor.includes(textMayuscl) ? "" : "none";
    });
  });

  // Lista los respaldos locales disponibles para restaurar.
  const bajarBdsNube = async () => {
    try {
      const resultadoConsulBd = await executePetition(
        url + "/bajarBdsNube/",
        "GET",
      );

      // El modelo devuelve un array. Se tolera también una respuesta
      // antigua con "noExisteRespaldos" para no romper la vista.
      const respaldos = Array.isArray(resultadoConsulBd)
        ? resultadoConsulBd
        : Array.isArray(resultadoConsulBd?.respaldos)
          ? resultadoConsulBd.respaldos
          : [];

      if (respaldos.length === 0) {
        document.querySelector("#datosTable").innerHTML =
          "<tr><td colspan='2' class='text-center text-muted'>No existen copias de seguridad disponibles</td></tr>";
        return;
      }

      let html = "";

      respaldos.forEach((res) => {
        const nombre = String(res);
        // Limpieza visual: reemplazamos los prefijos internos por algo
        // entendible para el usuario.
        const nombreAmigable = nombre
          .replace("full_", "")
          .replace("diff_", "")
          .replace("inc_", "")
          .replace("bd-", "Copia del ");

        const descarga =
          `${url}/descargarRespaldo/${encodeURIComponent(nombre)}` +
          `?token=${encodeURIComponent(csrfToken)}`;

        html += `   <tr>
                                <td><strong>${escapeHtml(nombreAmigable)}</strong></td>
                                <td class="d-flex gap-2 flex-wrap">
                                    <button data-base-datos="${escapeHtml(nombre)}" class="restaurarBDatos seleccionar rounded-5 p-2 btn btn-modals btnrestablecer" type="button">Seleccionar</button>
                                    <a href="${escapeHtml(descarga)}" download="${escapeHtml(nombre)}" class="seleccionar rounded-5 p-2 btn btn-outline-secondary">Descargar</a>
                                </td>
                            </tr>`;
      });

      document.querySelector("#datosTable").innerHTML = html;

      document.querySelectorAll(".restaurarBDatos").forEach((BD) => {
        BD.addEventListener("click", function () {
          const bd = this.getAttribute("data-base-datos");
          modalBaseDatos.hide();
          alertConfirm("¿Desea restaurar la base de datos?", restaurarRespaldo, bd);
        });
      });
    } catch (error) {
      alertError("Error", error?.message || String(error));
    }
  };

  // Se registra una sola vez, no cada vez que se abre el modal.
  document.getElementById("btnRestaurar").addEventListener("click", function () {
    modalBaseDatos.hide();
    alertConfirm(
      "¿Desea restaurar la copia de seguridad más reciente?",
      restaurarRespaldo,
      "nohay",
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
        await bajarBdsNube();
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
  async function restaurarRespaldo(DB) {
    if (semaforoTres === 1) return;

    semaforoTres = 1;
    document.querySelector("#loaderModal").classList.add("desvanecimiento");

    try {
      const destino = DB ? encodeURIComponent(DB) : "nohay";
      const data = new FormData();

      const resp = await executePetition(
        url + "/restaurarRespaldo/" + destino,
        "POST",
        data,
      );

      if (resp && resp.ok) {
        alertSuccess(resp.message || "La base de datos se restauró con éxito.");
        modalBaseDatos.hide();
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
