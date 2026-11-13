    
"use strict";

// ========================================
// 1. ELEMENTOS DEL HTML
// ========================================

const formulario = document.getElementById("formulario");
const fechaNacimiento = document.getElementById("fechaNacimiento");
const datosTutor = document.getElementById("datosTutor");
const mensajeEdad = document.getElementById("mensajeEdad");
const nombreTutor = document.getElementById("nombreTutor");
const parentesco = document.getElementById("parentesco");
const seccionVista = document.getElementById("seccionVista");

const btnImprimir = document.getElementById("btnImprimir");
const btnEditar = document.getElementById("btnEditar");

// ========================================
// 2. FECHA ACTUAL
// ========================================

function obtenerFechaLocal() {
    const hoy = new Date();

    return [
        hoy.getFullYear(),
        String(hoy.getMonth() + 1).padStart(2, "0"),
        String(hoy.getDate()).padStart(2, "0")
    ].join("-");
}

// No permitir fechas de nacimiento futuras.
fechaNacimiento.max = obtenerFechaLocal();

// ========================================
// 3. CALCULAR EDAD
// ========================================

function calcularEdad(fechaTexto) {

    if (!fechaTexto) {
        return null;
    }

    const partes = fechaTexto.split("-").map(Number);

    if (partes.length !== 3) {
        return null;
    }

    const [anio, mes, dia] = partes;

    const nacimiento = new Date(anio, mes - 1, dia);
    const hoy = new Date();

    // Verificar que la fecha realmente exista.
    if (
        nacimiento.getFullYear() !== anio ||
        nacimiento.getMonth() !== mes - 1 ||
        nacimiento.getDate() !== dia ||
        nacimiento > hoy
    ) {
        return null;
    }

    let edad = hoy.getFullYear() - anio;

    const cumplio =
        hoy.getMonth() + 1 > mes ||
        (
            hoy.getMonth() + 1 === mes &&
            hoy.getDate() >= dia
        );

    if (!cumplio) {
        edad--;
    }

    return edad;
}

// ========================================
// 4. DETERMINAR RESPONSABLE DE FIRMA
// ========================================

function actualizarResponsable() {

    const edad = calcularEdad(fechaNacimiento.value);

    if (edad === null) {

        datosTutor.classList.add("oculto");

        nombreTutor.required = false;
        parentesco.required = false;

        mensajeEdad.textContent =
            "Ingresa una fecha de nacimiento válida.";

        return;
    }

    if (edad < 18) {

        // Alumno menor de edad.
        datosTutor.classList.remove("oculto");

        nombreTutor.required = true;
        parentesco.required = true;

        mensajeEdad.textContent =
            "Edad calculada: " +
            edad +
            " años. Se requieren los datos y la firma " +
            "del padre, madre o tutor.";

    } else {

        // Alumno mayor de edad.
        datosTutor.classList.add("oculto");

        nombreTutor.required = false;
        parentesco.required = false;

        mensajeEdad.textContent =
            "Edad calculada: " +
            edad +
            " años. El alumno podrá firmar " +
            "el formato por sí mismo.";
    }
}

// ========================================
// 5. FUNCIONES AUXILIARES
// ========================================

function valor(id) {
    return document.getElementById(id).value.trim();
}

function colocarTexto(id, texto) {
    document.getElementById(id).textContent = texto;
}

// ========================================
// 6. GENERAR VISTA PREVIA
// ========================================

