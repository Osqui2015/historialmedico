/**
 * Funciones JavaScript para Historia Clínica - Bootstrap 5
 */

// Variable global para guardar el DNI actual en edición
let editandoDNI = null;

// ============================================
// MODALES DE AGREGAR/EDITAR PACIENTE
// ============================================
function btnEditar(dni) {
    limpiarFormulario();
    
    const row = document.getElementById('row-' + dni);
    const cells = row.cells;
    
    document.getElementById('ApeNombre').value = cells[1].textContent.trim();
    document.getElementById('dni').value = cells[0].textContent.trim();
    document.getElementById('dni').readOnly = true;
    document.getElementById('fecNac').value = cells[2].textContent.trim();
    document.getElementById('telf').value = cells[3].textContent.trim();
    document.getElementById('dom').value = cells[4].textContent.trim();
    
    // Calcular y mostrar edad al editar
    actualizarEdad();
    
    editandoDNI = dni;
    
    document.getElementById('modalPacienteLabel').innerHTML = '<i class="fas fa-edit me-2"></i>Editar Paciente';
    document.getElementById('btnGuardar').style.display = 'none';
    document.getElementById('btnActualizar').style.display = 'inline-block';
    
    const modal = new bootstrap.Modal(document.getElementById('modalPaciente'));
    modal.show();
}

function btnAgregar() {
    limpiarFormulario();
    editandoDNI = null;
    
    document.getElementById('modalPacienteLabel').innerHTML = '<i class="fas fa-user-plus me-2"></i>Agregar Paciente';
    document.getElementById('btnGuardar').style.display = 'inline-block';
    document.getElementById('btnActualizar').style.display = 'none';
}

function limpiarFormulario() {
    document.getElementById('formPaciente').reset();
    document.getElementById('dni').readOnly = false;
    // Reiniciar Select2
    $('#ObraSocial').val(null).trigger('change');
}

// ============================================
// GUARDAR PACIENTE (NUEVO)
// ============================================
function GuardarPaciente() {
    const ApeNombre = document.getElementById('ApeNombre').value.trim();
    const dni = document.getElementById('dni').value.trim();
    const fecNac = document.getElementById('fecNac').value;

    if (!ApeNombre || !dni || !fecNac) {
        showToast('Error', 'Complete los campos obligatorios', 'warning');
        return;
    }

    if (dni.length < 7 || dni.length > 8) {
        showToast('Error', 'El DNI debe tener 7 u 8 dígitos', 'warning');
        return;
    }

    const parametros = {
        "AddPaciente": 1,
        "ApeNombre": ApeNombre,
        "dni": dni,
        "fecNac": fecNac,
        "telf": document.getElementById('telf').value.trim(),
        "dom": document.getElementById('dom').value.trim(),
        "ObraSocial": document.getElementById('ObraSocial').value,
        "nObra": document.getElementById('nObra').value.trim()
    };

    const btn = document.getElementById('btnGuardar');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

    fetch('backmedico.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams(parametros)
    })
    .then(response => response.json())
    .then(data => {
        if (data.existe === '1') {
            showToast('Éxito', data.mensaje || 'Paciente guardado', 'success');
            bootstrap.Modal.getInstance(document.getElementById('modalPaciente')).hide();
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast('Error', data.error || 'Error al guardar', 'danger');
        }
    })
    .catch(error => {
        showToast('Error', 'Error de conexión', 'danger');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save me-1"></i> Guardar';
    });
}

