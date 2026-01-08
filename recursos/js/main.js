/**
 * main.js - Lógica Frontend Global
 * Control de inicialización de componentes de interfaz, manejo de tablas y notificaciones.
 * Nota: Las visualizaciones específicas (como gráficas) se gestionan en sus respectivas vistas.
 */

document.addEventListener("DOMContentLoaded", function() {
    
    // =======================================================
    // 1. INICIALIZAR DATA TABLES
    // =======================================================
    // Verificación de disponibilidad de librerías (jQuery y DataTables)
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        // Prevención de reinicialización: Solo aplicar si no existe instancia previa
        if (!$.fn.DataTable.isDataTable('.table')) {
            $('.table').DataTable({
                language: {
                    "processing": "Procesando...",
                    "lengthMenu": "Mostrar _MENU_ registros",
                    "zeroRecords": "No se encontraron resultados",
                    "emptyTable": "Ningún dato disponible en esta tabla",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ registros",
                    "infoEmpty": "Mostrando 0 a 0 de 0 registros",
                    "infoFiltered": "(filtrado de un total de _MAX_ registros)",
                    "search": "Buscar:",
                    "loadingRecords": "Cargando..."
                },
                responsive: true,
                order: [[0, 'desc']], // Ordenamiento predeterminado: Descendente (más reciente primero)
                pageLength: 10,
                lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Todos"]]
            });
        }
    }

    // =======================================================
    // 2. GESTIÓN DE INDICADORES DE CARGA (LOADER)
    // =======================================================
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            // Excepción: No bloquear UI para envíos en nueva pestaña (ej. generación de reportes)
            if (this.target === '_blank') return;

            // Verificación de validez HTML5 antes de activar el indicador de carga
            if(this.checkValidity()) {
                showLoader();
            }
        });
    });

    // =======================================================
    // 3. EFECTOS VISUALES DE TRANSICIÓN
    // =======================================================
    const content = document.getElementById('content');
    if(content) {
        content.classList.add('fade-in');
    }

    // =======================================================
    // 4. GESTIÓN CENTRALIZADA DE NOTIFICACIONES (SweetAlert2)
    // =======================================================
    // Detección de parámetros en URL para despliegue de alertas del sistema
    const urlParams = new URLSearchParams(window.location.search);
    const mensaje = urlParams.get('mensaje');

    if (mensaje) {
        procesarAlerta(mensaje);
        // Limpieza del historial del navegador para evitar persistencia de alertas al recargar
        const newUrl = window.location.pathname + window.location.search.replace(/[\?&]mensaje=[^&]+/, '').replace(/^&/, '?');
        window.history.replaceState({}, '', newUrl);
    }

    // =======================================================
    // 5. CONTROL DE BARRA LATERAL (Responsive)
    // =======================================================
    const sidebarCollapse = document.getElementById('sidebarCollapse');
    if(sidebarCollapse) {
        sidebarCollapse.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
    }
});

/**
 * Función: showLoader
 * Despliega la capa de superposición de "Cargando" para feedback visual al usuario.
 */
function showLoader() {
    if (!document.getElementById('loader-overlay')) {
        const loaderDiv = document.createElement('div');
        loaderDiv.id = 'loader-overlay';
        loaderDiv.innerHTML = `
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
            <p class="mt-3 fw-bold text-primary">Procesando...</p>
        `;
        document.body.appendChild(loaderDiv);
    }
    document.getElementById('loader-overlay').style.display = 'flex';
}

/**
 * Función: procesarAlerta
 * Interpreta códigos de respuesta del servidor y renderiza alertas visuales (SweetAlert2).
 * @param {string} codigo - Código de mensaje recibido por URL.
 */
function procesarAlerta(codigo) {
    let data = { title: "¡Hecho!", text: "Operación realizada.", icon: "success", timer: 2500 };

    switch (codigo) {
        case 'creado': data.text = "Registro creado exitosamente."; break;
        case 'editado': data.text = "Información actualizada."; break;
        case 'eliminado': data.text = "Registro eliminado correctamente."; break;
        case 'guardado': data.text = "Reserva guardada con éxito."; break;
        case 'resuelto': data.text = "Incidencia resuelta y habitación liberada."; break;
        
        // Mapeo de errores y validaciones
        case 'error_vacio': 
            data = { title: "Campos Vacíos", text: "Por favor complete todos los campos obligatorios.", icon: "error", timer: null }; break;
        case 'error_duplicado': 
            data = { title: "Duplicado", text: "El registro ya existe en el sistema.", icon: "error", timer: null }; break;
        case 'error_historial': 
        case 'error_fk':
            data = { title: "Acción Denegada", text: "No se puede eliminar porque tiene historial asociado.", icon: "warning", timer: null }; break;
        case 'error_fechas': 
            data = { title: "Fechas Incorrectas", text: "La fecha de salida no puede ser antes de la entrada.", icon: "warning", timer: null }; break;
        case 'error_sistema': 
            data = { title: "Error del Servidor", text: "Ocurrió un problema interno. Intente más tarde.", icon: "error", timer: null }; break;
    }

    Swal.fire({
        title: data.title,
        text: data.text,
        icon: data.icon,
        timer: data.timer,
        timerProgressBar: true,
        confirmButtonColor: '#4e73df'
    });
}