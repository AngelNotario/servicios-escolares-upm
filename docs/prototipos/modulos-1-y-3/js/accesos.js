
"use strict";

// ========================================
// 1. CONFIGURACIÓN DE PERMISOS
// ========================================

const permisos = {

    escolares: {
        descripcion:
            "Consulta datos personales y académicos; " +
            "edita el estado de ingreso.",

        ver: [
            "personal",
            "academico",
            "escolares"
        ],

        editar: [
            "escolares"
        ]
    },

    finanzas: {
        descripcion:
            "Consulta únicamente el estado de pago " +
            "y puede actualizarlo.",

        ver: [
            "financiero"
        ],

        editar: [
            "financiero"
        ]
    },

    academica: {
        descripcion:
            "Consulta y actualiza los campos " +
            "académicos autorizados.",

        ver: [
            "academico"
        ],

        editar: [
            "academico"
        ]
    },

    admin: {
        descripcion:
            "Vista administrativa de consulta. " +
            "La edición de expedientes requiere " +
            "permisos adicionales.",

        ver: [
            "personal",
            "academico",
            "financiero",
            "escolares"
        ],

        editar: []
    },

    aspirante: {
        descripcion:
            "Consulta su propio expediente y modifica " +
            "únicamente datos personales habilitados.",

        ver: [
            "personal",
            "academico",
            "escolares"
        ],

        editar: [
            "personal"
        ]
    }

};


// ========================================
// 2. ELEMENTOS DEL HTML
// ========================================

const area = document.getElementById("area");

const campos = document.querySelectorAll("[data-grupo]");

const guardar = document.getElementById("guardar");

const resultado = document.getElementById("resultado");

const descripcion = document.getElementById("descripcion");

const permiso = document.getElementById("permiso");

const formulario = document.getElementById("formulario");


// ========================================
// 3. APLICAR PERMISOS
// ========================================

function aplicarPermisos() {

    const configuracion = permisos[area.value];

    if (!configuracion) {
        return;
    }

    // Mostrar descripción del área
    descripcion.textContent = configuracion.descripcion;

    // Mostrar nombre del área
    permiso.textContent =
        "Área: " +
        area.options[area.selectedIndex].text.trim();

    let puedeEditar = false;

    // Revisar los permisos de cada grupo
    campos.forEach(function(contenedor) {

        const grupo = contenedor.dataset.grupo;

        const visible =
            configuracion.ver.includes(grupo);

        const editable =
            configuracion.editar.includes(grupo);

        // Mostrar u ocultar el campo
        contenedor.classList.toggle(
            "hidden",
            !visible
        );

        // Habilitar o deshabilitar el control
        const control = contenedor.querySelector(
            "input, select"
        );

        if (control) {
            control.disabled = !editable;
        }

        if (editable) {
            puedeEditar = true;
        }

    });

    // Activar botón solo si hay permisos de edición
    guardar.disabled = !puedeEditar;

    // Ocultar mensajes anteriores
    resultado.classList.add("hidden");

}


// ========================================
// 4. SIMULACIÓN DE GUARDADO
// ========================================

formulario.addEventListener("submit", function(event) {

    event.preventDefault();

    const configuracion = permisos[area.value];

    // Evitar guardar sin permisos de edición
    if (
        !configuracion ||
        configuracion.editar.length === 0
    ) {
        return;
    }

    // Mostrar confirmación
    resultado.textContent =
        "Cambios simulados correctamente. " +
        "No se guardaron datos en una base de datos.";

    resultado.classList.remove("hidden");

});


// ========================================
// 5. CAMBIO DE ÁREA
// ========================================

area.addEventListener("change", function() {

    aplicarPermisos();

});


// ========================================
// 6. INICIALIZACIÓN
// ========================================

aplicarPermisos();