// ============================================
// EDITAR PACIENTE
// ============================================
function EditarPaciente() {
    if (!editandoDNI) {
        showToast('Error', 'No hay paciente seleccionado', 'warning');
        return;
    }

    const ApeNombre = document.getElementById('ApeNombre').value.trim();
    const fecNac = document.getElementById('fecNac').value;

    if (!ApeNombre || !fecNac) {
        showToast('Error', 'Complete los campos obligatorios', 'warning');
        return;
    }

    const parametros = {
        "EditPaciente": 1,
        "dni": editandoDNI,
        "ApeNombre": ApeNombre,
        "fecNac": fecNac,
        "telf": document.getElementById('telf').value.trim(),
        "dom": document.getElementById('dom').value.trim(),
        "ObraSocial": document.getElementById('ObraSocial').value,
        "nObra": document.getElementById('nObra').value.trim()
    };

    const btn = document.getElementById('btnActualizar');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Actualizando...';

    fetch('backmedico.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams(parametros)
    })
    .then(response => response.json())
    .then(data => {
        if (data.existe === '1') {
            showToast('Éxito', data.mensaje || 'Paciente actualizado', 'success');
            bootstrap.Modal.getInstance(document.getElementById('modalPaciente')).hide();
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast('Error', data.error || 'Error al actualizar', 'danger');
        }
    })
    .catch(error => {
        showToast('Error', 'Error de conexión', 'danger');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-edit me-1"></i> Actualizar';
    });
}

// ============================================
// ELIMINAR PACIENTE (con modal de confirmación)
// ============================================
function confirmarEliminarPaciente(dni) {
    const mensaje = '¿Eliminar al paciente con DNI ' + dni + '?\n\nSe eliminarán también todos sus registros médicos.\n\nEsta acción no se puede deshacer.';
    document.getElementById('mensajeConfirmarEliminar').textContent = mensaje;
    
    eliminarCallback = function() {
        eliminarPaciente(dni);
    };
    
    const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEliminar'));
    modal.show();
}

function eliminarPaciente(dni) {
    fetch('backmedico.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            "DeletePaciente": 1,
            "dni": dni
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.existe === '1') {
            showToast('Éxito', data.mensaje || 'Paciente eliminado', 'success');
            document.getElementById('row-' + dni).remove();
        } else {
            showToast('Error', data.error || 'Error al eliminar', 'danger');
        }
    })
    .catch(error => {
        showToast('Error', 'Error de conexión', 'danger');
    });
}

// ============================================
// VER INFO / HISTORIAL MÉDICO (CON PAGINACIÓN)
// ============================================
function verinfo(DNI, Nombre) {
    document.getElementById('RegistroText').value = '';
    document.getElementById('Pacientes').value = Nombre;
    document.getElementById('DNIP').value = DNI;
    
    cargarHistorial(DNI, 1);
}

function cargarHistorial(DNI, pagina = 1) {
    fetch('backmedico.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            "fbuscar": "1",
            "DNI": DNI,
            "pagina": pagina
        })
    })
    .then(response => response.text())
    .then(html => {
        document.getElementById('Historial').innerHTML = html;
    })
    .catch(error => {
        document.getElementById('Historial').innerHTML = 
            '<div class="alert alert-danger">❌ Error al cargar historial</div>';
    });
}

// ============================================
// GUARDAR REGISTRO MÉDICO
// ============================================
function GuardarRegistro() {
    const dni = document.getElementById('DNIP').value;
    const RegistroText = document.getElementById('RegistroText').value.trim();

    if (!dni) {
        showToast('Error', 'No se encontró el paciente', 'warning');
        return;
    }

    if (!RegistroText) {
        showToast('Error', 'Ingrese el registro médico', 'warning');
        return;
    }

    if (RegistroText.length > 10000) {
        showToast('Error', 'Registro muy largo (máx. 10000)', 'warning');
        return;
    }

    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

    fetch('backmedico.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            "AddRegistro": 1,
            "RegistroText": RegistroText,
            "dni": dni
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.existe === '1') {
            showToast('Éxito', data.mensaje || 'Registro guardado', 'success');
            document.getElementById('RegistroText').value = '';
            verinfo(dni);
        } else {
            showToast('Error', data.error || 'Error al guardar', 'danger');
        }
    })
    .catch(error => {
        showToast('Error', 'Error de conexión', 'danger');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = originalText;
    });
}

