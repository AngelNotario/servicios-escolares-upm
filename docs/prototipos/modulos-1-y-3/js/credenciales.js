
"use strict";

// ========================================
// 1. DATOS FICTICIOS DE ESTUDIANTES
// ========================================

const estudiantes = [
    {
        matricula: "UPM2026001",
        nombre: "Ana López",
        carrera: "Ingeniería en Software",
        cuatrimestre: 3,
        periodo: "Septiembre–Diciembre 2026",
        inicio: "2026-09-01",
        fin: "2026-12-31",
        desactivada: false
    },
    {
        matricula: "UPM2026002",
        nombre: "Carlos Méndez",
        carrera: "Ingeniería Industrial",
        cuatrimestre: 5,
        periodo: "Mayo–Agosto 2026",
        inicio: "2026-05-01",
        fin: "2026-08-31",
        desactivada: false
    },
    {
        matricula: "UPM2026003",
        nombre: "María Hernández",
        carrera: "Ingeniería en Software",
        cuatrimestre: 2,
        periodo: "Septiembre–Diciembre 2026",
        inicio: "2026-09-01",
        fin: "2026-12-31",
        desactivada: false
    },
    {
        matricula: "UPM2026004",
        nombre: "Luis Pérez",
        carrera: "Ingeniería Industrial",
        cuatrimestre: 4,
        periodo: "Mayo–Agosto 2026",
        inicio: "2026-05-01",
        fin: "2026-08-31",
        desactivada: true
    }
];

// ========================================
// 2. VARIABLES GENERALES
// ========================================

const movimientos = [];
let comparacion = null;

const rol = document.getElementById("rol");
const tabla = document.getElementById("tabla");

const buscar = document.getElementById("buscar");
const filtroEstado = document.getElementById("filtroEstado");

const mensajeCarga = document.getElementById("mensajeCarga");

// ========================================
// 3. FUNCIONES DE FECHAS
// ========================================

function hoyLocal() {
    const fecha = new Date();

    return [
        fecha.getFullYear(),
        String(fecha.getMonth() + 1).padStart(2, "0"),
        String(fecha.getDate()).padStart(2, "0")
    ].join("-");
}

function fechaValida(valor) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(valor)) {
        return false;
    }

    const fecha = new Date(valor + "T12:00:00");

    if (Number.isNaN(fecha.getTime())) {
        return false;
    }

    const reconstruida = [
        fecha.getFullYear(),
        String(fecha.getMonth() + 1).padStart(2, "0"),
        String(fecha.getDate()).padStart(2, "0")
    ].join("-");

    return reconstruida === valor;
}

// ========================================
// 4. ESTADO DE LAS CREDENCIALES
// ========================================

function estado(estudiante) {
    if (estudiante.desactivada) {
        return "Desactivada";
    }

    const hoy = hoyLocal();

    if (
        hoy < estudiante.inicio ||
        hoy > estudiante.fin
    ) {
        return "Vencida";
    }

    return "Activa";
}

// ========================================
// 5. HISTORIAL DE MOVIMIENTOS
// ========================================

function registrarMovimiento(texto) {
    movimientos.unshift({
        texto: texto,
        fecha: new Date().toLocaleString("es-MX")
    });

    mostrarHistorial();
}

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

        const descripcion = document.createElement("div");
        descripcion.textContent = movimiento.texto;

        const fecha = document.createElement("small");
        fecha.textContent = movimiento.fecha;

        elemento.append(descripcion, fecha);
        contenedor.appendChild(elemento);
    });
}

// ========================================
// 6. VALIDACIÓN DEL ARCHIVO CSV
// ========================================

function normalizarMatricula(valor) {
    return valor
        .trim()
        .replace(/^\uFEFF/, "")
        .toUpperCase();
}

