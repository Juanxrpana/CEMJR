// Objeto con las expresiones regulares para validar cada tipo de campo
const expresiones = {
    nombre: {
        // Acepta palabras con inicial mayúscula, partículas (De, Del, La, Los) y Jr.
        expresion: /^(?=.*[A-ZÁÉÍÓÚÑ][a-záéíóúñ]{2,})(?:(?:[A-ZÁÉÍÓÚÑ][a-záéíóúñ]{2,})|(?:De|de|Del|del|La|la|Los|los|Jr))(?: (?:(?:[A-ZÁÉÍÓÚÑ][a-záéíóúñ]{2,})|(?:De|de|Del|del|La|la|Los|los|Jr)))*$/u,
        mensajeError:
            "El nombre debe iniciar con mayúscula, usar solo letras y espacios, y permitir las partículas De, Del, La, Los y Jr.",
    },
    categoria: {
        // Inicia con mayúscula, permite letras (mayúsculas o minúsculas), acentos y espacios.
        expresion: /^[A-ZÁÉÍÓÚÑ][a-zA-ZáéíóúñÁÉÍÓÚÑ\s]{2,49}$/,
        mensajeError:
            "La categoría debe iniciar con mayúscula, contener al menos 3 letras y solo puede incluir letras y espacios.",
    },
    patologia: {
        // Inicia con mayúscula. Permite letras, números, espacios y guiones. Mínimo 3 caracteres.
        expresion: /^[A-ZÁÉÍÓÚÑ][a-zA-ZáéíóúñÁÉÍÓÚÑ0-9\s-]{2,70}$/,
        mensajeError:
            "El nombre de la patología debe iniciar con mayúscula, tener al menos 3 caracteres y solo puede incluir letras, números, espacios o guiones.",
    },

    codigo: {
        expresion: /^\d{6,11}$/,
        mensajeError: "El código debe contener solo números y tener al menos 6 caracteres",
    },

    apellido: {
        expresion: /^(?=.*[A-ZÁÉÍÓÚÑ][a-záéíóúñ]{2,})(?:(?:[A-ZÁÉÍÓÚÑ][a-záéíóúñ]{2,})|(?:De|de|Del|del|La|la|Los|los|Jr))(?: (?:(?:[A-ZÁÉÍÓÚÑ][a-záéíóúñ]{2,})|(?:De|de|Del|del|La|la|Los|los|Jr)))*$/u,
        mensajeError:
            "El apellido debe iniciar con mayúscula, usar solo letras y espacios, y permitir las partículas De, Del, La, Los y Jr.",
    },

    usuario: {
        expresion: /^[a-zA-Z0-9._-]{8,16}$/,
        mensajeError: "Usuario incorrecto, debe tener al menos 8 caracteres",
    },
    correo: {
        expresion: /^[a-zA-Z0-9_.+-]+@[a-zA-Z0-9-]+\.[a-zA-Z0-9-.]+$/,
        mensajeError: "El correo debe tener un formato válido (ej: ejemplo@dominio.com)",
    },
    password: {
        expresion: /^(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,12}$/,
        mensajeError:
            "La contraseña debe tener entre 8 y 12 caracteres, incluir al menos una mayúscula, un número y un carácter especial.",
    },
    passwordNew: {
        expresion: /^(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,12}$/,
        mensajeError:
            "La contraseña debe tener entre 8 y 12 caracteres, incluir al menos una mayúscula, un número y un carácter especial.",
    },
    passwordConf: {
        expresion: /^(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,12}$/,
        mensajeError:
            "La contraseña debe tener entre 8 y 12 caracteres, incluir al menos una mayúscula, un número y un carácter especial.",
    },
    cedula: {
        // Los menores de edad usan la cédula del representante con sufijo -R1.
        expresion: /^[1-9][0-9]{6,7}(-R[0-9]{1,2})?$/,
        mensajeError:
            "La cédula debe tener entre 7 y 8 dígitos. Para menores de edad use la cédula del representante con sufijo -R (ej: 12345678-R1).",
    },
    telefono: {
        expresion: /^(0?)(412|414|416|424|426|422|212|24[1-9]|25[1-9])\d{7}$/,
        mensajeError: 'El Teléfono solo debe contener y comen números, comenzando con "0412 o 0414 o 0416 o 0424 o 0426 o 0422',
    },
    telefonoPaciente: {
        expresion: /^0(412|422|414|416|424|426)\d{7}$/,
        mensajeError: "El teléfono del paciente debe comenzar con 0412, 0422, 0414, 0416, 0424 o 0426.",
    },
    direccion: {
        expresion: /^[A-Za-zÁÉÍÓÚÑáéíóúñ0-9\s.,#\-°]{10,150}$/,
        mensajeError: "La dirección debe tener entre 10 y 150 caracteres.",
    },
    descripcion: {
        expresion: /^([A-ZÁÉÍÓÚÑ][a-záéíóúñ0-9\s\.,#-]{8,})$/,
        mensajeError: "La descripción debe iniciar con mayúscula y tener al menos 8 caracteres.",
    },
    fn: { expresion: /^\d{4}\-\d{2}\-\d{2}$/, mensajeError: "" },
    fechaDeCita: { expresion: /^\d{4}\-\d{2}\-\d{2}$/, mensajeError: "" },
    cantidad: {
        expresion: /^([1-9]{1})([0-9]{0,3})?$/,
        mensajeError: "La cantidad debe ser entre 1 y 9999",
    },
    precio: {
        expresion: /^(?=.*[1-9])(?:\d+|\d{1,3}(?:[.,]\d{3})+)(?:[.,]\d{1,2})?$/,
        mensajeError: "El precio debe ser un número mayor que cero, con hasta 2 decimales (ej: 1.00, 10.50).",
    },

    referencia: {
        expresion: /^\d{4}$/,
        mensajeError: "La Referencia debe tener solo ultimos 4 numeros",
    },
    fechaDeVencimiento: { expresion: /^\d{4}\-\d{2}\-\d{2}$/, mensajeError: "" },
    lote: {
        expresion: /^[0-9]{4,10}$/,
        mensajeError: "El número de lote debe contener solo números, entre 4 y 10 dígitos",
    },
    marca: {
        expresion: /^[A-ZÁÉÍÓÚÑ][a-záéíóúñ\s]{4,11}$/,
        mensajeError: "La marca debe iniciar con mayúscula y tener entre 5 y 11 caracteres.",
    },
    medida: {
        // Acepta número + unidad, con o sin espacio, en mayúsculas o minúsculas.
        expresion: /^\d+(?:[.,]\d+)?\s*(?:ml|l|g|kg|mg|m|cm|mm|unidad(?:es)?|caja(?:s)?|frasco(?:s)?|tableta(?:s)?|ampolla(?:s)?|sobre(?:s)?|tubo(?:s)?|botella(?:s)?|pote(?:s)?|par(?:es)?)$/i,
        mensajeError: "La medida debe ser número + unidad (ej.: 200 ml, 10 g, 1 caja).",
    },
    stockMinimo: {
        expresion: /^([1-9]{1})([0-9]{1})?$/,
        mensajeError: "El stock mínimo debe ser al menos 1",
    },
    genero: {
        expresion: /^(Masculino|Femenino)$/,
        mensajeError: "El género debe ser Masculino o Femenino",
    },

    proveedor: {
        expresion: /^[a-zA-Z0-9]{10,}$/,
        mensajeError: "El proveedor esta mal seleccionado",
    },

    id_personal: {
        expresion: /^[a-zA-Z0-9]{10,}$/,
        mensajeError: "El Doctor esta mal seleccionado",
    },

    id_rol: {
        expresion: /^[a-zA-Z0-9]{10,}$/,
        mensajeError: "El rol esta mal seleccionado",
    },

    id_insumo: {
        expresion: /^[a-zA-Z0-9]{10,}$/,
        mensajeError: "El insumo esta mal seleccionado",
    },
    id_categoria: {
        expresion: /^[a-zA-Z0-9]{10,}$/,
        mensajeError: "El servicio esta mal seleccionado",
    },
    id_servicioMedico: {
        expresion: /^[a-zA-Z0-9]{10,}$/,
        mensajeError: "El servicio médico esta mal seleccionado",
    },
    id_doctor: {
        expresion: /^[a-zA-Z0-9]{10,}$/,
        mensajeError: "El doctor esta mal seleccionado",
    },
    indicaciones: {
        // Mayúscula inicial, letras, números, espacios y puntuación básica.
        expresion: /^[A-ZÁÉÍÓÚÑ][A-Za-záéíóúñ0-9\s,.;:()\/%°#\-¿?¡!"'\n\r]{7,}$/,
        mensajeError:
            "Debe iniciar con mayúscula y tener al menos 8 caracteres (se permiten signos de puntuación básicos).",
    },
    diagnostico: {
        expresion: /^[A-ZÁÉÍÓÚÑ][A-Za-záéíóúñ0-9\s,.;:()\/%°#\-¿?¡!"'\n\r]{7,}$/,
        mensajeError:
            "El diagnóstico debe iniciar con mayúscula y tener al menos 8 caracteres (se permiten signos de puntuación básicos).",
    },

    historial: {
        expresion: /^[A-Za-z0-9áéíóúÁÉÍÓÚñÑ\s,.;:()\/%°#\-]{8,}$/,
        mensajeError:
            "El historial debe tener al menos 8 caracteres (se permiten signos de puntuación básicos).",
    },

    historialE: {
        expresion: /^[A-Za-z0-9áéíóúÁÉÍÓÚñÑ\s,.;:()\/%°#\-]{8,}$/,
        mensajeError:
            "El historial debe tener al menos 8 caracteres (se permiten signos de puntuación básicos).",
    },

    historialEnF: {
        expresion: /^[A-Za-z0-9áéíóúÁÉÍÓÚñÑ\s,.;:()\/%°#\-]{8,}$/,
        mensajeError:
            "El historial debe tener al menos 8 caracteres (se permiten signos de puntuación básicos).",
    },

    imagen: {
        expresion: /^[a-zA-Z0-9áéíóúÁÉÍÓÚñÑ ._()-]+\.(jpe?g|png)$/i,
        mensajeError: "La imagen debe ser .jpg, .jpeg o .png",
    },

    rif: {
        expresion: /^[VJEGP]\-[0-9]{8,9}$/,
        mensajeError: "El RIF debe tener el formato V-12345678 o J-12345678",
    },
    tipo: {
        expresion: /^(Cita|Examenes)$/,
        mensajeError: "Debe seleccionar un tipo de servicio válido",
    },
    severidad: {
        expresion: /^(LEVE|MODERADA|GRAVE)$/,
        mensajeError: "Debe seleccionar la severidad",
    },

    precioD: {
        expresion: /^(?=.*[1-9])(?:\d+|\d{1,3}(?:[.,]\d{3})+)(?:[.,]\d{1,2})?$/,
        mensajeError: "El precio debe ser un número mayor que cero, con hasta 2 decimales (ej: 1.00, 10.50).",
    },
    precioBs: {
        expresion: /^(?=.*[1-9])(?:\d+|\d{1,3}(?:[.,]\d{3})+)(?:[.,]\d{1,2})?$/,
        mensajeError: "El precio debe ser un número mayor que cero, con hasta 2 decimales (ej: 1.00, 10.50).",
    },
    id_especialidad: {
        expresion: /^[a-zA-Z0-9]{10,}$/,
        mensajeError: "La especialidad esta mal selecionada",
    },
};

// Nueva función para validar fechas no futuras ni pasadas
function validarFecha(input, arrayElementos, campo, formulario, esEdicion = false) {
    let { pError, check, error } = arrayElementos;
    const valorFecha = new Date(`${input.value}T00:00:00`);
    const fechaHoy = new Date();
    // Establece el tiempo a la medianoche para comparación
    fechaHoy.setHours(0, 0, 0, 0);

    if (pError) {
        pError.classList.add("fw-bold");
        pError.classList.add("p-error-validaciones");
    }

    if (campo == "fn") {
        actualizarEstadoInput(input, "incorrecto", formulario);
        if (!expresiones.fn.expresion.test(input.value)) {
            if (pError) {
                pError.textContent = "La fecha debe tener el formato YYYY-MM-DD.";
                pError.classList.remove("d-none");
            }
            chulitoYX(check, error, "inValido");
            return false;
        } else if (valorFecha > fechaHoy) {
            if (pError) {
                pError.textContent = "La fecha no puede ser del futuro.";
                pError.classList.remove("d-none");
            }
            chulitoYX(check, error, "inValido");
            return false;
        }
    } else if (campo == "fechaDeCita") {
        actualizarEstadoInput(input, "incorrecto", formulario);
        if (!expresiones.fn.expresion.test(input.value)) {
            if (pError) {
                pError.textContent = "La fecha debe tener el formato YYYY-MM-DD.";
                pError.classList.remove("d-none");
            }
            chulitoYX(check, error, "inValido");
            return false;
        } else if (valorFecha < fechaHoy) {
            if (pError) {
                pError.textContent = "La fecha no puede ser del pasado.";
                pError.classList.remove("d-none");
            }
            chulitoYX(check, error, "inValido");
            return false;
        }
    } else if (campo === "fechaDeVencimiento") {
        actualizarEstadoInput(input, "incorrecto", formulario);
        if (!expresiones.fechaDeVencimiento.expresion.test(input.value)) {
            if (pError) {
                pError.textContent = "La fecha debe tener el formato YYYY-MM-DD.";
                pError.classList.remove("d-none");
            }
            chulitoYX(check, error, "inValido");
            return false;
        } else if (!esEdicion && valorFecha <= fechaHoy) {
            if (pError) {
                pError.textContent = "La fecha de vencimiento no puede ser del pasado o de hoy.";
                pError.classList.remove("d-none");
            }
            chulitoYX(check, error, "inValido");
            return false;
        }
    }
    // Si pasa todas las validaciones
    chulitoYX(check, error, "valido");
    if (pError) pError.classList.add("d-none");
    actualizarEstadoInput(input, "correcto", formulario);
    return true;
}

// Función para validar los campos de tipo <select>
function validarSelect(select, arrayElementos, campos, formulario, attExpresion) {
    let { pError, check, error } = arrayElementos;
    if (pError) {
        pError.classList.add("fw-bold");
        pError.classList.add("p-error-validaciones");
    }

    const definicion = expresiones[attExpresion];

    // Un select sin regla explícita no debe bloquear el envío.
    if (!definicion?.expresion) {
        campos[select.name] = true;
        actualizarEstadoInput(select, "correcto", formulario);
        return true;
    }

    const valorValido =
        select.value !== "selection" &&
        select.value !== "" &&
        definicion.expresion.test(select.value);

    if (!valorValido) {
        if (pError) {
            pError.textContent = "Por favor, selecciona una opción válida.";
            pError.classList.remove("d-none");
        }
        chulitoYX(check, error, "inValido");
        campos[select.name] = false;
        actualizarEstadoInput(select, "incorrecto", formulario);
        return false;
    }

    if (pError) pError.classList.add("d-none");
    chulitoYX(check, error, "valido");
    campos[select.name] = true;
    actualizarEstadoInput(select, "correcto", formulario);
    return true;
}

// Función que valida un campo individual
function validarCampo(expresion, input, campo, campos, formulario, arrayElementos, mensajeError, valorAValidar) {
    let { pError, check, error } = arrayElementos;
    const valor = valorAValidar !== undefined ? valorAValidar : input.value;

    if (pError) {
        pError.innerText = mensajeError;
        pError.classList.add("fw-bold");
        pError.classList.add("p-error-validaciones");
    }

    if (expresion.test(valor)) {
        actualizarEstadoInput(input, "correcto", formulario);
        if (pError) pError.classList.add("d-none");
        chulitoYX(check, error, "valido");
        campos[campo] = true;
        return true;
    }

    actualizarEstadoInput(input, "incorrecto", formulario);
    if (pError) pError.classList.remove("d-none");
    chulitoYX(check, error, "inValido");
    campos[campo] = false;
    return false;
}

/**
 * Valida un input concreto y pinta su estado. Centraliza la lógica para que
 * los eventos y el submit validen exactamente igual.
 */
function validarElemento(input, formulario, campos) {
    const nameInput = input.name;
    const campoCustom = input.closest(".campo-custom");
    const arrayElementos = {
        pError: campoCustom?.querySelector("p"),
        check: campoCustom?.querySelector(".check"),
        error: campoCustom?.querySelector(".error"),
    };

    // Campos de referencia (por ejemplo, el precio en Bs calculado desde USD):
    // no se validan ni se pintan como error.
    if (input.dataset.referencia === "true" || input.readOnly) {
        input.parentElement?.classList.remove("invalido");
        campos[nameInput] = true;
        return true;
    }

    if (input.type === "file") {
        const archivoOpcionalVacio = !input.files.length && input.dataset.optionalFile === "true";
        const valido = archivoOpcionalVacio || input.dataset.imageValid === "true";
        input.parentElement.classList.toggle("valido", valido);
        input.parentElement.classList.toggle("invalido", !valido);
        campos[nameInput] = valido;
        return valido;
    }

    if (input.tagName === "SELECT") {
        return validarSelect(input, arrayElementos, campos, formulario, nameInput);
    }

    if (nameInput === "fn" || nameInput === "fechaDeCita" || nameInput === "fechaDeVencimiento") {
        const valido = validarFecha(
            input,
            arrayElementos,
            nameInput,
            formulario,
            formulario.classList.contains("editar"),
        );
        campos[nameInput] = valido;
        return valido;
    }

    const definicion = expresiones[input.dataset.regla || nameInput];

    // Un campo sin regla explícita no debe bloquear el envío.
    if (!definicion?.expresion) {
        campos[nameInput] = true;
        return true;
    }

    return validarCampo(
        definicion.expresion,
        input,
        nameInput,
        campos,
        formulario,
        arrayElementos,
        definicion.mensajeError ?? "",
    );
}

// Función que valida los campos cada vez que ocurre un evento en un input
function validarFormulario(e, formulario, campos) {
    validarElemento(e.target, formulario, campos);
}

/**
 * true si el campo está visible y por tanto debe validarse en el submit.
 * Los campos ocultos al editar (por ejemplo, la fecha de vencimiento del
 * insumo) se ignoran para no bloquear el envío.
 */
function campoVisible(input) {
    const campo = input.closest(".campo-custom");
    if (!campo) return true;
    if (campo.classList.contains("d-none")) return false;
    return campo.offsetParent !== null;
}

export function inicializarValidacionFormulario(formulario) {
    const campos = {};

    const inputs = formulario.querySelectorAll(".input-validar");
    // Inicializar campos
    inputs.forEach((input) => {
        campos[input.name] = false;
        if (input.type === "file") {
            input.addEventListener("change", (e) => {
                validarFormulario(e, formulario, campos);
            });
            return;
        }
        // Marcar como modificado cuando el usuario interactúa
        input.addEventListener("keyup", (e) => {
            validarFormulario(e, formulario, campos);
        });
        input.addEventListener("input", (e) => {
            validarFormulario(e, formulario, campos);
        });
        input.addEventListener("blur", (e) => {
            validarFormulario(e, formulario, campos);
        });
    });

    // Retornar función verificadora
    return function verificarFormulario() {
        let primerInvalido = null;

        Array.from(inputs).forEach((input) => {
            if (!campoVisible(input)) return;
            if (input.disabled || input.readOnly) return;

            const valido = validarElemento(input, formulario, campos);
            if (!valido && !primerInvalido) primerInvalido = input;
        });

        if (primerInvalido) {
            primerInvalido.focus({ preventScroll: true });
            primerInvalido.scrollIntoView({ block: "center", behavior: "smooth" });
            return false;
        }

        return true;
    };
}

/**
 * Devuelve las etiquetas de los campos que quedaron en estado inválido.
 * Se usa para mostrar un resumen concreto ("Revise: Precio, Medida").
 */
export function obtenerCamposInvalidos(formulario) {
    const etiquetas = [];

    formulario.querySelectorAll(".input-validar").forEach((input) => {
        const contenedor = input.parentElement;
        if (!contenedor?.classList.contains("invalido")) return;

        const campo = input.closest(".campo-custom");
        const etiqueta =
            campo?.previousElementSibling?.textContent?.trim() || input.name;

        if (etiqueta && !etiquetas.includes(etiqueta)) {
            etiquetas.push(etiqueta);
        }
    });

    return etiquetas;
}

// Función que actualiza el aspecto visual del input según su estado de validación
function actualizarEstadoInput(input, estado) {
    if (!input.parentElement) return;
    input.parentElement.classList.toggle("valido", estado === "correcto");
    input.parentElement.classList.toggle("invalido", estado === "incorrecto");
}

export function chulitoYX(check, error, Validar) {
    if (check) {
        if (Validar === "valido") check.classList.remove("d-none");
        else if (Validar === "inValido") check.classList.add("d-none");
        else if (Validar === "vacio") check.classList.add("d-none");
    }

    if (error) {
        if (Validar === "valido") error.classList.add("d-none");
        else if (Validar === "inValido") error.classList.remove("d-none");
        else if (Validar === "vacio") error.classList.add("d-none");
    }
}
