/* ═══════════════════════════════════════════════════════════════════════════
   ASISTENTE IA · lógica del botón flotante y del modal
   ---------------------------------------------------------------------------
   El navegador NUNCA llama a FastAPI directamente: manda la consulta a
   Chat/preguntar (PHP), que hace de proxy y adjunta la API key y los datos
   del usuario. Aquí solo se pinta la conversación.
   ═══════════════════════════════════════════════════════════════════════════ */

import { mdRender, textoPlano, escaparHtml } from "./generic/chatMarkdown.js";
import { alertSuccess, alertError } from "./generic/funtionGeneric.js";

const BASE = "";
const ENDPOINT = `${BASE}/Chat/preguntar`;
const CLAVE_SESION = "cem_chat_session_id";
const CLAVE_HISTORIAL = "cem_chat_historial";
const AVISO_IA_DEFAULT =
    "Respuesta generada con asistencia de IA. No sustituye una consulta médica.";

const $btnFlotante = document.getElementById("chatFlotante");
const $modalEl = document.getElementById("chatModal");
const $mensajes = document.getElementById("chatModalMensajes");
const $form = document.getElementById("chatModalForm");
const $input = document.getElementById("chatModalInput");
const $btnEnviar = document.getElementById("chatModalEnviar");
const $btnEnviarTexto = document.getElementById("chatModalEnviarTexto");
const $escribiendo = document.getElementById("chatModalEscribiendo");
const $accion = document.getElementById("chatModalAccion");
const $borrarMemoria = document.getElementById("chatBorrarMemoria");

