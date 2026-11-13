
"use strict";

// ========================================
// 1. TIPOS DE DOCUMENTOS
// ========================================

const tipos = [
    "CURP",
    "Acta de nacimiento",
    "Certificado de estudios",
    "Comprobante de domicilio"
];

// ========================================
// 2. REGISTROS INICIALES
// ========================================

const registros = tipos.map(tipo => ({
    tipo: tipo,
    estado: "Pendiente",
    observacion: "Sin documento",
    archivo: null,
    version: 0
}));

const movimientos = [];

// ========================================
// 3. ELEMENTOS DEL HTML
// ========================================

const rol = document.getElementById("rol");
const tabla = document.getElementById("tabla");

const formulario = document.getElementById("formCarga");
const tipoInput = document.getElementById("tipo");
const archivoInput = document.getElementById("archivo");
const mensajeCarga = document.getElementById("mensajeCarga");

const panelAspirante = document.getElementById("panelAspirante");
const panelPersonal = document.getElementById("panelPersonal");
const panelAdmin = document.getElementById("panelAdmin");

const descripcion = document.getElementById("descripcion");

// ========================================
// 4. REGISTRAR MOVIMIENTOS
// ========================================

function registrarMovimiento(texto) {

    movimientos.unshift({
        texto: texto,
        fecha: new Date().toLocaleString("es-MX")
    });

    mostrarHistorial();
}

// ========================================
// 5. MOSTRAR HISTORIAL
// ========================================

function mostrarHistorial() {

    const contenedor = document.getElementById("historial");

    contenedor.replaceChildren();

    if (movimientos.length === 0) {
        contenedor.textContent =
            "No hay movimientos registrados.";
        return;
    }

    movimientos.forEach(movimiento => {

        const elemento = document.createElement("div");
        elemento.className = "history-item";

        const texto = document.createElement("div");
        texto.textContent = movimiento.texto;

        const fecha = document.createElement("small");
        fecha.textContent = movimiento.fecha;

        elemento.append(texto, fecha);
        contenedor.appendChild(elemento);

    });
}

// ========================================
// 6. CREAR BOTONES DINÁMICOS
// ========================================

function crearBoton(texto, accion, indice, clase = "") {

    const boton = document.createElement("button");

    boton.type = "button";
    boton.textContent = texto;

    if (clase) {
        boton.className = clase;
    }

    boton.addEventListener("click", function () {
        accion(indice);
    });

    return boton;
}

// ========================================
// 7. VALIDAR ARCHIVOS
// ========================================

