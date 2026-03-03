document.addEventListener('DOMContentLoaded', () => {
    // Verificar autenticación
    if (!auth.checkAuth('admin')) return;

    // Mostrar nombre del admin
    document.getElementById('adminName').textContent = `Hola, ${auth.getName()}`;

    // Cargar usuarios pendientes inicialmente
    loadPendingUsers();

    // Evento de actualización
    document.getElementById('refreshBtn').addEventListener('click', loadPendingUsers);
});

const alertBox = document.getElementById('alert');
const pendingList = document.getElementById('pendingList');

function showAlert(msg, type = 'error') {
    alertBox.textContent = msg;
    alertBox.className = `alert alert-${type}`;
    alertBox.style.display = 'block';

    // Ocultar automáticamente después de 5 segundos
    setTimeout(() => {
        alertBox.style.display = 'none';
    }, 5000);
}

async function loadPendingUsers() {
    pendingList.innerHTML = '<tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 2rem;">Cargando usuarios...</td></tr>';

    const result = await api.get('/services/admin/list_pending_users.php');

    if (result.success) {
        renderUsers(result.data);
    } else {
        showAlert(result.message);
        pendingList.innerHTML = `<tr><td colspan="5" style="text-align: center; color: var(--error); padding: 2rem;">${result.message}</td></tr>`;
    }
}

function renderUsers(users) {
    if (!users || users.length === 0) {
        pendingList.innerHTML = '<tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 2rem;">No hay trazadores pendientes de aprobación.</td></tr>';
        return;
    }

    pendingList.innerHTML = '';
    users.forEach(user => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${user.id}</td>
            <td><span style="font-weight: 500;">${user.nombre}</span></td>
            <td>${user.correo}</td>
            <td style="color: var(--text-muted);">${user.created_at || 'N/A'}</td>
            <td style="text-align: right;">
                <button onclick="approveUser(${user.id})" class="btn-sm" style="background: var(--success);">Aprobar</button>
            </td>
        `;
        pendingList.appendChild(tr);
    });

    // Initialize icons for the new rows
    if (window.lucide) lucide.createIcons();
}

async function approveUser(userId) {
    if (!confirm('¿Estás seguro de que deseas aprobar a este usuario?')) return;

    const btn = event.target;
    const originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = '...';

    const result = await api.put('/services/admin/approve_user.php', { usuario_id: userId });

    if (result.success) {
        showAlert(`Usuario aprobado correctamente.`, 'success');
        loadPendingUsers();
    } else {
        showAlert(result.message);
        btn.disabled = false;
        btn.textContent = originalText;
    }
}