function analizarCSV(texto) {
    const lineas = texto
        .replace(/^\uFEFF/, "")
        .split(/\r?\n/)
        .map(linea => linea.trim())
        .filter(Boolean);

    if (lineas.length < 2) {
        throw new Error(
            "El CSV está vacío o no contiene matrículas."
        );
    }

    const encabezado = lineas[0]
        .replace(/^"|"$/g, "")
        .trim()
        .toLowerCase();

    if (encabezado !== "matricula") {
        throw new Error(
            "El CSV debe tener una sola columna llamada matricula."
        );
    }

    const matriculas = new Set();

    for (const linea of lineas.slice(1)) {
        const valor = normalizarMatricula(
            linea.replace(/^"|"$/g, "")
        );

        if (!/^[A-Z0-9-]{3,30}$/.test(valor)) {
            throw new Error(
                "Matrícula no válida: " + valor
            );
        }

        if (matriculas.has(valor)) {
            throw new Error(
                "Matrícula duplicada: " + valor
            );
        }

        matriculas.add(valor);
    }

    return matriculas;
}

// ========================================
// 7. DATOS DEL PERIODO ACADÉMICO
// ========================================

function obtenerDatosPeriodo() {
    const periodo = document
        .getElementById("periodo")
        .value.trim();

    const inicio = document
        .getElementById("inicio")
        .value;

    const fin = document
        .getElementById("fin")
        .value;

    if (!periodo) {
        throw new Error(
            "Escribe el nombre del periodo académico."
        );
    }

    if (
        !fechaValida(inicio) ||
        !fechaValida(fin) ||
        fin < inicio
    ) {
        throw new Error(
            "Selecciona fechas de vigencia válidas."
        );
    }

    return {
        periodo,
        inicio,
        fin
    };
}

// ========================================
// 8. COMPARACIÓN DE MATRÍCULAS
// ========================================

function generarComparacion(matriculas, datos) {
    const registradas = new Set(
        estudiantes.map(estudiante => estudiante.matricula)
    );

    const inscritas = estudiantes.filter(
        estudiante => matriculas.has(estudiante.matricula)
    );

    const ausentes = estudiantes.filter(
        estudiante => !matriculas.has(estudiante.matricula)
    );

    const nuevas = [...matriculas].filter(
        matricula => !registradas.has(matricula)
    );

    comparacion = {
        matriculas,
        inscritas,
        ausentes,
        nuevas,
        ...datos
    };

    registrarMovimiento(
        "Lista comparada para " +
        datos.periodo +
        ": " +
        matriculas.size +
        " matrículas."
    );

    mostrarComparacion();
}

// ========================================
// 9. MOSTRAR RESULTADOS DE COMPARACIÓN
// ========================================

function mostrarComparacion() {
    if (!comparacion) {
        return;
    }

    document
        .getElementById("panelResultados")
        .classList.remove("hidden");

    document.getElementById("totalLista").textContent =
        comparacion.matriculas.size;

    document.getElementById("coincidencias").textContent =
        comparacion.inscritas.length;

    document.getElementById("ausentes").textContent =
        comparacion.ausentes.length;

    const cuerpo = document.getElementById("tablaAusentes");
    cuerpo.replaceChildren();

    if (comparacion.ausentes.length === 0) {
        const fila = document.createElement("tr");
        const celda = document.createElement("td");

        celda.colSpan = 5;
        celda.textContent =
            "Todas las credenciales registradas aparecen en la lista.";

        fila.appendChild(celda);
        cuerpo.appendChild(fila);
    }

    comparacion.ausentes.forEach(estudiante => {
        const fila = document.createElement("tr");

        const celdaSeleccion = document.createElement("td");
        celdaSeleccion.className = "check-cell";

        const checkbox = document.createElement("input");
        checkbox.type = "checkbox";
        checkbox.className = "seleccionAusente";
        checkbox.value = estudiante.matricula;

        checkbox.disabled =
            rol.value !== "escolares" ||
            estudiante.desactivada;

        celdaSeleccion.appendChild(checkbox);
        fila.appendChild(celdaSeleccion);

        const datos = [
            estudiante.matricula,
            estudiante.nombre,
            estado(estudiante),
            estudiante.desactivada
                ? "Ya desactivada"
                : "Pendiente de validación por Servicios Escolares"
        ];

        datos.forEach(valor => {
            const celda = document.createElement("td");
            celda.textContent = valor;
            fila.appendChild(celda);
        });

        cuerpo.appendChild(fila);
    });

    document.getElementById("nuevas").textContent =
        comparacion.nuevas.length > 0
            ? comparacion.nuevas.join(", ")
            : "No se encontraron matrículas nuevas.";

    const puedeGestionar = rol.value === "escolares";

    document.getElementById("btnDesactivar").disabled =
        !puedeGestionar;

    document.getElementById("btnRenovar").disabled =
        !puedeGestionar;

    renderizar();
}

