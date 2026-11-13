
"use strict";

// ========================================
// 1. ELEMENTOS DEL FORMULARIO
// ========================================

const formulario = document.getElementById("formulario");

const nombreInput = document.getElementById("nombre");
const curpInput = document.getElementById("curp");
const procesoInput = document.getElementById("proceso");
const matriculaInput = document.getElementById("matricula");
const documentoInput = document.getElementById("documento");

const mensaje = document.getElementById("mensaje");
const resultado = document.getElementById("resultado");

const codigoQR = document.getElementById("codigoQR");
const vistaDocumento = document.getElementById("vistaDocumento");

const botonDescargar = document.getElementById("descargarQR");
const botonVer = document.getElementById("verDocumento");

// URL temporal del documento cargado
let urlDocumento = null;


// ========================================
// 2. VALIDACIÓN DE CURP
// ========================================

const patronCURP =
    /^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HM](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/;

function validarCURP(curp) {

    if (typeof curp !== "string") {
        return false;
    }

    const curpLimpia = curp.trim().toUpperCase();

    return patronCURP.test(curpLimpia);
}

// Convertir automáticamente la CURP a mayúsculas
curpInput.addEventListener("input", function () {

    this.value = this.value
        .toUpperCase()
        .replace(/\s/g, "");

});


// ========================================
// 3. VALIDACIÓN DE MATRÍCULA
// ========================================

procesoInput.addEventListener("change", function () {

    matriculaInput.required =
        this.value === "reinscripcion";

});


// ========================================
// 4. VALIDACIÓN DE DOCUMENTOS
// ========================================

function validarArchivo(archivo) {

    if (!archivo) {
        return "Debes seleccionar la constancia CURP.";
    }

    if (archivo.size === 0) {
        return "El archivo está vacío.";
    }

    const limite = 5 * 1024 * 1024;

    if (archivo.size > limite) {
        return "El archivo supera el límite de 5 MB.";
    }

    const extensionesPermitidas = [
        "pdf",
        "jpg",
        "jpeg",
        "png"
    ];

    const extension = archivo.name
        .split(".")
        .pop()
        .toLowerCase();

    if (!extensionesPermitidas.includes(extension)) {
        return "El formato del archivo no está permitido.";
    }

    const tiposPermitidos = [
        "application/pdf",
        "image/jpeg",
        "image/png"
    ];

    if (!tiposPermitidos.includes(archivo.type)) {
        return "El tipo de archivo no está permitido.";
    }

    return null;
}


// ========================================
// 5. MENSAJES DEL SISTEMA
// ========================================

function mostrarMensaje(texto, tipo) {

    mensaje.textContent = texto;

    mensaje.className = "message " + tipo;

    mensaje.style.display = "block";

}


// ========================================
// 6. GENERACIÓN DEL CÓDIGO QR
// ========================================

function generarQR(contenido) {

    codigoQR.innerHTML = "";

    if (typeof QRCode === "undefined") {

        mostrarMensaje(
            "No se pudo cargar la librería QR. " +
            "Comprueba tu conexión a Internet.",
            "error"
        );

        return false;
    }

    new QRCode(codigoQR, {

        text: contenido,

        width: 220,
        height: 220,

        colorDark: "#073763",
        colorLight: "#ffffff",

        correctLevel: QRCode.CorrectLevel.H

    });

    return true;
}


// ========================================
// 7. REGISTRO DEL DOCUMENTO
// ========================================

function registrarDocumento(archivo) {

    // Eliminar la URL temporal anterior
    if (urlDocumento) {
        URL.revokeObjectURL(urlDocumento);
    }

    // Crear una URL temporal del nuevo archivo
    urlDocumento = URL.createObjectURL(archivo);

    return urlDocumento;
}


// ========================================
// 8. REGISTRO DEL ALUMNO
// ========================================

formulario.addEventListener("submit", function (event) {

    event.preventDefault();

    resultado.style.display = "none";

    const nombre = nombreInput.value.trim();

    const curp = curpInput.value
        .trim()
        .toUpperCase();

    const proceso = procesoInput.value;

    const archivo = documentoInput.files[0];

    // ------------------------------------
    // Validar nombre
    // ------------------------------------

    if (!nombre) {

        mostrarMensaje(
            "Debes ingresar el nombre del alumno.",
            "error"
        );

        return;
    }

    // ------------------------------------
    // Validar CURP
    // ------------------------------------

    if (!validarCURP(curp)) {

        mostrarMensaje(
            "La CURP no cumple con la estructura requerida.",
            "error"
        );

        return;
    }

    // ------------------------------------
    // Validar proceso
    // ------------------------------------

    if (!proceso) {

        mostrarMensaje(
            "Selecciona el tipo de proceso.",
            "error"
        );

        return;
    }

    // ------------------------------------
    // Validar matrícula
    // ------------------------------------

    if (
        proceso === "reinscripcion" &&
        !matriculaInput.value.trim()
    ) {

        mostrarMensaje(
            "Debes ingresar tu matrícula para reinscripción.",
            "error"
        );

        return;
    }

    // ------------------------------------
    // Validar archivo
    // ------------------------------------

    const errorArchivo = validarArchivo(archivo);

    if (errorArchivo) {

        mostrarMensaje(
            errorArchivo,
            "error"
        );

        return;
    }

    // ------------------------------------
    // Registrar documento temporal
    // ------------------------------------

    const url = registrarDocumento(archivo);

    // ------------------------------------
    // Mostrar información del alumno
    // ------------------------------------

    document.getElementById("resNombre").textContent =
        nombre;

    document.getElementById("resCURP").textContent =
        curp;

    document.getElementById("resProceso").textContent =
        proceso === "ingreso"
            ? "Nuevo ingreso"
            : "Reinscripción";

    document.getElementById("resArchivo").textContent =
        archivo.name;

    // ------------------------------------
    // Generar código QR
    // ------------------------------------

    const generado = generarQR(url);

    if (!generado) {
        return;
    }

    // ------------------------------------
    // Preparar vista del documento
    // ------------------------------------

    vistaDocumento.src = url;

    vistaDocumento.style.display = "none";

    botonVer.textContent = "Ver documento";

    // ------------------------------------
    // Mostrar resultado
    // ------------------------------------

    resultado.style.display = "block";

    mostrarMensaje(
        "Validación inicial correcta. " +
        "Se generó el código QR del documento. " +
        "La autenticidad de la CURP sigue pendiente " +
        "de revisión oficial.",
        "success"
    );

    resultado.scrollIntoView({

        behavior: "smooth",
        block: "start"

    });

});


// ========================================
// 9. VER Y OCULTAR DOCUMENTO
// ========================================

botonVer.addEventListener("click", function () {

    if (!urlDocumento) {
        return;
    }

    const visible =
        vistaDocumento.style.display === "block";

    if (visible) {

        vistaDocumento.style.display = "none";

        botonVer.textContent = "Ver documento";

    } else {

        vistaDocumento.style.display = "block";

        botonVer.textContent = "Ocultar documento";

    }

});


// ========================================
// 10. DESCARGAR CÓDIGO QR
// ========================================

botonDescargar.addEventListener("click", function () {

    const imagen = codigoQR.querySelector("img");

    const canvas = codigoQR.querySelector("canvas");

    let fuente = null;

    if (canvas) {

        fuente = canvas.toDataURL("image/png");

    } else if (imagen) {

        fuente = imagen.src;

    }

    if (!fuente) {

        mostrarMensaje(
            "Todavía no se ha generado el código QR.",
            "error"
        );

        return;
    }

    const enlace = document.createElement("a");

    enlace.href = fuente;

    enlace.download = "QR_CURP_UPM.png";

    document.body.appendChild(enlace);

    enlace.click();

    enlace.remove();

});


// ========================================
// 11. LIMPIEZA DE RECURSOS
// ========================================

window.addEventListener("pagehide", function () {

    if (urlDocumento) {

        URL.revokeObjectURL(urlDocumento);

        urlDocumento = null;

    }

});