function validarArchivo(archivo) {

    if (!archivo) {
        return "Debes seleccionar un archivo.";
    }

    if (archivo.size === 0) {
        return "El archivo está vacío.";
    }

    const limite = 5 * 1024 * 1024;

    if (archivo.size > limite) {
        return "El archivo supera el tamaño máximo de 5 MB.";
    }

    const extensiones = [
        "pdf",
        "jpg",
        "jpeg",
        "png"
    ];

    const extension = archivo.name
        .split(".")
        .pop()
        .toLowerCase();

    if (!extensiones.includes(extension)) {
        return "Formato no permitido. Usa PDF, JPG o PNG.";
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
// 8. ACTUALIZAR ESTADÍSTICAS
// ========================================

function actualizarEstadisticas() {

    document.getElementById("total").textContent =
        registros.length;

    document.getElementById("revision").textContent =
        registros.filter(
            registro => registro.estado === "En revisión"
        ).length;

    document.getElementById("aprobados").textContent =
        registros.filter(
            registro => registro.estado === "Aprobado"
        ).length;

    document.getElementById("rechazados").textContent =
        registros.filter(
            registro => registro.estado === "Rechazado"
        ).length;
}

// ========================================
// 9. ACTUALIZAR PANELES SEGÚN EL ROL
// ========================================

function actualizarPaneles() {

    const actual = rol.value;

    panelAspirante.classList.toggle(
        "hidden",
        actual !== "aspirante"
    );

    panelPersonal.classList.toggle(
        "hidden",
        actual !== "escolares"
    );

    panelAdmin.classList.toggle(
        "hidden",
        actual !== "admin"
    );

    if (actual === "aspirante") {

        descripcion.textContent =
            "Carga y consulta el estado de tus documentos.";

    } else if (actual === "escolares") {

        descripcion.textContent =
            "Revisa y valida los documentos del aspirante.";

    } else {

        descripcion.textContent =
            "Consulta administrativa del expediente.";
    }
}

// ========================================
// 10. MOSTRAR TABLA DE DOCUMENTOS
// ========================================

function mostrarTabla() {

    const actual = rol.value;

    tabla.replaceChildren();

    const clases = {
        "Pendiente": "pendiente",
        "En revisión": "revision",
        "Aprobado": "aprobado",
        "Rechazado": "rechazado"
    };

    registros.forEach((registro, indice) => {

        const fila = document.createElement("tr");

        // Nombre del documento
        const nombre = document.createElement("td");
        nombre.textContent = registro.tipo;

        // Nombre del archivo
        const archivo = document.createElement("td");
        archivo.textContent =
            registro.archivo || "Sin cargar";

        // Estado
        const estado = document.createElement("td");

        const etiqueta = document.createElement("span");

        etiqueta.className =
            "badge " + clases[registro.estado];

        etiqueta.textContent = registro.estado;

        estado.appendChild(etiqueta);

        // Observaciones
        const observacion = document.createElement("td");
        observacion.textContent = registro.observacion;

        // Acciones
        const acciones = document.createElement("td");
        acciones.className = "actions";

        if (
            actual === "escolares" &&
            registro.estado === "En revisión"
        ) {

            acciones.appendChild(
                crearBoton("Aprobar", aprobar, indice)
            );

            acciones.appendChild(
                crearBoton(
                    "Rechazar",
                    rechazar,
                    indice,
                    "danger"
                )
            );

        } else if (
            actual === "aspirante" &&
            registro.estado === "Rechazado"
        ) {

            acciones.textContent =
                "Puedes reemplazarlo desde el formulario.";

        } else if (
            actual === "aspirante" &&
            registro.estado === "Pendiente"
        ) {

            acciones.textContent = "Pendiente de carga";

        } else {

            acciones.textContent = "Solo consulta";
        }

        fila.append(
            nombre,
            archivo,
            estado,
            observacion,
            acciones
        );

        tabla.appendChild(fila);

    });
}

// ========================================
// 11. APROBAR DOCUMENTO
// ========================================

function aprobar(indice) {

    if (rol.value !== "escolares") {
        return;
    }

    const registro = registros[indice];

    if (!registro || registro.estado !== "En revisión") {
        return;
    }

    registro.estado = "Aprobado";
    registro.observacion = "Documento aprobado";

    registrarMovimiento(
        "Servicios Escolares aprobó: " + registro.tipo
    );

    actualizar();
}

// ========================================
// 12. RECHAZAR DOCUMENTO
// ========================================

function rechazar(indice) {

    if (rol.value !== "escolares") {
        return;
    }

    const registro = registros[indice];

    if (!registro || registro.estado !== "En revisión") {
        return;
    }

    const motivo = prompt(
        "Escribe el motivo del rechazo:"
    );

    if (motivo === null || !motivo.trim()) {
        return;
    }

    registro.estado = "Rechazado";
    registro.observacion = motivo.trim();

    registrarMovimiento(
        "Servicios Escolares rechazó: " +
        registro.tipo +
        ". Motivo: " +
        motivo.trim()
    );

    actualizar();
}

// ========================================
// 13. CARGAR DOCUMENTO
// ========================================

function cargarDocumento(event) {

    event.preventDefault();

    if (rol.value !== "aspirante") {
        return;
    }

    const tipo = tipoInput.value;
    const archivo = archivoInput.files[0];

    if (!tipo || !archivo) {
        mensajeCarga.textContent =
            "Selecciona el documento y el archivo.";
        return;
    }

    const registro = registros.find(
        elemento => elemento.tipo === tipo
    );

    if (!registro) {
        mensajeCarga.textContent =
            "Tipo de documento no válido.";
        return;
    }

    // Impedir reemplazar archivos en revisión o aprobados
    if (
        registro.estado === "Aprobado" ||
        registro.estado === "En revisión"
    ) {

        mensajeCarga.textContent =
            "No puedes reemplazar un documento aprobado " +
            "o que está en revisión.";

        return;
    }

    // Validar archivo
    const errorArchivo = validarArchivo(archivo);

    if (errorArchivo) {

        mensajeCarga.textContent = errorArchivo;
        return;
    }

    // Actualizar registro simulado
    registro.archivo = archivo.name;
    registro.estado = "En revisión";
    registro.observacion = "Pendiente de revisión";
    registro.version++;

    registrarMovimiento(
        "Aspirante registró " +
        registro.tipo +
        " (versión " +
        registro.version +
        ")"
    );

    mensajeCarga.textContent =
        "Carga simulada correctamente. " +
        "El documento está en revisión.";

    formulario.reset();

    actualizar();
}

// ========================================
// 14. ACTUALIZACIÓN GENERAL
// ========================================

function actualizar() {

    actualizarPaneles();

    actualizarEstadisticas();

    mostrarTabla();
}

// ========================================
// 15. EVENTOS
// ========================================

// Registrar documento
formulario.addEventListener(
    "submit",
    cargarDocumento
);

// Cambiar vista de demostración
rol.addEventListener(
    "change",
    actualizar
);

// ========================================
// 16. INICIALIZACIÓN
// ========================================

mostrarHistorial();

actualizar();