function generarFormato(event) {

    event.preventDefault();

    const edad = calcularEdad(fechaNacimiento.value);

    if (edad === null) {
        alert("Ingresa una fecha de nacimiento válida.");
        return;
    }

    if (!formulario.reportValidity()) {
        return;
    }

    // Obtener información del formulario.
    const nombre = valor("nombre");
    const matricula = valor("matricula") || "No asignado";
    const tramite = valor("tramite");
    const carrera = valor("carrera");
    const periodo = valor("periodo");

    // Colocar información en el documento.
    colocarTexto("docNombre", nombre);
    colocarTexto("docMatricula", matricula);
    colocarTexto("docTramite", tramite);
    colocarTexto("docCarrera", carrera);
    colocarTexto("docPeriodo", periodo);
    colocarTexto("docEdad", edad + " años");

    // Fecha de elaboración.
    const fechaFormateada = new Intl.DateTimeFormat(
        "es-MX",
        {
            day: "2-digit",
            month: "long",
            year: "numeric"
        }
    ).format(new Date());

    colocarTexto(
        "fechaDocumento",
        "Fecha de elaboración: " + fechaFormateada
    );

    // Preparar las firmas.
    const firmaAlumno = document.getElementById("firmaAlumno");
    const firmaTutor = document.getElementById("firmaTutor");

    firmaAlumno.classList.add("oculto");
    firmaTutor.classList.add("oculto");

    // ====================================
    // DOCUMENTO PARA MAYOR DE EDAD
    // ====================================

    if (edad >= 18) {

        colocarTexto(
            "declaracion",
            "Por medio del presente documento, yo, " +
            nombre +
            ", solicito realizar el trámite de " +
            tramite +
            " correspondiente al periodo " +
            periodo +
            ". Declaro que los datos proporcionados " +
            "son correctos y que presentaré la " +
            "documentación requerida conforme a " +
            "las disposiciones institucionales aplicables."
        );

        colocarTexto(
            "nombreFirmaAlumno",
            nombre
        );

        firmaAlumno.classList.remove("oculto");

    } else {

        // ====================================
        // DOCUMENTO PARA MENOR DE EDAD
        // ====================================

        const tutor = valor("nombreTutor");
        const relacion = valor("parentesco");

        colocarTexto(
            "declaracion",
            "Por medio del presente documento, yo, " +
            tutor +
            ", en calidad de " +
            relacion.toLowerCase() +
            " del estudiante " +
            nombre +
            ", manifiesto mi conocimiento de la " +
            "solicitud del trámite de " +
            tramite +
            " correspondiente al periodo " +
            periodo +
            ". Confirmo que la información " +
            "proporcionada será presentada para " +
            "su revisión por Servicios Escolares."
        );

        colocarTexto(
            "nombreFirmaTutor",
            tutor
        );

        colocarTexto(
            "textoParentesco",
            "Firma de " + relacion.toLowerCase()
        );

        firmaTutor.classList.remove("oculto");
    }

    // Mostrar documento generado.
    seccionVista.classList.remove("oculto");

    seccionVista.scrollIntoView({
        behavior: "smooth",
        block: "start"
    });
}

// ========================================
// 7. LIMPIAR FORMULARIO
// ========================================

function limpiarFormulario() {

    // Esperar a que el navegador restablezca los campos.
    setTimeout(function () {

        actualizarResponsable();

        seccionVista.classList.add("oculto");

    }, 0);
}

// ========================================
// 8. EDITAR INFORMACIÓN
// ========================================

function editarFormulario() {

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });

    document.getElementById("nombre").focus({
        preventScroll: true
    });
}

// ========================================
// 9. IMPRIMIR O GUARDAR COMO PDF
// ========================================

function imprimirFormato() {

    if (seccionVista.classList.contains("oculto")) {
        return;
    }

    window.print();
}

// ========================================
// 10. EVENTOS
// ========================================

fechaNacimiento.addEventListener(
    "change",
    actualizarResponsable
);

formulario.addEventListener(
    "submit",
    generarFormato
);

formulario.addEventListener(
    "reset",
    limpiarFormulario
);

btnImprimir.addEventListener(
    "click",
    imprimirFormato
);

btnEditar.addEventListener(
    "click",
    editarFormulario
);

// ========================================
// 11. INICIALIZACIÓN
// ========================================

actualizarResponsable();