// ========================================
// 10. COMPARAR ARCHIVO CSV
// ========================================

async function compararArchivo() {
    if (rol.value !== "escolares") {
        return;
    }

    try {
        const datos = obtenerDatosPeriodo();

        const archivo = document
            .getElementById("csv")
            .files[0];

        if (!archivo) {
            throw new Error(
                "Selecciona un archivo CSV."
            );
        }

        if (!archivo.name.toLowerCase().endsWith(".csv")) {
            throw new Error(
                "Solo se permiten archivos .csv."
            );
        }

        if (archivo.size === 0) {
            throw new Error(
                "El archivo CSV está vacío."
            );
        }

        if (archivo.size > 1024 * 1024) {
            throw new Error(
                "El CSV no debe superar 1 MB."
            );
        }

        const contenido = await archivo.text();

        if (rol.value !== "escolares") {
            return;
        }

        const matriculas = analizarCSV(contenido);

        generarComparacion(matriculas, datos);

        mensajeCarga.textContent =
            "Comparación realizada. Revisa las diferencias " +
            "antes de ejecutar cualquier cambio.";

    } catch (error) {
        mensajeCarga.textContent = error.message;
    }
}

// ========================================
// 11. UTILIZAR LISTA DE EJEMPLO
// ========================================

function usarEjemplo() {
    if (rol.value !== "escolares") {
        return;
    }

    try {
        const datos = obtenerDatosPeriodo();

        const matriculas = new Set([
            "UPM2026001",
            "UPM2026003",
            "UPM2026005"
        ]);

        generarComparacion(matriculas, datos);

        mensajeCarga.textContent =
            "Lista de ejemplo cargada. Los datos son ficticios.";

    } catch (error) {
        mensajeCarga.textContent = error.message;
    }
}

// ========================================
// 12. DESACTIVAR CREDENCIALES
// ========================================

function desactivarSeleccionadas() {
    if (
        rol.value !== "escolares" ||
        !comparacion
    ) {
        return;
    }

    const seleccionadas = [
        ...document.querySelectorAll(
            ".seleccionAusente:checked"
        )
    ].map(checkbox => checkbox.value);

    if (seleccionadas.length === 0) {
        alert("Selecciona al menos una credencial.");
        return;
    }

    const confirmacion = confirm(
        "¿Servicios Escolares verificó que estas " +
        seleccionadas.length +
        " matrículas no están inscritas?\n\n" +
        "Se simulará la desactivación."
    );

    if (!confirmacion) {
        return;
    }

    let cambios = 0;

    seleccionadas.forEach(matricula => {
        if (comparacion.matriculas.has(matricula)) {
            return;
        }

        const estudiante = estudiantes.find(
            elemento => elemento.matricula === matricula
        );

        if (
            !estudiante ||
            estudiante.desactivada
        ) {
            return;
        }

        estudiante.desactivada = true;
        cambios++;

        registrarMovimiento(
            "Credencial desactivada por ausencia en lista " +
            "comparada: " +
            matricula +
            " | Periodo: " +
            comparacion.periodo
        );
    });

    mensajeCarga.textContent =
        cambios +
        " credencial(es) desactivada(s) en la simulación.";

    mostrarComparacion();
}

// ========================================
// 13. RENOVAR CREDENCIALES
// ========================================

