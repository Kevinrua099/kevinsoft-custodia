let dataArmas = []; // Memoria global para editar

document.addEventListener('DOMContentLoaded', function() {
    const nombreUsuario = localStorage.getItem('usuarioLogueado');
    if (!nombreUsuario) { window.location.href = 'index.html'; return; }
    document.getElementById('nombreUsuarioTop').innerText = '👤 ' + nombreUsuario;

    cargarArmeria();
    document.getElementById('movDestino').addEventListener('change', function() {
        document.getElementById('movPersonalWrap').style.display = this.value === 'Personal' ? 'block' : 'none';
    });
    document.getElementById('btnMoverArma').addEventListener('click', moverArma);

    const formArmeria = document.getElementById('formArmeria');
    if(formArmeria) {
        formArmeria.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const btnGuardar = document.getElementById('btnGuardar');
            btnGuardar.innerText = 'Procesando...';
            btnGuardar.disabled = true;

            const id_arma = document.getElementById('id_arma').value;
            const metodo = id_arma === "" ? 'POST' : 'PUT';

            const datos = {
                id_arma: id_arma,
                serie: document.getElementById('serie').value,
                tipo: document.getElementById('tipo').value,
                marca: document.getElementById('marca').value,
                calibre: document.getElementById('calibre').value,
                estado: document.getElementById('estado').value || 'En Armería'
            };

            fetch('../api/armeria.php', {
                method: metodo,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            })
            .then(res => res.json())
            .then(data => {
                btnGuardar.innerText = 'Registrar Arma';
                btnGuardar.disabled = false;
                
                if(data.status === 'success') {
                    cancelarEdicion();
                    cargarArmeria();
                } else {
                    alert('⚠️ Error: ' + data.mensaje);
                }
            })
            .catch(error => {
                btnGuardar.innerText = 'Registrar Arma';
                btnGuardar.disabled = false;
                alert('⚠️ Error de conexión.');
            });
        });
    }

    document.getElementById('btnCerrarSesion').addEventListener('click', function(e) {
        e.preventDefault(); localStorage.removeItem('usuarioLogueado'); window.location.href = 'index.html';
    });
});

function cargarArmeria() {
    fetch('../api/armeria.php')
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            dataArmas = data.data; // Guardamos en memoria local
            const tbody = document.getElementById('tablaArmeria');
            tbody.innerHTML = '';
            const movArma = document.getElementById('movArma');
            movArma.innerHTML = '<option value="">Seleccione arma...</option>';
            data.data.filter(arma => arma.estado !== 'Inactiva').forEach(arma => {
                movArma.insertAdjacentHTML('beforeend', `<option value="${arma.id_arma}">${arma.serie} - ${arma.tipo_arma} (${arma.estado}${arma.responsable_actual ? ' / ' + arma.responsable_actual : ''})</option>`);
            });
            const movUsuario = document.getElementById('movUsuario');
            movUsuario.innerHTML = '<option value="">Seleccione custodio...</option>';
            (data.usuarios || []).forEach(usuario => {
                movUsuario.insertAdjacentHTML('beforeend', `<option value="${usuario.id_usuario}">${usuario.nombres_completos} - ${usuario.rol}</option>`);
            });
            const pendientes = document.getElementById('tablaPendientesArmas');
            pendientes.innerHTML = '';
            (data.pendientes || []).forEach(item => {
                pendientes.insertAdjacentHTML('beforeend', `<tr>
                    <td>${item.serie} - ${item.tipo_arma}</td>
                    <td>${item.tipo_movimiento}</td>
                    <td>${item.destino === 'Personal' ? (item.nombre_destino || 'Personal') : item.destino}</td>
                    <td>${item.solicitado_por || 'Sistema'}</td>
                    <td>
                        <button class="btn btn-sm btn-success" onclick="resolverMovimientoArma(${item.id_movimiento}, ${item.id_arma}, 'aprobar')">Aprobar</button>
                        <button class="btn btn-sm btn-outline-danger" onclick="resolverMovimientoArma(${item.id_movimiento}, ${item.id_arma}, 'rechazar')">Rechazar</button>
                    </td>
                </tr>`);
            });
            
            data.data.forEach(arma => {
                let claseEstado = '';
                if(arma.estado === 'En Armería') claseEstado = 'estado-armeria';
                if(arma.estado === 'Entregada') claseEstado = 'estado-entregada';
                if(arma.estado === 'Mantenimiento') claseEstado = 'estado-mantenimiento';
                if(arma.estado === 'Robada') claseEstado = 'estado-robada';
                if(arma.estado === 'Inactiva') claseEstado = 'estado-inactiva';

                const fila = `
                    <tr>
                        <td class="fw-bold">${arma.serie}</td>
                        <td>${arma.tipo_arma}</td>
                        <td>${arma.marca}</td>
                        <td>${arma.calibre}</td>
                        <td><span class="${claseEstado}">● ${arma.estado}</span></td>
                        <td>
                            <button onclick="editarArma(${arma.id_arma})" class="btn btn-sm btn-outline-primary py-0 px-2" title="Editar Arma">✏️</button>
                            <button onclick="darDeBajaArma(${arma.id_arma})" class="btn btn-sm btn-outline-danger py-0 px-2" title="Dar de baja">🗑️</button>
                        </td>
                    </tr>
                `;
                tbody.innerHTML += fila;
            });
        }
    });
}