if ($btnFlotante && $modalEl) {
    const modal = new bootstrap.Modal($modalEl);
    const LOGO = $mensajes.dataset.logo;
    let cargando = false;
    let historial = []; // [{rol: "usuario"|"asistente", contenido}]

    const sugerencias = [
        "Paciente con dolor de pecho",
        "¿Qué especialidades hay?",
        "¿Qué dominios hay?",
        "Manchas rojas en la piel",
        "¿Cómo registro una cita?",
    ];

    const horaActual = () =>
        new Date().toLocaleTimeString("es-VE", {
            hour: "2-digit",
            minute: "2-digit",
            hour12: false,
        });

    const normalizarPregunta = (texto) =>
        (texto || "")
            .toString()
            .toLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .replace(/[^a-z0-9]+/g, " ")
            .trim();

    const numero = (valor, decimales = 2) =>
        Number.isFinite(Number(valor)) ? Number(valor).toFixed(decimales) : "—";

    const scrollAbajo = () => {
        $mensajes.scrollTop = $mensajes.scrollHeight;
    };

    const csrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

    // ── Persistencia (para sobrevivir a la recarga al cambiar de módulo) ────
    function guardarHistorial() {
        try {
            // Se acota para no crecer sin límite en localStorage.
            localStorage.setItem(CLAVE_HISTORIAL, JSON.stringify(historial.slice(-100)));
        } catch (e) {
            /* sin espacio o almacenamiento no disponible: no es crítico */
        }
    }

    function cargarHistorial() {
        try {
            const datos = JSON.parse(localStorage.getItem(CLAVE_HISTORIAL) || "[]");
            return Array.isArray(datos) ? datos : [];
        } catch (e) {
            return [];
        }
    }

    function limpiarChat() {
        historial = [];
        try {
            localStorage.removeItem(CLAVE_HISTORIAL);
            localStorage.removeItem(CLAVE_SESION);
        } catch (e) {
            /* ignore */
        }
    }

    // ── Pintado ─────────────────────────────────────────────────────────────
    function pintarVacio() {
        if (!historial.length) {
            $mensajes.innerHTML = `
                <div class="chat-vacio">
                    <img class="chat-vacio-logo" src="${LOGO}" alt="Asistente IA">
                    <p class="chat-vacio-titulo">¿En qué puedo ayudarte?</p>
                    <p class="chat-vacio-texto">
                        Descríbeme el motivo de consulta del paciente y te oriento
                        hacia la especialidad adecuada. No sustituyo al médico.
                    </p>
                    <div class="chat-sugerencias">
                        ${sugerencias
                            .map((t) => `<button type="button" class="chip chat-chip" data-sugerencia="${escaparHtml(t)}">${escaparHtml(t)}</button>`)
                            .join("")}
                    </div>
                </div>`;
        }
    }

    function burbujaUsuario(texto, hora) {
        return `
            <div class="chat-fila usuario">
                <div class="chat-avatar-icono">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M3 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1H3Zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/>
                    </svg>
                </div>
                <div class="chat-burbuja-columna">
                    <div class="chat-burbuja">${textoPlano(texto)}</div>
                    <span class="chat-hora">${hora || horaActual()}</span>
                </div>
            </div>`;
    }

    function listaSeccion(titulo, items) {
        if (!Array.isArray(items) || !items.length) return "";
        return `
            <div class="chat-seccion">
                <p class="chat-seccion-titulo">${escaparHtml(titulo)}</p>
                <ul>${items.map((i) => `<li>${escaparHtml(i)}</li>`).join("")}</ul>
            </div>`;
    }

    function burbujaAsistente(resp, hora) {
        resp = resp || {};
        let contenido = mdRender(resp.mensaje || "");

        const pregunta = resp.pregunta_activa || resp.pregunta_aclaratoria;
        const preguntaNorm = normalizarPregunta(pregunta);
        if (
            pregunta &&
            preguntaNorm &&
            !normalizarPregunta(resp.mensaje).includes(preguntaNorm)
        ) {
            contenido += mdRender(pregunta);
        }

        if (resp.tipo_respuesta === "catalogo" && Array.isArray(resp.especialidades_disponibles) && resp.especialidades_disponibles.length) {
            contenido +=
                "<ul>" +
                resp.especialidades_disponibles
                    .map((e) => `<li>${escaparHtml(e)}</li>`)
                    .join("") +
                "</ul>";
        }

        if (resp.tipo_respuesta === "dominios" && Array.isArray(resp.dominios_disponibles) && resp.dominios_disponibles.length) {
            contenido +=
                "<ul>" +
                resp.dominios_disponibles
                    .map((d) => `<li>${escaparHtml(d)}</li>`)
                    .join("") +
                "</ul>";
        }

        if (resp.tipo_respuesta === "orientacion") {
            contenido += listaSeccion("Posibles asociaciones", resp.posibles_asociaciones);
            contenido += listaSeccion("Habría que descartar", resp.a_descartar);
            contenido += listaSeccion("Pruebas que suelen indicarse", resp.pruebas_sugeridas);
            if (resp.recomendacion) {
                contenido += `<p class="chat-recomendacion">${escaparHtml(resp.recomendacion)}</p>`;
            }
            if (resp.explicacion) {
                const exp = resp.explicacion;
                const componentes = Array.isArray(exp.componentes) ? exp.componentes : [];
                const candidatos = Array.isArray(exp.candidatos) ? exp.candidatos : [];
                contenido += `
                    <details class="chat-explicacion">
                        <summary>¿Cómo se calculó esta orientación?</summary>
                        <p><strong>Confianza:</strong> ${numero(exp.confianza)} (${escaparHtml(exp.banda || "—")})</p>
                        <p><strong>Regla:</strong> ${escaparHtml(exp.regla || "—")} · <strong>Dominio:</strong> ${escaparHtml(exp.dominio || "—")}</p>
                        <p><strong>Evidencia:</strong> #${escaparHtml(String(exp.evidencia_id || "—"))} · hash ${escaparHtml((exp.respuesta_hash || "").slice(0, 12) || "—")}</p>
                        ${exp.motivo_revision ? `<p><strong>Revisión:</strong> ${escaparHtml(exp.motivo_revision)}</p>` : ""}
                        <p><strong>Componentes</strong></p>
                        <ul>${componentes.map((c) => `<li>${escaparHtml(c.nombre || "")}: ${numero(c.valor)} (peso ${numero(c.peso)})</li>`).join("")}</ul>
                        ${candidatos.length ? `<p><strong>Candidatos</strong></p><ul>${candidatos.map((c) => `<li>${escaparHtml(c.dominio || "")}: ${numero(c.score)}</li>`).join("")}</ul>` : ""}
                    </details>`;
            }
        }

        if (resp.tipo_respuesta === "registro_paciente" && resp.paciente_borrador) {
            const claves = [
                ["nacionalidad", "Nacionalidad"],
                ["cedula", "Cédula"],
                ["nombre", "Nombre"],
                ["apellido", "Apellido"],
                ["telefono", "Teléfono"],
                ["direccion", "Dirección"],
                ["fn", "Fecha de nacimiento"],
                ["genero", "Género"],
            ];
            contenido += `<p class="chat-recomendacion">Borrador de paciente (revisa antes de registrar):</p><ul>`;
            for (const [clave, etiqueta] of claves) {
                if (resp.paciente_borrador[clave]) {
                    contenido += `<li>${escaparHtml(etiqueta)}: ${escaparHtml(String(resp.paciente_borrador[clave]))}</li>`;
                }
            }
            contenido += `</ul>`;
        }

        if (typeof resp.progreso === "number" && resp.progreso > 0 && resp.progreso < 100) {
            contenido += `
                <div class="chat-progreso">
                    <div class="chat-progreso-barra" style="width:${resp.progreso}%"></div>
                </div>
                <span class="chat-progreso-texto">Cuestionario: ${resp.progreso}%</span>`;
        }

        if (resp.observacion) {
            contenido += `<p class="chat-observacion"><em>${escaparHtml(resp.observacion)}</em></p>`;
        }

        const avisoIa = resp.aviso_ia || AVISO_IA_DEFAULT;
        if (avisoIa) {
            contenido += `<p class="chat-aviso-ia">${escaparHtml(avisoIa)}</p>`;
        }

        const claseEmergencia =
            resp.tipo_respuesta === "emergencia" ? " chat-burbuja-emergencia" : "";

        return `
            <div class="chat-fila asistente">
                <img class="chat-avatar" src="${LOGO}" alt="Asistente">
                <div class="chat-burbuja-columna">
                    <div class="chat-burbuja${claseEmergencia}">${contenido}</div>
                    <span class="chat-hora">${hora || horaActual()}</span>
                </div>
            </div>`;
    }

    function pintar() {
        pintarVacio();
        if (!historial.length) return;
        $mensajes.innerHTML = historial
            .map((m) =>
                m.rol === "usuario"
                    ? burbujaUsuario(m.contenido, m.hora)
                    : burbujaAsistente(m.resp, m.hora),
            )
            .join("");
        scrollAbajo();
    }

    // ── Reanudar conversación tras recargar la página ───────────────────────
    function pintarReanudar() {
        $mensajes.innerHTML = `
            <div class="chat-reanudar">
                <img class="chat-vacio-logo" src="${LOGO}" alt="Asistente IA">
                <p class="chat-vacio-titulo">Tienes una conversación anterior</p>
                <p class="chat-vacio-texto">Puedes continuarla o empezar de cero.</p>
                <div class="chat-reanudar-acciones">
                    <button type="button" class="btn btn-modals" data-chat-accion="continuar">Continuar chat</button>
                    <button type="button" class="btn btn-modals-cancelar" data-chat-accion="nuevo">Nuevo chat</button>
                </div>
            </div>`;
    }

    function continuarChat() {
        historial = cargarHistorial();
        const ultimoAsistente = [...historial].reverse().find((m) => m.rol === "asistente");
        pintar();
        const respGuardada = ultimoAsistente?.resp ?? {};
        if (respGuardada.tipo_respuesta === "registro_paciente" && respGuardada.paciente_borrador) {
            pintarAccionRegistro(respGuardada.paciente_borrador);
        } else {
            pintarAccion(respGuardada.accion_sugerida ?? null);
        }
        $input.focus();
    }

    function nuevoChat() {
        limpiarChat();
        pintarAccion(null);
        pintar();
        $input.focus();
    }

    async function borrarMemoriaRemota() {
        if (!confirm("¿Borrar la memoria guardada de este usuario? Se perderán los resúmenes de pacientes.")) {
            return;
        }

        try {
            await fetch(`${BASE}/Chat/borrarMemoria`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrfToken(),
                },
                body: JSON.stringify({ session_id: localStorage.getItem(CLAVE_SESION) }),
            });
        } catch (e) {
            console.error("No se pudo borrar la memoria remota:", e);
        }

        limpiarChat();
        pintarAccion(null);
        pintar();
    }

    /** Decide qué mostrar al abrir el modal (chat actual, reanudar o vacío). */
    function prepararApertura() {
        if (historial.length) {
            pintar();
            return;
        }
        const guardado = cargarHistorial();
        if (guardado.length) {
            if (!$mensajes.querySelector(".chat-reanudar")) pintarReanudar();
        } else {
            pintar();
        }
    }

    // ── Botón de acción sugerida ────────────────────────────────────────────
    function pintarAccion(accion) {
        if (accion && accion.visible && accion.etiqueta && accion.ruta) {
            $accion.innerHTML = `<a class="btn btn-modals" href="${escaparHtml(accion.ruta)}">${escaparHtml(accion.etiqueta)}</a>`;
            $accion.classList.add("visible");
        } else {
            $accion.innerHTML = "";
            $accion.classList.remove("visible");
        }
    }

    function pintarAccionRegistro(borrador) {
        if (!borrador) {
            pintarAccion(null);
            return;
        }
        $accion.innerHTML = `<button type="button" class="btn btn-modals" id="btnRegistrarPaciente">Registrar paciente</button>`;
        $accion.classList.add("visible");
        document.getElementById("btnRegistrarPaciente")?.addEventListener("click", function () {
            registrarPaciente(borrador, this);
        });
    }

    async function registrarPaciente(borrador, boton) {
        boton.disabled = true;
        try {
            const respuesta = await fetch("/Pacientes/guardarDesdeChatbot", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrfToken(),
                },
                body: JSON.stringify(borrador),
            });
            const datos = await respuesta.json().catch(() => null);

            if (!datos || datos.ok !== true) {
                if (datos && datos.existe) {
                    alertError("Paciente existente", "El paciente ya está registrado. Puedes continuar el análisis con esa cédula.");
                } else {
                    alertError("No se pudo registrar", datos?.error || `HTTP ${respuesta.status}`);
                }
                boton.disabled = false;
                return;
            }

            const nombre = datos.paciente
                ? `${datos.paciente.nombre} ${datos.paciente.apellido}`.trim()
                : "";
            alertSuccess(
                nombre
                    ? `Paciente registrado: ${nombre}`
                    : "El paciente se registró correctamente."
            );
            pintarAccion(null);
        } catch (error) {
            console.error("Registro de paciente:", error);
            alertError("Error", error.message || "No se pudo registrar el paciente.");
            boton.disabled = false;
        }
    }

    // ── Envío ───────────────────────────────────────────────────────────────
    function estadoCargando(activo) {
        cargando = activo;
        $escribiendo.classList.toggle("d-none", !activo);
        $btnEnviar.disabled = activo;
        $btnEnviarTexto.textContent = activo ? "Enviando…" : "Enviar";
        if (activo) scrollAbajo();
    }

    async function enviar(texto) {
        const limpio = texto.trim();
        if (!limpio || cargando) return;

        historial.push({ rol: "usuario", contenido: limpio, hora: horaActual() });
        guardarHistorial();
        $input.value = "";
        ajustarAltura();
        pintarAccion(null);
        pintar();
        estadoCargando(true);

        try {
            const respuesta = await fetch(ENDPOINT, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrfToken(),
                },
                body: JSON.stringify({
                    consulta: limpio,
                    session_id: localStorage.getItem(CLAVE_SESION),
                }),
            });

            const datos = await respuesta.json().catch(() => null);

            if (!respuesta.ok || !datos || datos.ok === false) {
                throw new Error(datos?.error || `HTTP ${respuesta.status}`);
            }

            if (datos.session_id) {
                localStorage.setItem(CLAVE_SESION, datos.session_id);
            }

            historial.push({ rol: "asistente", resp: datos, hora: horaActual() });
            guardarHistorial();
            pintar();
            if (datos.tipo_respuesta === "registro_paciente" && datos.paciente_borrador) {
                pintarAccionRegistro(datos.paciente_borrador);
            } else {
                pintarAccion(datos.accion_sugerida);
            }
        } catch (error) {
            console.error("Asistente IA:", error);
            historial.push({
                rol: "asistente",
                hora: horaActual(),
                resp: {
                    tipo_respuesta: "derivar",
                    mensaje:
                        "No se pudo obtener una respuesta del asistente. Verifique que el servicio esté activo e inténtelo de nuevo.",
                },
            });
            guardarHistorial();
            pintar();
        } finally {
            estadoCargando(false);
            $input.focus();
        }
    }

    // ── Textarea que crece solo ─────────────────────────────────────────────
    function ajustarAltura() {
        $input.style.height = "auto";
        $input.style.height = `${$input.scrollHeight}px`;
    }

    // ── Eventos ─────────────────────────────────────────────────────────────
    $btnFlotante.addEventListener("click", () => modal.show());

    $modalEl.addEventListener("show.bs.modal", prepararApertura);
    $modalEl.addEventListener("shown.bs.modal", () => $input.focus());

    if ($borrarMemoria) {
        $borrarMemoria.addEventListener("click", borrarMemoriaRemota);
    }

    $form.addEventListener("submit", (e) => {
        e.preventDefault();
        enviar($input.value);
    });

    $input.addEventListener("keydown", (e) => {
        if (e.key === "Enter" && !e.shiftKey) {
            e.preventDefault();
            enviar($input.value);
        }
    });

    $input.addEventListener("input", ajustarAltura);

    $mensajes.addEventListener("click", (e) => {
        const chip = e.target.closest("[data-sugerencia]");
        if (chip) {
            enviar(chip.dataset.sugerencia);
            return;
        }

        const accion = e.target.closest("[data-chat-accion]");
        if (!accion) return;
        if (accion.dataset.chatAccion === "continuar") continuarChat();
        if (accion.dataset.chatAccion === "nuevo") nuevoChat();
    });

    prepararApertura();
}
