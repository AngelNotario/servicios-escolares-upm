
"use strict";

// ========================================
// 1. CONFIGURACIÓN Y ELEMENTOS
// ========================================

const $ = id => document.getElementById(id);

const formulario = $("formSolicitud");
const resultado = $("resultado");
const mensaje = $("mensaje");

const CAMPOS = [
    "nombre",
    "apellidoPaterno",
    "apellidoMaterno",
    "curp",
    "fechaNacimiento",
    "sexo",
    "correo",
    "telefono",
    "estado",
    "municipio",
    "domicilio",
    "codigoPostal",
    "escuelaProcedencia",
    "promedio",
    "carrera",
    "modalidad",
    "periodo",
    "privacidad"
];

const PATRON_CURP =
    /^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HM](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/;

const PATRON_NOMBRE = /^[\p{L}\s.'-]+$/u;
const PATRON_CORREO = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// ========================================
// 2. FECHA ACTUAL
// ========================================

function fechaLocal() {
    const fecha = new Date();

    return [
        fecha.getFullYear(),
        String(fecha.getMonth() + 1).padStart(2, "0"),
        String(fecha.getDate()).padStart(2, "0")
    ].join("-");
}

$("fechaNacimiento").max = fechaLocal();

// ========================================
// 3. FUNCIONES AUXILIARES
// ========================================

function valor(id) {
    return $(id).value.trim();
}

function mostrarError(id, texto) {
    const campo = $(id);

    const nombreError =
        "error" + id.charAt(0).toUpperCase() + id.slice(1);

    const contenedor = $(nombreError);

    if (contenedor) {
        contenedor.textContent = texto;
    }

    campo.classList.toggle("invalido", Boolean(texto));

    campo.setAttribute(
        "aria-invalid",
        texto ? "true" : "false"
    );
}

function limpiarErrores() {
    CAMPOS.forEach(id => mostrarError(id, ""));
}

function mostrarMensaje(texto, tipo = "mensaje-error") {
    mensaje.textContent = texto;
    mensaje.className = "mensaje " + tipo;
}

// ========================================
// 4. VALIDAR FECHA DE NACIMIENTO
// ========================================

function fechaNacimientoValida(texto) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(texto)) {
        return false;
    }

    const [anio, mes, dia] = texto.split("-").map(Number);

    const fecha = new Date(anio, mes - 1, dia);

    return (
        fecha.getFullYear() === anio &&
        fecha.getMonth() === mes - 1 &&
        fecha.getDate() === dia &&
        texto <= fechaLocal()
    );
}

// ========================================
// 5. VALIDAR UN CAMPO
// ========================================

function validarCampo(id) {
    const texto = valor(id);
    let error = "";

    switch (id) {

        case "nombre":
        case "apellidoPaterno":
            if (!texto) {
                error = "Este campo es obligatorio.";
            } else if (
                texto.length < 2 ||
                !PATRON_NOMBRE.test(texto)
            ) {
                error = "Escribe un nombre o apellido válido.";
            }
            break;

        case "apellidoMaterno":
            if (texto && !PATRON_NOMBRE.test(texto)) {
                error = "El apellido contiene caracteres no válidos.";
            }
            break;

        case "curp":
            if (!texto) {
                error = "La CURP es obligatoria.";
            } else if (!PATRON_CURP.test(texto.toUpperCase())) {
                error = "La CURP debe tener una estructura válida de 18 caracteres.";
            }
            break;

        case "fechaNacimiento":
            if (!fechaNacimientoValida(texto)) {
                error = "Selecciona una fecha de nacimiento válida.";
            }
            break;

        case "sexo":
        case "estado":
        case "carrera":
        case "modalidad":
            if (!texto) {
                error = "Selecciona una opción.";
            }
            break;

        case "correo":
            if (!PATRON_CORREO.test(texto)) {
                error = "Introduce un correo electrónico válido.";
            }
            break;

        case "telefono":
            if (!/^\d{10}$/.test(texto)) {
                error = "El teléfono debe tener exactamente 10 dígitos.";
            }
            break;

        case "municipio":
        case "escuelaProcedencia":
            if (texto.length < 2) {
                error = "Introduce al menos 2 caracteres.";
            }
            break;

        case "domicilio":
            if (texto.length < 5) {
                error = "Introduce un domicilio más completo.";
            }
            break;

        case "codigoPostal":
            if (!/^\d{5}$/.test(texto)) {
                error = "El código postal debe tener 5 dígitos.";
            }
            break;

        case "promedio": {
            const promedio = Number(texto);

            if (
                texto === "" ||
                !Number.isFinite(promedio) ||
                promedio < 0 ||
                promedio > 10
            ) {
                error = "Introduce un promedio entre 0 y 10.";
            } else if (!/^\d{1,2}(\.\d{1,2})?$/.test(texto)) {
                error = "Utiliza hasta dos decimales. Ejemplo: 8.50.";
            }
            break;
        }

        case "periodo":
            if (texto.length < 4) {
                error = "Introduce el periodo de ingreso.";
            }
            break;

        case "privacidad":
            if (!$("privacidad").checked) {
                error = "Debes confirmar el aviso de privacidad.";
            }
            break;
    }

    mostrarError(id, error);

    return error === "";
}

