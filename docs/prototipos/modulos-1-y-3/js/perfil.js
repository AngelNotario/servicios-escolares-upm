
"use strict";

// ========================================
// 1. CONFIGURACIÓN GENERAL
// ========================================

const $ = id => document.getElementById(id);

const STORAGE_KEY = "upm_perfil_demo_v1";

let perfilActual = null;

// Validación de estructura básica de CURP.
// No equivale a una consulta oficial ante RENAPO.
const patronCURP =
    /^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HM](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/;

// ========================================
// 2. MENSAJES
// ========================================

function mensaje(elemento, texto, tipo) {

    elemento.textContent = texto;
    elemento.className = "message " + tipo;
    elemento.style.display = "block";
}

// ========================================
// 3. GENERAR IDENTIFICADOR
// ========================================

function identificador() {

    return crypto.randomUUID();
}

// ========================================
// 4. GUARDAR PERFIL
// ========================================

function guardar() {

    // Almacenamiento local solo para demostración.
    localStorage.setItem(
        STORAGE_KEY,
        JSON.stringify(perfilActual)
    );
}

// ========================================
// 5. LEER FOTOGRAFÍA
// ========================================

function leerFoto(archivo) {

    return new Promise((resolve, reject) => {

        const lector = new FileReader();

        lector.onload = () => {
            resolve(lector.result);
        };

        lector.onerror = () => {
            reject(
                new Error("No se pudo leer la fotografía.")
            );
        };

        lector.readAsDataURL(archivo);
    });
}

// ========================================
// 6. GENERAR CÓDIGO QR
// ========================================

function crearQR(elemento, texto, tamano = 190) {

    elemento.replaceChildren();

    if (typeof QRCode === "undefined") {

        throw new Error(
            "No se cargó la librería QR. Revisa tu conexión."
        );
    }

    new QRCode(elemento, {
        text: texto,
        width: tamano,
        height: tamano,
        colorDark: "#073763",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.M
    });
}

// ========================================
// 7. GENERAR ENLACE DE DEMOSTRACIÓN
// ========================================

function enlaceDemo(id) {

    const url = new URL(window.location.href);

    url.search = "";
    url.hash = "";

    url.searchParams.set("perfil", id);

    return url.href;
}

// ========================================
// 8. MOSTRAR PERFIL INSTITUCIONAL
// ========================================

function mostrarPerfil() {

    if (!perfilActual) {
        return;
    }

    $("pNombre").textContent =
        perfilActual.nombre;

    $("pFolio").textContent =
        perfilActual.folio;

    $("pMatricula").textContent =
        perfilActual.matricula || "Sin asignar";

    $("pCarrera").textContent =
        perfilActual.carrera;

    $("pModalidad").textContent =
        perfilActual.modalidad;

    $("pPeriodo").textContent =
        perfilActual.periodo;

    $("pCuatrimestre").textContent =
        perfilActual.cuatrimestre || "No aplica";

    $("fotoPerfil").src =
        perfilActual.foto;

    const activo =
        perfilActual.estado === "estudiante";

    $("pEstado").textContent =
        activo ? "Estudiante activo" : "Aspirante";

    $("pEstado").className =
        activo ? "badge active" : "badge";

    // Ocultar aceptación si ya es estudiante.
    $("datosAceptacion").classList.toggle(
        "hidden",
        activo
    );

    $("aceptar").classList.toggle(
        "hidden",
        activo
    );

    $("verCredencial").disabled = !activo;

    // Generar QR del perfil.
    crearQR(
        $("codigoQR"),
        enlaceDemo(perfilActual.id)
    );

    $("perfil").classList.remove("hidden");

    if (activo) {

        mostrarCredencial();

    } else {

        $("credencial").classList.add("hidden");
    }
}

// ========================================
// 9. MOSTRAR CREDENCIAL ESTUDIANTIL
// ========================================

function mostrarCredencial() {

    if (
        !perfilActual ||
        perfilActual.estado !== "estudiante"
    ) {
        return;
    }

    $("fotoCredencial").src =
        perfilActual.foto;

    $("cNombre").textContent =
        perfilActual.nombre;

    $("cMatricula").textContent =
        perfilActual.matricula;

    $("cCarrera").textContent =
        perfilActual.carrera;

    $("cCuatrimestre").textContent =
        perfilActual.cuatrimestre;

    $("cModalidad").textContent =
        perfilActual.modalidad;

    $("cPeriodo").textContent =
        perfilActual.periodo;

    // QR de la credencial.
    crearQR(
        $("qrCredencial"),
        enlaceDemo(perfilActual.id),
        140
    );

    $("credencial").classList.remove("hidden");
}

// ========================================
// 10. NORMALIZAR CURP
// ========================================

$("curp").addEventListener("input", event => {

    event.target.value = event.target.value
        .toUpperCase()
        .replace(/\s/g, "");
});

// ========================================
// 11. REGISTRAR ASPIRANTE
// ========================================

$("formulario").addEventListener(
    "submit",
    async function(event) {

        event.preventDefault();

        const curp = $("curp").value
            .trim()
            .toUpperCase();

        const foto = $("foto").files[0];

        // Validar CURP.
        if (!patronCURP.test(curp)) {

            mensaje(
                $("mensaje"),
                "La CURP no cumple con la estructura básica.",
                "error"
            );

            return;
        }

        // Validar fotografía.
        if (
            !foto ||
            !["image/jpeg", "image/png"].includes(foto.type) ||
            foto.size > 2 * 1024 * 1024 ||
            foto.size === 0
        ) {

            mensaje(
                $("mensaje"),
                "Selecciona una fotografía JPG o PNG de máximo 2 MB.",
                "error"
            );

            return;
        }

        try {

            // Convertir fotografía a datos locales.
            const fotoTemporal = await leerFoto(foto);

            // Generar identificador.
            const id = identificador();

            // Crear expediente.
            perfilActual = {
                id: id,
                folio: "ASP-" + id.slice(0, 8).toUpperCase(),
                nombre: $("nombre").value.trim(),
                curp: curp,
                carrera: $("carrera").value.trim(),
                modalidad: $("modalidad").value,
                periodo: $("periodo").value.trim(),
                foto: fotoTemporal,
                matricula: null,
                cuatrimestre: null,
                estado: "aspirante"
            };

            // Guardar datos localmente.
            guardar();

            // Mostrar perfil.
            mostrarPerfil();

            mensaje(
                $("mensaje"),
                "Perfil de demostración creado correctamente. " +
                "Se generó el QR institucional.",
                "success"
            );

            $("perfil").scrollIntoView({
                behavior: "smooth"
            });

        } catch (error) {

            mensaje(
                $("mensaje"),
                error.message,
                "error"
            );
        }
    }
);

// ========================================
// 12. ACEPTAR ASPIRANTE
// ========================================

$("aceptar").addEventListener("click", function() {

    if (!perfilActual) {
        return;
    }

    if (perfilActual.estado === "estudiante") {
        return;
    }

    const matricula = $("nuevaMatricula").value.trim();

    if (!matricula) {

        mensaje(
            $("mensajeAceptacion"),
            "Primero ingresa la matrícula asignada.",
            "error"
        );

        return;
    }

    // Actualizar información.
    perfilActual.matricula = matricula;

    perfilActual.cuatrimestre =
        $("cuatrimestre").value;

    perfilActual.estado = "estudiante";

    // Conservar identificador y QR.
    guardar();

    mostrarPerfil();

    mensaje(
        $("mensajeAceptacion"),
        "Simulación completada: el aspirante ahora figura " +
        "como estudiante activo y conserva su mismo QR.",
        "success"
    );

    $("credencial").scrollIntoView({
        behavior: "smooth"
    });
});

// ========================================
// 13. VER CREDENCIAL
// ========================================

$("verCredencial").addEventListener("click", function() {

    mostrarCredencial();

    $("credencial").scrollIntoView({
        behavior: "smooth"
    });
});

// ========================================
// 14. DESCARGAR QR
// ========================================

$("descargarQR").addEventListener("click", function() {

    const canvas = $("codigoQR").querySelector("canvas");
    const img = $("codigoQR").querySelector("img");

    const fuente = canvas
        ? canvas.toDataURL("image/png")
        : img
            ? img.src
            : null;

    if (!fuente) {
        return;
    }

    const enlace = document.createElement("a");

    enlace.href = fuente;
    enlace.download = "QR_Perfil_UPM.png";

    document.body.appendChild(enlace);

    enlace.click();

    enlace.remove();
});

// ========================================
// 15. RECUPERAR PERFIL GUARDADO
// ========================================

function recuperarPerfil() {

    try {

        const almacenado = localStorage.getItem(
            STORAGE_KEY
        );

        if (!almacenado) {
            return;
        }

        const datos = JSON.parse(almacenado);

        const solicitado = new URLSearchParams(
            window.location.search
        ).get("perfil");

        if (
            !solicitado ||
            solicitado === datos.id
        ) {

            perfilActual = datos;

            mostrarPerfil();

        } else {

            mensaje(
                $("mensaje"),
                "No existe un perfil local con ese identificador.",
                "warning"
            );
        }

    } catch (error) {

        console.warn(
            "No se pudo recuperar el perfil:",
            error
        );
    }
}

// ========================================
// 16. INICIALIZACIÓN
// ========================================

recuperarPerfil();