async function moverArma() {
    const idArma = document.getElementById('movArma').value;
    const destino = document.getElementById('movDestino').value;
    const idUsuario = document.getElementById('movUsuario').value;
    const mensaje = document.getElementById('mensajeMovimiento');
    if (!idArma) {
        mensaje.textContent = 'Seleccione un arma.';
        return;
    }
    if (destino === 'Personal' && !idUsuario) {
        mensaje.textContent = 'Seleccione el custodio destino.';
        return;
    }
    try {
        const respuesta = await fetch('../api/armeria.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                accion: 'mover',
                id_arma: idArma,
                destino,
                id_usuario_destino: idUsuario,
                observaciones: document.getElementById('movObservaciones').value,
                solicitante: localStorage.getItem('usuarioLogueado') || 'Consola'
            })
        });
        const data = await respuesta.json();
        mensaje.textContent = data.mensaje || '';
        if (data.status === 'success') cargarArmeria();
    } catch (error) {
        mensaje.textContent = 'No se pudo registrar el movimiento.';
    }
}

async function resolverMovimientoArma(idMovimiento, idArma, accion) {
    const observaciones = accion === 'rechazar' ? prompt('Motivo del rechazo:') || '' : '';
    try {
        const respuesta = await fetch('../api/armeria.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                accion,
                id_movimiento: idMovimiento,
                id_arma: idArma,
                observaciones,
                solicitante: localStorage.getItem('usuarioLogueado') || 'Consola'
            })
        });
        const data = await respuesta.json();
        alert(data.mensaje || '');
        if (data.status === 'success') cargarArmeria();
    } catch (error) {
        alert('No se pudo resolver el movimiento.');
    }
}

function editarArma(id) {
    const arma = dataArmas.find(a => a.id_arma == id);
    if(arma) {
        document.getElementById('id_arma').value = arma.id_arma;
        document.getElementById('serie').value = arma.serie;
        document.getElementById('tipo').value = arma.tipo_arma;
        document.getElementById('marca').value = arma.marca;
        document.getElementById('calibre').value = arma.calibre;
        document.getElementById('estado').value = arma.estado;
        
        document.getElementById('divEstado').style.display = 'block'; // Mostramos el estado
        document.getElementById('btnGuardar').innerText = 'Actualizar Arma';
        document.getElementById('btnGuardar').classList.replace('btn-primary', 'btn-warning');
        document.getElementById('btnCancelar').style.display = 'block';
    }
}

function cancelarEdicion() {
    document.getElementById('formArmeria').reset();
    document.getElementById('id_arma').value = '';
    document.getElementById('divEstado').style.display = 'none';
    document.getElementById('btnGuardar').innerText = 'Registrar Arma';
    document.getElementById('btnGuardar').classList.replace('btn-warning', 'btn-primary');
    document.getElementById('btnCancelar').style.display = 'none';
}

function darDeBajaArma(id) {
    if(confirm("¿Estás seguro de dar de baja esta arma? Pasará a estado Inactiva.")) {
        fetch('../api/armeria.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_arma: id })
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                cargarArmeria();
            }
        });
    }
}