// ========================================
// 6. VALIDACIÓN GENERAL
// ========================================

function validarFormulario() {
    let valido = true;
    let primerError = null;

    CAMPOS.forEach(id => {
        const correcto = validarCampo(id);

        if (!correcto) {
            valido = false;

            if (!primerError) {
                primerError = $(id);
            }
        }
    });

    if (!valido) {
        mostrarMensaje(
            "Hay campos con errores. Corrige la información señalada."
        );

        if (primerError) {
            primerError.focus();
        }
    }

    return valido;
}

// ========================================
// 7. GENERAR FOLIO
// ========================================

function generarFolio() {
    const anio = new Date().getFullYear();

    // Identificador aleatorio para pruebas.
    // En producción el servidor asignará el folio.
    const identificador = crypto.randomUUID()
        .replace(/-/g, "")
        .slice(0, 10)
        .toUpperCase();

    return `SOL-${anio}-${identificador}`;
}

// ========================================
// 8. OBTENER DATOS
// ========================================

function obtenerSolicitud() {
    return {
        folio: generarFolio(),
        nombre: valor("nombre"),
        apellidoPaterno: valor("apellidoPaterno"),
        apellidoMaterno: valor("apellidoMaterno"),
        curp: valor("curp").toUpperCase(),
        fechaNacimiento: valor("fechaNacimiento"),
        sexo: valor("sexo"),
        correo: valor("correo").toLowerCase(),
        telefono: valor("telefono"),
        estado: valor("estado"),
        municipio: valor("municipio"),
        domicilio: valor("domicilio"),
        codigoPostal: valor("codigoPostal"),
        escuelaProcedencia: valor("escuelaProcedencia"),
        promedio: valor("promedio"),
        carrera: valor("carrera"),
        modalidad: valor("modalidad"),
        periodo: valor("periodo"),
        estadoSolicitud: "Pendiente de revisión",
        fechaRegistro: new Date().toISOString()
    };
}

// ========================================
// 9. MOSTRAR COMPROBANTE
// ========================================

function mostrarComprobante(solicitud) {
    const nombreCompleto = [
        solicitud.nombre,
        solicitud.apellidoPaterno,
        solicitud.apellidoMaterno
    ].filter(Boolean).join(" ");

    $("folioGenerado").textContent = solicitud.folio;
    $("resNombre").textContent = nombreCompleto;
    $("resCurp").textContent = solicitud.curp;
    $("resCarrera").textContent = solicitud.carrera;
    $("resModalidad").textContent = solicitud.modalidad;
    $("resPeriodo").textContent = solicitud.periodo;

    resultado.classList.remove("oculto");

    resultado.scrollIntoView({
        behavior: "smooth",
        block: "start"
    });
}

// ========================================
// 10. ENVIAR SOLICITUD SIMULADA
// ========================================

formulario.addEventListener("submit", function(event) {
    event.preventDefault();

    limpiarErrores();

    if (!validarFormulario()) {
        return;
    }

    const solicitud = obtenerSolicitud();

    // Guardar solamente el folio y datos mínimos
    // de seguimiento durante esta sesión.
    // No almacenar CURP ni domicilio en sessionStorage.
    try {
        sessionStorage.setItem(
            "upm_solicitud_demo",
            JSON.stringify({
                folio: solicitud.folio,
                carrera: solicitud.carrera,
                modalidad: solicitud.modalidad,
                periodo: solicitud.periodo,
                estado: solicitud.estadoSolicitud
            })
        );
    } catch (error) {
        console.warn(
            "No fue posible guardar el resumen local.",
            error
        );
    }

    mostrarMensaje(
        "Solicitud de demostración generada correctamente.",
        "mensaje-exito"
    );

    mostrarComprobante(solicitud);
});

// ========================================
// 11. VALIDACIONES EN TIEMPO REAL
// ========================================

CAMPOS.forEach(id => {
    const campo = $(id);

    const evento =
        campo.type === "checkbox" ||
        campo.tagName === "SELECT" ||
        campo.type === "date"
            ? "change"
            : "input";

    campo.addEventListener(evento, function() {
        if (id === "curp") {
            campo.value = campo.value
                .toUpperCase()
                .replace(/\s/g, "");
        }

        if (id === "telefono" || id === "codigoPostal") {
            campo.value = campo.value.replace(/\D/g, "");
        }

        validarCampo(id);
    });
});

// ========================================
// 12. IMPRIMIR COMPROBANTE
// ========================================

$("btnImprimir").addEventListener("click", function() {
    if (!resultado.classList.contains("oculto")) {
        window.print();
    }
});

// ========================================
// 13. NUEVA SOLICITUD
// ========================================

function reiniciarSolicitud() {
    formulario.reset();
    limpiarErrores();

    resultado.classList.add("oculto");
    mensaje.className = "mensaje oculto";
    mensaje.textContent = "";

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });
}

$("btnNueva").addEventListener(
    "click",
    reiniciarSolicitud
);

formulario.addEventListener("reset", function() {
    limpiarErrores();
    resultado.classList.add("oculto");
    mensaje.className = "mensaje oculto";
    mensaje.textContent = "";
});
