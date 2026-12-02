
// ======================================
// FORMATEAR CÉDULA DOMINICANA
// ======================================

function formatearCedula(input) {
    let numeros = input.value.replace(/\D/g, '').substring(0, 11);

    if (numeros.length > 10) {
        input.value = numeros.substring(0, 3) + '-' +
                      numeros.substring(3, 10) + '-' +
                      numeros.substring(10, 11);
    } else if (numeros.length > 3) {
        input.value = numeros.substring(0, 3) + '-' +
                      numeros.substring(3);
    } else {
        input.value = numeros;
    }
}


// ======================================
// FORMATEAR TELÉFONO
// ======================================

function formatearTelefono(input) {
    let numeros = input.value.replace(/\D/g, '').substring(0, 10);

    if (numeros.length > 6) {
        input.value = numeros.substring(0, 3) + '-' +
                      numeros.substring(3, 6) + '-' +
                      numeros.substring(6);
    } else if (numeros.length > 3) {
        input.value = numeros.substring(0, 3) + '-' +
                      numeros.substring(3);
    } else {
        input.value = numeros;
    }
}


// ======================================
// INICIALIZAR FUNCIONES DE LA PÁGINA
// ======================================

function inicializarPagina() {

    // ======================================
    // BÚSQUEDA AUTOMÁTICA DE CLIENTES
    // ======================================

    const buscadorCliente = document.getElementById("buscarCliente");
    const tablaClientes = document.getElementById("tablaClientes");
    const contadorClientes = document.getElementById("contadorClientes");

    if (buscadorCliente && tablaClientes) {

        const filas = tablaClientes.querySelectorAll(".fila-cliente");
        const filaSinResultados = document.getElementById("filaSinResultados");
        const total = filas.length;

        function buscarClientes() {

            const texto = buscadorCliente.value
                .toLocaleLowerCase()
                .trim();

            let encontrados = 0;

            filas.forEach(function (fila) {

                const contenido = fila.textContent.toLocaleLowerCase();
                const coincide = contenido.includes(texto);

                fila.style.display = coincide ? "" : "none";

                if (coincide) {
                    encontrados++;
                }
            });

            if (filaSinResultados) {
                filaSinResultados.style.display =
                    encontrados === 0 && total > 0 ? "" : "none";
            }

            if (contadorClientes) {
                contadorClientes.innerHTML =
                    "Mostrando <strong>" + encontrados +
                    "</strong> de <strong>" + total +
                    "</strong> clientes";
            }
        }

        buscadorCliente.addEventListener("input", buscarClientes);
        buscadorCliente.addEventListener("search", buscarClientes);

        buscarClientes();
    }


    // ======================================
    // VALIDACIONES DE CLIENTES
    // ======================================

    const formulario =
        document.getElementById("formularioCliente") ||
        document.getElementById("formularioEditarCliente");

    if (formulario) {

        const esEdicion = formulario.id === "formularioEditarCliente";

        formulario.addEventListener("submit", function (evento) {

            const nombre = formulario.querySelector('[name="nombre"]');
            const correo = formulario.querySelector('[name="correo"]');
            const cedula = formulario.querySelector('[name="cedula"]');
            const telefono = formulario.querySelector('[name="telefono"]');
            const direccion = formulario.querySelector('[name="direccion"]');
            const campoClave = formulario.querySelector('[name="clave"]');

            if (!/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/.test(nombre.value.trim())) {
                evento.preventDefault();
                alert("El nombre debe contener letras.");
                nombre.focus();
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo.value.trim())) {
                evento.preventDefault();
                alert("Introduce un correo electrónico válido.");
                correo.focus();
                return;
            }

            if (!esEdicion && campoClave && campoClave.value.length < 8) {
                evento.preventDefault();
                alert("La contraseña debe tener al menos 8 caracteres.");
                campoClave.focus();
                return;
            }

            if (cedula.value.replace(/\D/g, '').length !== 11) {
                evento.preventDefault();
                alert("La cédula debe contener 11 dígitos.");
                cedula.focus();
                return;
            }

            if (telefono.value.replace(/\D/g, '').length !== 10) {
                evento.preventDefault();
                alert("El teléfono debe contener 10 dígitos.");
                telefono.focus();
                return;
            }

            if (direccion.value.trim() === "") {
                evento.preventDefault();
                alert("Debes introducir una dirección.");
                direccion.focus();
                return;
            }

            const mensaje = esEdicion
                ? "¿Estás seguro de que deseas guardar los cambios del cliente?"
                : "¿Estás seguro de que deseas registrar este cliente?";

            if (!confirm(mensaje)) {
                evento.preventDefault();
            }
        });
    }


    // ======================================
    // REGISTRAR EMPLEADOS
    // ======================================

    const formularioEmpleado = document.getElementById("formularioEmpleado");

    if (formularioEmpleado) {

        formularioEmpleado.addEventListener("submit", function (event) {

            const cuenta = formularioEmpleado.querySelector('[name="id_usuario"]');
            const cedula = formularioEmpleado.querySelector('[name="cedula"]');
            const cargo = formularioEmpleado.querySelector('[name="cargo"]');
            const telefono = formularioEmpleado.querySelector('[name="telefono"]');

            if (!cuenta.value) {
                event.preventDefault();
                alert("Debes seleccionar una cuenta de empleado.");
                cuenta.focus();
                return;
            }

            if (cedula.value.replace(/\D/g, "").length !== 11) {
                event.preventDefault();
                alert("La cédula debe contener exactamente 11 dígitos.");
                cedula.focus();
                return;
            }

            if (
                cargo.value.trim() === "" ||
                !/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/.test(cargo.value)
            ) {
                event.preventDefault();
                alert("Debes introducir un cargo válido.");
                cargo.focus();
                return;
            }

            if (telefono.value.replace(/\D/g, "").length !== 10) {
                event.preventDefault();
                alert("El teléfono debe contener 10 dígitos.");
                telefono.focus();
                return;
            }

            if (!confirm("¿Estás seguro de que deseas registrar esta ficha de empleado?")) {
                event.preventDefault();
            }
        });
    }


    // ======================================
    // EDITAR EMPLEADOS
    // ======================================

    const formularioEditarEmpleado =
        document.getElementById("formularioEditarEmpleado");

    if (formularioEditarEmpleado) {

        formularioEditarEmpleado.addEventListener("submit", function (event) {

            const nombre = formularioEditarEmpleado.querySelector('[name="nombre"]');
            const correo = formularioEditarEmpleado.querySelector('[name="correo"]');
            const cedula = formularioEditarEmpleado.querySelector('[name="cedula"]');
            const cargo = formularioEditarEmpleado.querySelector('[name="cargo"]');
            const telefono = formularioEditarEmpleado.querySelector('[name="telefono"]');

            if (
                nombre.value.trim() === "" ||
                !/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/.test(nombre.value)
            ) {
                event.preventDefault();
                alert("El nombre debe contener letras.");
                nombre.focus();
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo.value.trim())) {
                event.preventDefault();
                alert("Debes introducir un correo electrónico válido.");
                correo.focus();
                return;
            }

            if (cedula.value.replace(/\D/g, "").length !== 11) {
                event.preventDefault();
                alert("La cédula debe contener exactamente 11 dígitos.");
                cedula.focus();
                return;
            }

            if (
                cargo.value.trim() === "" ||
                !/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/.test(cargo.value)
            ) {
                event.preventDefault();
                alert("Debes introducir un cargo válido.");
                cargo.focus();
                return;
            }

            if (telefono.value.replace(/\D/g, "").length !== 10) {
                event.preventDefault();
                alert("El teléfono debe contener 10 dígitos.");
                telefono.focus();
                return;
            }

            if (!confirm("¿Estás seguro de que deseas guardar los cambios del empleado?")) {
                event.preventDefault();
            }
        });
    }


    // ======================================
    // REGISTRAR SERVICIOS
    // ======================================

    const formularioServicio = document.getElementById("formularioServicio");

    if (formularioServicio) {

        formularioServicio.addEventListener("submit", function (event) {

            const nombre = formularioServicio.querySelector('[name="nombre"]');
            const descripcion = formularioServicio.querySelector('[name="descripcion"]');
            const precio = formularioServicio.querySelector('[name="precio"]');

            if (
                !nombre ||
                nombre.value.trim() === "" ||
                !/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/.test(nombre.value)
            ) {
                event.preventDefault();
                alert("El nombre del servicio debe contener letras.");
                if (nombre) nombre.focus();
                return;
            }

            if (
                !descripcion ||
                descripcion.value.trim() === "" ||
                !/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/.test(descripcion.value)
            ) {
                event.preventDefault();
                alert("La descripción debe contener letras.");
                if (descripcion) descripcion.focus();
                return;
            }

            const valorPrecio = precio ? Number(precio.value) : NaN;

            if (
                !precio ||
                precio.value.trim() === "" ||
                !Number.isFinite(valorPrecio) ||
                valorPrecio <= 0
            ) {
                event.preventDefault();
                alert("El precio debe ser un número mayor que cero.");
                if (precio) precio.focus();
                return;
            }

            if (!confirm("¿Estás seguro de que deseas registrar este servicio?")) {
                event.preventDefault();
            }
        });
    }

}


    // ======================================
    // BÚSQUEDA AUTOMÁTICA DE EMPLEADOS
    // ======================================

    const buscadorEmpleado = document.getElementById("buscarEmpleado");
    const tablaEmpleados = document.getElementById("tablaEmpleados");
    const contadorEmpleados = document.getElementById("contadorEmpleados");

    if (buscadorEmpleado && tablaEmpleados) {

        const filas = tablaEmpleados.querySelectorAll(".fila-empleado");
        const filaSinEmpleados = document.getElementById("filaSinEmpleados");
        const total = filas.length;

        function buscarEmpleados() {

            const texto = buscadorEmpleado.value.toLocaleLowerCase().trim();
            let encontrados = 0;

            filas.forEach(function (fila) {

                const contenido = fila.textContent.toLocaleLowerCase();
                const coincide = contenido.includes(texto);

                fila.style.display = coincide ? "" : "none";

                if (coincide) {
                    encontrados++;
                }
            });

            if (filaSinEmpleados) {
                filaSinEmpleados.style.display =
                    encontrados === 0 && total > 0 ? "" : "none";
            }

            if (contadorEmpleados) {
                contadorEmpleados.textContent =
                    "Mostrando " + encontrados + " de " + total + " empleados";
            }
        }

        buscadorEmpleado.addEventListener("input", buscarEmpleados);
        buscadorEmpleado.addEventListener("search", buscarEmpleados);

        buscarEmpleados();
    }



// ======================================
// EJECUTAR CUANDO EL DOCUMENTO ESTÉ LISTO
// ======================================

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", inicializarPagina);
} else {
    inicializarPagina();
}
