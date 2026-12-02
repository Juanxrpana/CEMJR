import {
  executePetition,
  alertConfirm,
  alertError,
  alertSuccess,
  initDataTable,
  hasPermision,
  initLoaderButton,
  finallyLoaderButton,
  setImgWithFallback,
} from "./generic/funtionGeneric.js";
import Paginator from "./generic/Paginator.js"; //paginacion
import { inicializarValidacionFormulario, obtenerCamposInvalidos } from "./generic/expresionesModulares.js";
import { initConversion } from "./generic/coversion.js";

addEventListener("DOMContentLoaded", function () {
  console.log("insumos/");

  const modalAgreInsumos = new bootstrap.Modal(
    document.getElementById("exampleModalagregarInsumos"),
  );

  const modalInfoInsumos = new bootstrap.Modal(
    document.getElementById("modal-exampleMostrar"),
  );

  const divTarjetsInsumo = document.getElementById("div-tarjets");
  const formInsumos = document.getElementById("modalAgregarInsumos");

  const contenedorImgEditar = document.getElementById("contenedor-img-editar");
  const imgEditar = document.getElementById("imgEditar");
  const contenedorImg = document.getElementById("contenedor-img");
  const idInsumoOculto = document.getElementById("idInsumoOculto");

  const divPapelera = document.getElementById("div-papelera");
  const urlBase = document.getElementById("urlBase").value;

  const id_rol_global = document.getElementById("id_rol_global").value;
  const btnRegistrarInsumo = document.getElementById("registrarInsumo");

  const modalLabelInsumos = document.getElementById("modalLabelInsumos");
  const btnModalInsumos = document.getElementById("btnModalInsumos");

  const selector = ".exampleTable";

  let url = "/Insumos";
  let urlActual = window.location.href;

  const traerInsumoCasiVencidos = async () => {
    try {
      let peticion = await fetch(
        "/Insumos/retornarLasEntradas",
      );
      if (!peticion.ok) return;
      let resultado = await peticion.json();
      if (!Array.isArray(resultado)) return;

      const alertasVencidos = document.querySelectorAll(".alertas-vencidos");
      // Las tarjetas actuales no muestran alertas de vencimiento: si no hay
      // contenedores, no hay nada que actualizar (evita errores en consola).
      if (!alertasVencidos.length) return;

      const botones = document.querySelectorAll(".botones-mostrar");
      botones.forEach((ele, index) => {
        const contenedor = alertasVencidos[index];
        if (!contenedor || !contenedor.children[1]) return;
        const dataIndex = ele.getAttribute("data-index");
        const insumoEncontrado = resultado.find(
          (res) => res && res.id_insumo_e == dataIndex,
        );
        if (insumoEncontrado) {
          contenedor.classList.remove("d-none");
          contenedor.classList.add("uk-alert-danger");
          contenedor.children[1].classList.add("p-error-validaciones");
          contenedor.children[1].innerText =
            `El insumo ${insumoEncontrado.nombre} del lote ${insumoEncontrado.numero_de_lote} vence el ${insumoEncontrado.fechaDeVencimiento}.`;
        } else {
          let tarjeta = contenedor.parentElement.parentElement.parentElement;
          if (tarjeta && tarjeta.children[0]) tarjeta.children[0].style.height = "56%";
        }
      });
    } catch (error) {
      console.warn("No se pudieron cargar los insumos próximos a vencer:", error);
    }
  };

  const infoInsumos = async (id_insumo) => {
    try {
      let peticion = await fetch("/Insumos/info/" + id_insumo);
      if (!peticion.ok) {
        throw new Error(`No se pudo cargar el insumo (HTTP ${peticion.status}).`);
      }

      let resultado = await peticion.json();
      const insumos = Array.isArray(resultado?.insumo) ? resultado.insumo : [];
      const vencimientos = Array.isArray(resultado?.vencimiento)
        ? resultado.vencimiento
        : [];

      if (insumos.length === 0) {
        throw new Error(resultado?.error || "El insumo no tiene información disponible.");
      }

      let parrafos = document.querySelectorAll(".parrafo");
      let srcImg = "";

      insumos.forEach((res, index) => {
        const vencimiento = vencimientos[index] || {};
        srcImg = res.imagen || "imagen-generica.svg";

        if (parrafos[0]) parrafos[0].innerText = `${res.nombre ?? ""}`;
        if (parrafos[1]) parrafos[1].innerText = `${res.descripcion ?? ""}`;
        if (parrafos[2]) parrafos[2].innerText = `${res.marca ?? ""}`;
        if (parrafos[3]) {
          parrafos[3].innerText = `${(Number(res.precio) || 0) * (Number(resultado.dolar) || 0)} BS`;
        }
        if (parrafos[4]) parrafos[4].innerText = `${Number(res.precio) || 0} $`;
        if (parrafos[5]) parrafos[5].innerText = res.iva ? "Contiene IVA" : "Excento de IVA";
        if (parrafos[6]) parrafos[6].innerText = `${vencimiento.fechaDeVencimiento ?? "—"}`;

        // Se buscan por name y no por posición: si se agrega/reordena un campo
        // en el modal, la edición sigue trayendo los datos correctos.
        const setCampoEditar = (name, value) => {
          const campo = formInsumos.querySelector(`[name="${name}"]`);
          if (campo) campo.value = value ?? "";
        };

        setCampoEditar("nombre", res.nombre);
        setCampoEditar("descripcion", res.descripcion);
        setCampoEditar("marca", res.marca);
        setCampoEditar("medida", res.medida);
        setCampoEditar("fechaDeVencimiento", vencimiento.fechaDeVencimiento);
        setCampoEditar("stockMinimo", res.stockMinimo);

        formInsumos.querySelectorAll(".input-validar").forEach((inp) => {
          let divParent = inp.closest(".campo-custom");

          if (!inp.classList.contains("campo-editar")) {
            divParent?.classList.add("d-none");
            divParent?.previousElementSibling?.classList.add("d-none");
            inp.parentElement.classList.add("valido");
          } else {
            if (inp.getAttribute("type") == "file") {
              inp.parentElement.classList.add("valido");
            } else {
              inp.dispatchEvent(new Event("keyup", { bubbles: true }));
            }
          }
        });

        contenedorImg.classList.add("d-none");
        contenedorImgEditar.classList.remove("d-none");
        const rutaImagen = srcImg === "imagen-generica.svg"
          ? `${urlBase}../src/assets/images/img/imagen-generica.svg`
          : `${urlBase}../src/assets/images/img_ingresadas_por_usuarios/insumos/${encodeURIComponent(srcImg)}`;
        setImgWithFallback(
          imgEditar,
          rutaImagen,
          `${urlBase}../src/assets/images/img/imagen-generica.svg`,
        );

        document
          .querySelector(".btn-eliminar")
          ?.setAttribute("data-index", res.id_insumo);

        idInsumoOculto.value = id_insumo;
        formInsumos.classList.add("editar");

        document.getElementById("vencimiento")?.classList.add("d-none");
        document
          .getElementById("vencimiento")
          ?.querySelector(".input-custom")
          ?.classList.add("valido");
        contenedorImgEditar.classList.remove("d-none");

        modalLabelInsumos.innerText = "Modificar Insumos";
        btnModalInsumos.innerText = "Modificar";
      });
    } catch (error) {
      console.error("Error al cargar insumo para editar:", error);
      alertError("Error", error.message || "No se pudo cargar el insumo.");
    }
  };

  const readInsumos = async (contenedor) => {
    try {
      const items = await executePetition(`${url}/insumosAjax`, "GET");
      console.log(items);
      let objValidationImg = {
        setImgWithFallback,
        imgSrcDefecto: `${urlBase}../src/assets/images/img/imagen-generica.svg`,
      };

      const paginator = new Paginator(
        items,
        3,
        "cardContainer",
        "pagination",
        "searchInput",
        returnFragmentHtml,
        "id_insumo",
        infoInsumos,
        objValidationImg,
      );

      paginator.displayItems();

      document.querySelectorAll(".id_usuario_bitacora").forEach((ele) => {
        ele.value = document.getElementById("id_usuario_session").value;
      });

      //llamar las funcion de eliminar

      document
        .querySelector(".btn-eliminar")
        .addEventListener("click", function () {
          const data = [this.getAttribute("data-index"), 0];
          console.log(data);
          alertConfirm(
            "Esta seguro de eliminar el insumo?",
            deleteInsumo,
            data,
          );
        });

      hasPermision(id_rol_global, "Insumos", "guardar", ".btnOpenModal"); //guardar
      hasPermision(id_rol_global, "Insumos", "eliminar", ".btn-eliminar"); //elimanar
      hasPermision(id_rol_global, "Insumos", "editar", ".btn-editar"); //editar
    } catch (error) {
      console.log(error);
      alertError("Error", error);
    }
  };

  const readPapeleraInsumos = async (contenedor) => {
    try {
      // si ya existe DataTable, destrúyela
      if ($.fn.DataTable.isDataTable(selector)) {
        $(selector).DataTable().clear().destroy();
      }

      const columns = [
        { data: "nombre" },
        { data: "descripcion" },
        { data: "precio" },
        { data: "cantidad_inventario" },
        { data: "stockMinimo" },
        {
          data: null,
          orderable: false,
          render: function (data, type, row) {
            return `
              <button class="btn btn-tabla mb-1 btn-dt-tabla btnRestablecer" data-index="${row.id_insumo}" title="Restablecer" >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-counterclockwise" viewBox="0 0 16 16">
                      <path fill-rule="evenodd" d="M8 3a5 5 0 1 1-4.546 2.914.5.5 0 0 0-.908-.417A6 6 0 1 0 8 2v1z" />
                      <path d="M8 4.466V.534a.25.25 0 0 0-.41-.192L5.23 2.308a.25.25 0 0 0 0 .384l2.36 1.966A.25.25 0 0 0 8 4.466z" />
                    </svg></button>
            `;
          },
        },
      ];

      const asignarEventos = () => {
        document.querySelectorAll(".btnRestablecer").forEach((btn) => {
          btn.addEventListener("click", function () {
            const data = [this.getAttribute("data-index"), 1];
            alertConfirm(
              "Esta seguro de restablecer el insumo?",
              restablecerInsumo,
              data,
            );
          });
        });
      };

      initDataTable(
        selector,
        url + "/papeleraInsumosAjax",
        columns,
        (data) => {
          console.log(data);
        },
        asignarEventos,
      );

      hasPermision(id_rol_global, "Insumos", "eliminar", ".btnRestablecer"); //editar
    } catch (error) {
      alertError("Error", error);
    }
  };

  //create
  const createInsumos = async (form) => {
    try {
      initLoaderButton(btnModalInsumos);
      const data = new FormData(form);
      let result = await executePetition(url + "/guardarInsumo", "POST", data);
      console.log(result);
      if (result.ok) {
        alertSuccess(result.message);
        modalAgreInsumos.hide();
        readInsumos(divTarjetsInsumo);
      } else throw new Error(`${result.error}`);
    } catch (error) {
      alertError("Error", error);
    } finally {
      finallyLoaderButton(btnModalInsumos);
    }
  };

  //delete

  const deleteInsumo = async (data) => {
    try {
      const payload = { id: data[0], estado: data[1] };
      const result = await executePetition(url + `/eliminar`, "POST", payload);
      if (result.ok) {
        modalInfoInsumos.hide();
        alertSuccess(result.message);
        readInsumos(divTarjetsInsumo);
      } else throw new Error(`${result.error}`);
    } catch (error) {
      alertError("Error", error);
    }
  };

  const restablecerInsumo = async (data) => {
    try {
      const payload = { id: data[0], estado: data[1] };
      const result = await executePetition(url + `/eliminar`, "POST", payload);
      if (result.ok) {
        modalInfoInsumos.hide();
        alertSuccess(result.message);
      } else throw new Error(`${result.error}`);
    } catch (error) {
      alertError("Error", error);
    }
  };

  //update
  const updateInsumos = async (form) => {
    try {
      initLoaderButton(btnModalInsumos);
      const data = new FormData(form);
      let result = await executePetition(url + "/editar", "POST", data);
      console.log(result);
      if (result.ok) {
        alertSuccess(result.message);

        const inputImagen = form.querySelector('input[type="file"]');
        if (inputImagen) {
          inputImagen.value = "";
          inputImagen.dispatchEvent(new Event("change", { bubbles: true }));
        }
        modalAgreInsumos.hide();
        readInsumos(divTarjetsInsumo);
      } else throw new Error(`${result.error}`);
    } catch (error) {
      console.log(error);
      alertError("Error", error);
    } finally {
      finallyLoaderButton(btnModalInsumos);
    }
  };

  //RETURN fragment html card
  const returnFragmentHtml = (element) => {
            const imagen = element.imagen === "imagen-generica.svg"
              ? `${urlBase}../src/assets/images/img/imagen-generica.svg`
              : `${urlBase}../src/assets/images/img_ingresadas_por_usuarios/insumos/${encodeURIComponent(element.imagen)}`;
            return `
          <div class="card contenido mb-4 mx-2" style="width: 18rem;">
                <img src="${imagen}" class="card-img-top" style="width: 100%; height: 200px; object-fit: cover;" alt="Imagen de ${element.nombre}">
        <div class="card-body">
            <h5 class=" titulo">${element.nombre}</h5>

            <p class="mt-3">Medida: ${element.medida}</p>
            <p class="mt-3">Stock-Min: ${element.stockMinimo}</p>

              <p class="${parseInt(element.disponible) <= 0 ? "text-danger" : ""}">Cantidad: ${
                element.disponible
              }</p>                                   

                                    <button href="#" class=" caja-btn-margin btn btn-modals botones-mostrar" data-index="${
                                      element.id_insumo
                                    }"
                                        data-bs-toggle="modal" data-bs-target="#modal-exampleMostrar">Mostrar</button>
        </div>
    </div>`;
  };

  traerInsumoCasiVencidos();

  console.log(urlActual);
  if (!urlActual.includes("papelera")) {
    readInsumos(divTarjetsInsumo);
  } else {
    readPapeleraInsumos(divPapelera);
  }

  //limipiar formularion
  if (btnRegistrarInsumo) {
    btnRegistrarInsumo.addEventListener("click", function () {
      formInsumos.querySelectorAll(".input-validar").forEach((input) => {
        input.value = "";
        if (input.type === "file") {
          input.dispatchEvent(new Event("change", { bubbles: true }));
        }
        input.parentElement.classList.remove("valido");
        input.parentElement.classList.remove("invalido");

        input.nextElementSibling.children[0].classList.add("d-none");
        input.nextElementSibling.children[1].classList.add("d-none");

        let div = input.closest(".campo-custom");
        div.querySelector(".error-msg").classList.add("d-none");
      });

      document.getElementById("vencimiento").classList.remove("d-none");
      contenedorImgEditar.classList.add("d-none");

      // Al editar se ocultan los campos que no son editables. Al volver a
      // "Registrar" hay que mostrarlos de nuevo para que la validación y el
      // formulario completo funcionen.
      formInsumos.querySelectorAll(".campo-custom").forEach((campo) => {
        campo.classList.remove("d-none");
        if (campo.previousElementSibling) {
          campo.previousElementSibling.classList.remove("d-none");
        }
      });

      modalLabelInsumos.innerText = "Agrega Insumos";
      btnModalInsumos.innerText = "Agregar";

      contenedorImg.classList.add("d-none");
    });
  }

  let verificarFormularioInsumo = inicializarValidacionFormulario(formInsumos);

  initConversion(formInsumos);
  formInsumos.addEventListener("submit", function (e) {
    e.preventDefault();

    let esValido = verificarFormularioInsumo();
    if (esValido) {
      if (formInsumos.classList.contains("editar")) {
        console.log("editar");
        updateInsumos(this);
      } else {
        createInsumos(this);
        console.log("guardar");
      }
    } else {
      const invalidos = obtenerCamposInvalidos(formInsumos);
      alertError(
        "Error",
        invalidos.length
          ? `Revise: ${invalidos.join(", ")}`
          : "Por favor verifique que todos los datos estén correctos.",
      );
    }
  });
});
