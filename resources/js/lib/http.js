/**
 * Cliente fetch común: agrega CSRF, pide JSON y normaliza errores de Laravel.
 *
 *   try {
 *       const datos = await http('/validacion/tramites/abc/rechazar', { method: 'POST', body: { motivo } });
 *   } catch (e) {
 *       if (e instanceof HttpError && e.status === 422) mostrarErrores(e.errors);
 *   }
 */
export class HttpError extends Error {
    constructor(status, message, errors = {}) {
        super(message);
        this.name = 'HttpError';
        this.status = status;
        this.errors = errors;
    }
}

const MENSAJES = {
    401: 'Tu sesión terminó. Vuelve a iniciar sesión.',
    403: 'No tienes permiso para realizar esta acción.',
    404: 'No se encontró el recurso solicitado.',
    419: 'La página expiró. Recárgala e inténtalo de nuevo.',
    429: 'Demasiadas solicitudes. Espera un momento.',
    500: 'Ocurrió un error en el servidor. Inténtalo más tarde.',
};

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export async function http(url, { method = 'GET', body = undefined, headers = {} } = {}) {
    const opciones = {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
            ...headers,
        },
    };

    if (body instanceof FormData) {
        opciones.body = body;
    } else if (body !== undefined) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(body);
    }

    let respuesta;
    try {
        respuesta = await fetch(url, opciones);
    } catch {
        throw new HttpError(0, 'No hay conexión con el servidor.');
    }

    const esJson = respuesta.headers.get('content-type')?.includes('application/json');
    const datos = esJson ? await respuesta.json() : null;

    if (!respuesta.ok) {
        const mensaje = datos?.message || MENSAJES[respuesta.status] || `Error ${respuesta.status}`;
        throw new HttpError(respuesta.status, mensaje, datos?.errors ?? {});
    }

    return datos;
}