function renovarInscritas() {
    if (
        rol.value !== "escolares" ||
        !comparacion
    ) {
        return;
    }

    const candidatas = comparacion.inscritas.filter(
        estudiante =>
            estudiante.periodo !== comparacion.periodo ||
            estudiante.inicio !== comparacion.inicio ||
            estudiante.fin !== comparacion.fin ||
            estudiante.desactivada
    );

    if (candidatas.length === 0) {
        alert(
            "No hay credenciales pendientes de renovación."
        );
        return;
    }

    const confirmacion = confirm(
        "¿Confirmas que la lista corresponde a alumnos " +
        "oficialmente inscritos en " +
        comparacion.periodo +
        "?\n\nSe renovarán " +
        candidatas.length +
        " credenciales de demostración."
    );

    if (!confirmacion) {
        return;
    }

    let cambios = 0;

    candidatas.forEach(estudiante => {
        const cambioPeriodo =
            estudiante.periodo !== comparacion.periodo;

        if (cambioPeriodo) {
            // Simulación: en producción debe verificarse
            // el avance mediante historial académico.
            estudiante.cuatrimestre += 1;
        }

        estudiante.periodo = comparacion.periodo;
        estudiante.inicio = comparacion.inicio;
        estudiante.fin = comparacion.fin;
        estudiante.desactivada = false;

        cambios++;

        registrarMovimiento(
            "Credencial renovada: " +
            estudiante.matricula +
            " | Periodo: " +
            comparacion.periodo
        );
    });

    mensajeCarga.textContent =
        cambios +
        " credencial(es) renovada(s) en la simulación.";

    mostrarComparacion();
}

// ========================================
// 14. MOSTRAR TABLA Y ESTADÍSTICAS
// ========================================

function renderizar() {
    const puedeGestionar = rol.value === "escolares";

    document
        .getElementById("panelCarga")
        .classList.toggle("hidden", !puedeGestionar);

    document.getElementById("total").textContent =
        estudiantes.length;

    document.getElementById("activas").textContent =
        estudiantes.filter(
            estudiante => estado(estudiante) === "Activa"
        ).length;

    document.getElementById("vencidas").textContent =
        estudiantes.filter(
            estudiante => estado(estudiante) === "Vencida"
        ).length;

    document.getElementById("desactivadas").textContent =
        estudiantes.filter(
            estudiante => estado(estudiante) === "Desactivada"
        ).length;

    const busqueda = buscar.value
        .trim()
        .toLowerCase();

    const filtro = filtroEstado.value;

    tabla.replaceChildren();

    let encontrados = 0;

    estudiantes.forEach(estudiante => {
        const estadoActual = estado(estudiante);

        const coincide =
            estudiante.nombre.toLowerCase().includes(busqueda) ||
            estudiante.matricula.toLowerCase().includes(busqueda);

        if (
            !coincide ||
            (
                filtro !== "todos" &&
                filtro !== estadoActual
            )
        ) {
            return;
        }

        encontrados++;

        const fila = document.createElement("tr");

        const datos = [
            estudiante.matricula,
            estudiante.nombre,
            estudiante.carrera,
            estudiante.cuatrimestre,
            estudiante.periodo,
            estudiante.fin
        ];

        datos.forEach(valor => {
            const celda = document.createElement("td");
            celda.textContent = valor;
            fila.appendChild(celda);
        });

        const celdaEstado = document.createElement("td");
        const indicador = document.createElement("span");

        indicador.className =
            "badge " + estadoActual.toLowerCase();

        indicador.textContent = estadoActual;

        celdaEstado.appendChild(indicador);
        fila.appendChild(celdaEstado);

        tabla.appendChild(fila);
    });

    if (encontrados === 0) {
        const fila = document.createElement("tr");
        const celda = document.createElement("td");

        celda.colSpan = 7;
        celda.className = "empty";
        celda.textContent =
            "No se encontraron credenciales.";

        fila.appendChild(celda);
        tabla.appendChild(fila);
    }
}

// ========================================
// 15. EVENTOS DE LOS BOTONES
// ========================================

document.getElementById("btnComparar")
    .addEventListener("click", compararArchivo);

document.getElementById("btnEjemplo")
    .addEventListener("click", usarEjemplo);

document.getElementById("btnDesactivar")
    .addEventListener("click", desactivarSeleccionadas);

document.getElementById("btnRenovar")
    .addEventListener("click", renovarInscritas);

buscar.addEventListener("input", renderizar);

filtroEstado.addEventListener("change", renderizar);

// ========================================
// 16. CAMBIO DE ROL
// ========================================

rol.addEventListener("change", () => {
    renderizar();

    if (comparacion) {
        mostrarComparacion();
    }
});

// ========================================
// 17. INICIALIZACIÓN
// ========================================

mostrarHistorial();
renderizar();