// ============================================
// ELIMINAR REGISTRO MÉDICO (por ID único - con modal)
// ============================================
function confirmarEliminarRegistro(id, dni) {
    const mensaje = '¿Eliminar este registro médico?\n\nEsta acción no se puede deshacer.';
    document.getElementById('mensajeConfirmarEliminar').textContent = mensaje;
    
    eliminarCallback = function() {
        eliminarRegistro(id, dni);
    };
    
    const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEliminar'));
    modal.show();
}

function eliminarRegistro(id, dni) {
    fetch('backmedico.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            "DeleteRegistro": 1,
            "id": id
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.existe === '1') {
            showToast('Éxito', data.mensaje || 'Registro eliminado', 'success');
            // Recargar historial en la misma página
            if (dni) cargarHistorial(dni);
        } else {
            showToast('Error', data.error || 'Error al eliminar', 'danger');
        }
    })
    .catch(error => {
        showToast('Error', 'Error de conexión', 'danger');
    });
}

// ============================================
// EXPORTAR DATOS (BACKUP)
// ============================================
function exportarDatos() {
    if (!confirm('¿Exportar todos los datos del sistema?\n\nSe descargará un archivo JSON con todos los pacientes y sus historiales.')) {
        return;
    }

    fetch('backmedico.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            "exportar": 1
        })
    })
    .then(response => response.blob())
    .then(blob => {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'historia_clinica_backup_' + new Date().toISOString().slice(0,19).replace(/:/g,'-') + '.json';
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        a.remove();
        showToast('Éxito', 'Backup descargado correctamente', 'success');
    })
    .catch(error => {
        showToast('Error', 'Error al exportar datos', 'danger');
    });
}

// ============================================
// FUNCIÓN TOAST (Bootstrap 5)
// ============================================
function showToast(titulo, mensaje, tipo = 'success') {
    const container = document.getElementById('toast-container');
    const toastTitle = document.getElementById('toast-title');
    const toastMessage = document.getElementById('toast-message');
    
    container.className = 'toast';
    
    const colorClass = {
        'success': 'border-success',
        'danger': 'border-danger',
        'warning': 'border-warning',
        'info': 'border-info'
    };
    
    container.classList.add(colorClass[tipo] || 'border-success');
    toastTitle.innerHTML = '<i class="fas fa-' + (tipo === 'success' ? 'check-circle text-success' : tipo === 'danger' ? 'times-circle text-danger' : tipo === 'warning' ? 'exclamation-circle text-warning' : 'info-circle text-info') + ' me-1"></i> ' + titulo;
    toastMessage.textContent = mensaje;
    
    const toast = new bootstrap.Toast(container, { delay: 4000 });
    toast.show();
}

// ============================================
// PREVENIR ENVÍO DUPLICADO
// ============================================
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function() {
        const submitBtn = this.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            setTimeout(() => submitBtn.disabled = false, 3000);
        }
    });
});

// ============================================
// FUNCIONES DE EDAD
// ============================================
// Calcular edad automáticamente desde fecha de nacimiento
function calcularEdad() {
    const fecNac = document.getElementById('fecNac').value;
    if (!fecNac) return null;
    
    const fechaNac = new Date(fecNac);
    const hoy = new Date();
    
    let edad = hoy.getFullYear() - fechaNac.getFullYear();
    const mesDiff = hoy.getMonth() - fechaNac.getMonth();
    
    if (mesDiff < 0 || (mesDiff === 0 && hoy.getDate() < fechaNac.getDate())) {
        edad--;
    }
    
    return edad;
}

// Actualizar el campo de edad cuando cambia la fecha de nacimiento
function actualizarEdad() {
    const edad = calcularEdad();
    const edadDisplay = document.getElementById('edadDisplay');
    if (edadDisplay) {
        if (edad !== null) {
            edadDisplay.value = edad + ' años';
        } else {
            edadDisplay.value = '';
        }
    }
}