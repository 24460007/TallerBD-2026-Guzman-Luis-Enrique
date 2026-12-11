// Espera a que todo el documento HTML esté cargado antes de buscar formularios o tablas
document.addEventListener("DOMContentLoaded", () => {

    // Función auxiliar centralizada para hacer peticiones GET o POST en formato JSON hacia la carpeta php/
    const api = async (endpoint, opciones = {}) => {
        // Realiza la llamada al archivo PHP indicado (ej. "equipos.php") combinando las opciones recibidas
        const res = await fetch(`php/${endpoint}`, {
            headers: { "Content-Type": "application/json" },
            ...opciones
        });

        // Convierte la respuesta del servidor de texto JSON a un objeto de JavaScript
        const data = await res.json();

        // Si el código HTTP falló (400, 500) o el PHP devolvió { ok: false }, lanza un error con el mensaje del servidor
        if (!res.ok || !data.ok) {
            throw new Error(data.mensaje || "Error en la operación con el servidor.");
        }

        // Si todo salió bien, devuelve los datos listos para usar
        return data;
    };



   // Genera una insignia (badge) de Bootstrap con color según el valor ENUM recibido de MariaDB
    const badgeEstado = (valor) => {
        // Mapa que relaciona cada posible estado o condición de la base de datos con una clase de color
        const colores = {
            disponible: "bg-success",          // Verde: equipo listo para prestar
            activo: "bg-success",              // Verde: solicitante, encargado o préstamo vigente
            devuelto: "bg-success",            // Verde: préstamo cerrado correctamente
            excelente: "bg-success",           // Verde: condición óptima del equipo
            buena: "bg-primary",               // Azul: condición funcional normal
            prestado: "bg-warning text-dark",  // Amarillo con texto oscuro: equipo actualmente fuera
            regular: "bg-warning text-dark",   // Amarillo con texto oscuro: desgaste visible
            mantenimiento: "bg-warning text-dark", // Amarillo con texto oscuro: equipo en revisión
            con_detalles: "bg-danger",         // Rojo: equipo devuelto o registrado con fallas/daños
            vencido: "bg-danger",              // Rojo: préstamo cuya fecha programada ya expiró
            baja: "bg-danger",                 // Rojo: equipo dado de baja definitiva
            inactivo: "bg-secondary"           // Gris: usuario o solicitante deshabilitado
        };

        // Reemplaza guiones bajos por espacios (ej. "con_detalles" -> "con detalles") solo para mostrarlo limpio
        const textoLegible = String(valor || "").replace("_", " ");

        // Devuelve el HTML de la insignia; si llega un valor desconocido, usa gris (bg-secondary) por defecto
        return `<span class="badge ${colores[valor] || "bg-secondary"}">${textoLegible}</span>`;
    };



    // Filtra las filas de una tabla HTML en tiempo real según lo que se escriba en un input
    const activarBuscador = (idInput, idTabla) => {
        // Obtiene el campo de búsqueda y la tabla correspondiente por su ID
        const input = document.getElementById(idInput);
        const tabla = document.getElementById(idTabla);

        // Si alguno no existe en la página actual, sale sin hacer nada para evitar errores
        if (!input || !tabla) return;

        // Escucha cada vez que el usuario suelta una tecla dentro del buscador
        input.addEventListener("keyup", () => {
            // Convierte el texto buscado a minúsculas para hacer una comparación insensible a mayúsculas
            const filtro = input.value.toLowerCase();

            // Recorre todas las filas del cuerpo (tbody) de la tabla
            tabla.querySelectorAll("tbody tr").forEach(fila => {
                // Ignora la fila de aviso (ej. "No hay registros") que solo tiene 1 celda con colspan
                if (fila.cells.length === 1) return;

                // Muestra la fila si el texto contiene lo buscado; de lo contrario, la oculta
                fila.style.display = fila.textContent.toLowerCase().includes(filtro) ? "" : "none";
            });
        });
    };



   // =========================================================
    // PÁGINA 1: INDEX (Panel General)
    // =========================================================
    // Selecciona los 4 números grandes (<h2>) dentro de las tarjetas de resumen y el cuerpo de la tabla de actividad
    const tarjetas = document.querySelectorAll(".card-resumen h2");
    const tablaIndex = document.querySelector("main table tbody");

    // Verifica que estemos en index.html comprobando que existan las 4 tarjetas y la tabla
    if (tarjetas.length === 4 && tablaIndex) {
        // Ejecuta una función asíncrona autoejecutable para poder usar 'await'
        (async () => {
            try {
                // Consulta las 3 APIs al mismo tiempo en paralelo para reducir el tiempo de carga
                const [resDash, resEquipos, resPrestamos] = await Promise.all([
                    api("dashboard.php"),
                    api("equipos.php"),
                    api("prestamos.php")
                ]);

                // Extrae los contadores generales y calcula cuántos equipos están prestados o dados de baja
                const d = resDash.data;
                const prestados = resEquipos.data.filter(e => e.disponibilidad === "prestado").length;
                const bajas = resEquipos.data.filter(e => e.disponibilidad === "baja").length;

                // Rellena cada una de las 4 tarjetas superiores con su métrica correspondiente
                tarjetas[0].textContent = d.total_equipos;                      // Tarjeta 1: Total de equipos
                tarjetas[1].textContent = d.disponibles;                        // Tarjeta 2: Equipos disponibles
                tarjetas[2].textContent = prestados;                            // Tarjeta 3: Equipos prestados
                tarjetas[3].textContent = Number(d.en_mantenimiento) + bajas;   // Tarjeta 4: En mantenimiento o baja

                // Toma únicamente los 5 préstamos más recientes para mostrarlos en el resumen
                const ultimos = resPrestamos.data.slice(0, 5);
                if (ultimos.length > 0) {
                    // Construye las filas HTML de la tabla uniendo los datos de cada préstamo
                    tablaIndex.innerHTML = ultimos.map(p => `
                        <tr>
                            <td>#${p.id_prestamo}</td>
                            <td>${p.numero_inventario} - ${p.marca} ${p.modelo}</td>
                            <td>${p.nombre_solicitante}</td>
                            <td>${p.nombre_encargado_entrega}</td>
                            <td>${p.fecha_prestamo}</td>
                            <td>${p.fecha_devolucion}</td>
                            <td>${badgeEstado(p.estado)}</td>
                        </tr>
                    `).join("");
                }
            } catch (err) {
                // Muestra el error en la consola del navegador si falla alguna petición al servidor
                console.error("Error cargando dashboard:", err);
            }
        })();
    }

    // =========================================================
    // PÁGINA 2: EQUIPOS Y CATEGORÍAS
    // =========================================================
    // Obtiene las referencias a los formularios, el selector de categorías y el cuerpo de la tabla de inventario
    const formCategoria = document.getElementById("formCategoria");
    const selectCategoria = document.getElementById("id_categoria");
    const formEquipo = document.getElementById("formEquipo");
    const tablaEquipos = document.querySelector("#tablaEquipos tbody");

    // Consulta las categorías registradas en PHP y rellena el menú desplegable (<select>) del formulario de equipos
    const cargarCategorias = async () => {
        // Si el selector no existe en la página actual, sale sin hacer nada
        if (!selectCategoria) return;

        // Pide la lista de categorías al servidor
        const res = await api("categorias.php");

        // Conserva la opción por defecto deshabilitada y agrega una etiqueta <option> por cada categoría recibida
        selectCategoria.innerHTML = `<option value="" selected disabled>Seleccione categoría...</option>` +
            res.data.map(c => `<option value="${c.id_categoria}">${c.nombre}</option>`).join("");
    };

    // Consulta todos los equipos registrados en PHP y renderiza las filas en la tabla de inventario
    const cargarEquipos = async () => {
        // Si la tabla de equipos no existe en la página actual, sale sin hacer nada
        if (!tablaEquipos) return;

        // Obtiene el listado completo de equipos desde el servidor
        const res = await api("equipos.php");

        // Si no hay registros en la base de datos, muestra el mensaje informativo centrado en las 9 columnas
        if (res.data.length === 0) {
            tablaEquipos.innerHTML = `<tr><td colspan="9" class="text-center text-muted py-4">No hay equipos registrados</td></tr>`;
            return;
        }

        // Genera una fila <tr> por cada equipo recibido y la inserta en el tbody
        tablaEquipos.innerHTML = res.data.map(eq => `
            <tr>
                <td>${eq.id_equipo}</td>
                <td class="fw-bold">${eq.numero_inventario}</td>
                <td>${eq.nombre_categoria}</td>
                <td>${eq.descripcion}</td>
                <td>${eq.marca} / ${eq.modelo}</td>
                <td>${eq.numero_serie || "-"}</td>
                <td>${badgeEstado(eq.condicion_actual)}</td>
                <td>${badgeEstado(eq.disponibilidad)}</td>
                <td>
                    <!-- Selector rápido para actualizar el estado ENUM de disponibilidad directamente desde la tabla -->
                    <select class="form-select form-select-sm" onchange="cambiarDisponibilidadEquipo(${eq.id_equipo}, this.value)">
                        <option value="disponible" ${eq.disponibilidad === "disponible" ? "selected" : ""}>Disponible</option>
                        <option value="prestado" ${eq.disponibilidad === "prestado" ? "selected" : ""}>Prestado</option>
                        <option value="mantenimiento" ${eq.disponibilidad === "mantenimiento" ? "selected" : ""}>Mantenimiento</option>
                        <option value="baja" ${eq.disponibilidad === "baja" ? "selected" : ""}>Baja</option>
                    </select>
                </td>
            </tr>
        `).join("");
    };

    // Verifica que ambos formularios existan en la página actual (equipos.html)
    if (formCategoria && formEquipo) {
        // Carga inicial de categorías y equipos al abrir la página; muestra alerta si hay error de red/servidor
        cargarCategorias().catch(err => alert(err.message));
        cargarEquipos().catch(err => alert(err.message));

        // Activa el filtro en tiempo real sobre la tabla de inventario
        activarBuscador("buscarEquipo", "tablaEquipos");

        // Escucha el envío del formulario para registrar una nueva categoría
        formCategoria.addEventListener("submit", async (e) => {
            // Evita que la página se recargue de forma tradicional
            e.preventDefault();
            try {
                // Envía los datos limpios (sin espacios extra al inicio/final) en formato JSON a categorias.php
                const res = await api("categorias.php", {
                    method: "POST",
                    body: JSON.stringify({
                        nombre: document.getElementById("nombre_categoria").value.trim(),
                        descripcion: document.getElementById("descripcion_categoria").value.trim()
                    })
                });

                // Muestra confirmación del servidor, limpia los campos y recarga el selector de categorías
                alert(res.mensaje);
                formCategoria.reset();
                await cargarCategorias();
            } catch (err) {
                // Captura y muestra errores de validación (ej. categoría duplicada) o de conexión
                alert(err.message);
            }
        });



        // Escucha el envío del formulario para registrar un nuevo equipo en el inventario
        formEquipo.addEventListener("submit", async (e) => {
            // Evita la recarga tradicional de la página
            e.preventDefault();
            try {
                // Envía los 8 campos del equipo en formato JSON hacia equipos.php
                const res = await api("equipos.php", {
                    method: "POST",
                    body: JSON.stringify({
                        numero_inventario: document.getElementById("numero_inventario").value.trim(),
                        id_categoria: document.getElementById("id_categoria").value,
                        descripcion: document.getElementById("descripcion").value.trim(),
                        marca: document.getElementById("marca").value.trim(),
                        modelo: document.getElementById("modelo").value.trim(),
                        numero_serie: document.getElementById("numero_serie").value.trim(),
                        condicion_actual: document.getElementById("condicion_actual").value,
                        disponibilidad: document.getElementById("disponibilidad").value
                    })
                });

                // Muestra confirmación, limpia el formulario y actualiza la tabla de equipos
                alert(res.mensaje);
                formEquipo.reset();
                await cargarEquipos();
            } catch (err) {
                // Muestra alerta si hay error (ej. número de inventario duplicado o fallo de conexión)
                alert(err.message);
            }
        });
    }

    // Función global (window) llamada desde el evento onchange de cada fila en la tabla de equipos
    window.cambiarDisponibilidadEquipo = async (id_equipo, disponibilidad) => {
        try {
            // Envía la acción específica para actualizar únicamente el estado ENUM de disponibilidad del equipo
            await api("equipos.php", {
                method: "POST",
                body: JSON.stringify({ accion: "actualizar_disponibilidad", id_equipo, disponibilidad })
            });

            // Recarga la tabla para reflejar el nuevo badge de color actualizado
            await cargarEquipos();
        } catch (err) {
            // Si falla la actualización, avisa al usuario y recarga la tabla para revertir visualmente el select
            alert(err.message);
            await cargarEquipos();
        }
    };

    // =========================================================
    // PÁGINA 3: PRÉSTAMOS Y DEVOLUCIONES
    // =========================================================
    // Obtiene referencias a los formularios de salida/devolución y al cuerpo de la tabla del historial
    const formPrestamo = document.getElementById("formPrestamo");
    const formDevolucion = document.getElementById("formDevolucion");
    const tablaPrestamos = document.querySelector("#tablaPrestamos tbody");

    // Carga simultáneamente los catálogos activos/disponibles y el historial completo de préstamos
    const cargarVistaPrestamos = async () => {
        // Consulta los 4 endpoints en paralelo para poblar selectores y tabla de una sola vez
        const [resEq, resSol, resEnc, resPres] = await Promise.all([
            api("equipos.php?disponibles=1"),     // Solo equipos con disponibilidad = 'disponible'
            api("solicitantes.php?activos=1"),    // Solo solicitantes con estado = 'activo'
            api("encargados.php?activos=1"),      // Solo encargados con estado = 'activo'
            api("prestamos.php")                  // Historial completo de préstamos
        ]);

        // Captura los 5 elementos <select> distribuidos entre ambos formularios
        const selEquipo = document.getElementById("id_equipo");
        const selSolicitante = document.getElementById("id_solicitante");
        const selEncEntrega = document.getElementById("id_encargado_entrega");
        const selEncRecepcion = document.getElementById("id_encargado_recepcion");
        const selPrestamo = document.getElementById("id_prestamo");

        // Rellena el selector de equipos disponibles para prestar
        if (selEquipo) {
            selEquipo.innerHTML = `<option value="" selected disabled>Seleccione equipo...</option>` +
                resEq.data.map(e => `<option value="${e.id_equipo}">${e.numero_inventario} - ${e.descripcion}</option>`).join("");
        }

        // Rellena el selector de solicitantes activos
        if (selSolicitante) {
            selSolicitante.innerHTML = `<option value="" selected disabled>Seleccione solicitante...</option>` +
                resSol.data.map(s => `<option value="${s.id_solicitante}">${s.numero_institucional} - ${s.nombre}</option>`).join("");
        }

        // Reutiliza la misma lista de encargados activos tanto para quien entrega como para quien recibe
        if (selEncEntrega && selEncRecepcion) {
            const opciones = `<option value="" selected disabled>Seleccione encargado...</option>` +
                resEnc.data.map(en => `<option value="${en.id_encargado}">${en.numero_empleado} - ${en.nombre}</option>`).join("");
            selEncEntrega.innerHTML = opciones;
            selEncRecepcion.innerHTML = opciones;
        }

        // Filtra únicamente los préstamos pendientes ('activo' o 'vencido') para el formulario de devolución
        if (selPrestamo) {
            const pendientes = resPres.data.filter(p => p.estado === "activo" || p.estado === "vencido");
            selPrestamo.innerHTML = `<option value="" selected disabled>Seleccione préstamo activo...</option>` +
                pendientes.map(p => `<option value="${p.id_prestamo}">#${p.id_prestamo} - ${p.numero_inventario} (${p.nombre_solicitante})</option>`).join("");
        }

        // Renderiza la tabla general de historial de préstamos
        if (tablaPrestamos) {
            if (resPres.data.length === 0) {
                tablaPrestamos.innerHTML = `<tr><td colspan="9" class="text-center text-muted py-4">No hay préstamos registrados</td></tr>`;
                return;
            }
            tablaPrestamos.innerHTML = resPres.data.map(p => `
                <tr>
                    <td>#${p.id_prestamo}</td>
                    <td class="fw-bold">${p.numero_inventario}</td>
                    <td>${p.nombre_solicitante}</td>
                    <td>${p.nombre_encargado_entrega}</td>
                    <td>${p.fecha_prestamo}</td>
                    <td>${p.fecha_devolucion}</td>
                    <td>${p.fecha_devolucion_real || "-"}</td>
                    <td>${p.condicion_entrega} / ${p.condicion_devolucion || "-"}</td>
                    <td>${badgeEstado(p.estado)}</td>
                </tr>
            `).join("");
        }
    };

    // Verifica que estemos en prestamos.html comprobando ambos formularios
    if (formPrestamo && formDevolucion) {
        cargarVistaPrestamos().catch(err => alert(err.message));
        activarBuscador("buscarPrestamo", "tablaPrestamos");

        // Registrar Salida (dispara triggers validar_disponibilidad_prestamo y marcar_equipo_prestado)
        formPrestamo.addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                // Convierte el formato HTML datetime-local ("YYYY-MM-DDTHH:MM") a formato MariaDB ("YYYY-MM-DD HH:MM:00")
                const fechaDev = document.getElementById("fecha_devolucion").value.replace("T", " ") + ":00";
                const res = await api("prestamos.php", {
                    method: "POST",
                    body: JSON.stringify({
                        id_equipo: document.getElementById("id_equipo").value,
                        id_solicitante: document.getElementById("id_solicitante").value,
                        id_encargado_entrega: document.getElementById("id_encargado_entrega").value,
                        fecha_devolucion: fechaDev,
                        condicion_entrega: document.getElementById("condicion_entrega").value
                    })
                });
                alert(res.mensaje);
                formPrestamo.reset();
                // Recarga selectores y tabla para que el equipo recién prestado desaparezca de disponibles
                await cargarVistaPrestamos();
            } catch (err) {
                alert(err.message);
            }
        });

        // Registrar Devolución (dispara trigger liberar_equipo_devuelto)
        formDevolucion.addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                // Convierte la fecha real de entrega al formato DATETIME estándar de MariaDB
                const fechaReal = document.getElementById("fecha_devolucion_real").value.replace("T", " ") + ":00";
                const res = await api("prestamos.php", {
                    method: "POST",
                    body: JSON.stringify({
                        accion: "devolver",
                        id_prestamo: document.getElementById("id_prestamo").value,
                        id_encargado_recepcion: document.getElementById("id_encargado_recepcion").value,
                        fecha_devolucion_real: fechaReal,
                        condicion_devolucion: document.getElementById("condicion_devolucion").value,
                        observaciones_devolucion: document.getElementById("observaciones_devolucion").value.trim()
                    })
                });
                alert(res.mensaje);
                formDevolucion.reset();
                // Recarga selectores y tabla para liberar el equipo y cerrar el préstamo pendiente
                await cargarVistaPrestamos();
            } catch (err) {
                alert(err.message);
            }
        });
    }

    // =========================================================
    // PÁGINA 4: SOLICITANTES Y ENCARGADOS
    // =========================================================
    // Obtiene referencias a los formularios y tablas de solicitantes y encargados
    const formSolicitante = document.getElementById("formSolicitante");
    const tablaSolicitantes = document.querySelector("#tablaSolicitantes tbody");
    const formEncargado = document.getElementById("formEncargado");
    const tablaEncargados = document.querySelector("#tablaEncargados tbody");

    // Carga y dibuja la tabla de solicitantes registrados
    const cargarSolicitantes = async () => {
        if (!tablaSolicitantes) return;
        const res = await api("solicitantes.php");
        if (res.data.length === 0) {
            tablaSolicitantes.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-4">No hay solicitantes registrados</td></tr>`;
            return;
        }
        tablaSolicitantes.innerHTML = res.data.map(s => `
            <tr>
                <td>${s.id_solicitante}</td>
                <td class="fw-bold">${s.numero_institucional}</td>
                <td>${s.nombre}</td>
                <td>${s.departamento}</td>
                <td>${s.telefono || "-"}</td>
                <td>${badgeEstado(s.estado)}</td>
                <td>
                    <!-- Botón rápido para alternar entre estado 'activo' e 'inactivo' -->
                    <button class="btn btn-sm btn-outline-secondary" onclick="alternarEstadoSolicitante(${s.id_solicitante})">
                        Cambiar Estado
                    </button>
                </td>
            </tr>
        `).join("");
    };

   // Carga y dibuja la tabla del directorio de encargados (sin mostrar contraseñas)
    const cargarEncargados = async () => {
        if (!tablaEncargados) return;
        const res = await api("encargados.php");
        if (res.data.length === 0) {
            tablaEncargados.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">No hay encargados registrados</td></tr>`;
            return;
        }
        tablaEncargados.innerHTML = res.data.map(en => `
            <tr>
                <td>${en.id_encargado}</td>
                <td class="fw-bold">${en.numero_empleado}</td>
                <td>${en.nombre}</td>
                <td>${en.usuario}</td>
                <td>${badgeEstado(en.estado)}</td>
                <td>
                    <!-- Botón rápido para alternar entre estado 'activo' e 'inactivo' -->
                    <button class="btn btn-sm btn-outline-secondary" onclick="alternarEstadoEncargado(${en.id_encargado})">
                        Cambiar Estado
                    </button>
                </td>
            </tr>
        `).join("");
    };

    // Verifica que estemos en solicitantes.html comprobando ambos formularios
    if (formSolicitante && formEncargado) {
        cargarSolicitantes().catch(err => alert(err.message));
        cargarEncargados().catch(err => alert(err.message));
        activarBuscador("buscarSolicitante", "tablaSolicitantes");

        // Escucha el registro de un nuevo solicitante
        formSolicitante.addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                const res = await api("solicitantes.php", {
                    method: "POST",
                    body: JSON.stringify({
                        numero_institucional: document.getElementById("numero_institucional").value.trim(),
                        nombre: document.getElementById("nombre_solicitante").value.trim(),
                        departamento: document.getElementById("departamento").value.trim(),
                        telefono: document.getElementById("telefono").value.trim(),
                        estado: document.getElementById("estado_solicitante").value
                    })
                });
                alert(res.mensaje);
                formSolicitante.reset();
                await cargarSolicitantes();
            } catch (err) {
                alert(err.message);
            }
        });

        // Escucha el registro de un nuevo encargado del sistema
        formEncargado.addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                const res = await api("encargados.php", {
                    method: "POST",
                    body: JSON.stringify({
                        numero_empleado: document.getElementById("numero_empleado").value.trim(),
                        nombre: document.getElementById("nombre_encargado").value.trim(),
                        usuario: document.getElementById("usuario").value.trim(),
                        contrasena: document.getElementById("contrasena").value,
                        estado: document.getElementById("estado_encargado").value
                    })
                });
                alert(res.mensaje);
                formEncargado.reset();
                await cargarEncargados();
            } catch (err) {
                alert(err.message);
            }
        });
    }
// Función global (window) llamada desde el botón "Cambiar Estado" en la tabla de solicitantes
    window.alternarEstadoSolicitante = async (id_solicitante) => {
        try {
            await api("solicitantes.php", {
                method: "POST",
                body: JSON.stringify({ accion: "cambiar_estado", id_solicitante })
            });
            await cargarSolicitantes();
        } catch (err) {
            alert(err.message);
        }
    };

    // Función global (window) llamada desde el botón "Cambiar Estado" en la tabla de encargados
    window.alternarEstadoEncargado = async (id_encargado) => {
        try {
            await api("encargados.php", {
                method: "POST",
                body: JSON.stringify({ accion: "cambiar_estado", id_encargado })
            });
            await cargarEncargados();
        } catch (err) {
            alert(err.message);
        }
    };
});