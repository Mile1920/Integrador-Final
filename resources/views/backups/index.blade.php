@extends('layouts.app')
@section('title', 'Copias de Seguridad')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
                <div>
                    <h4 class="card-title"><i class="fas fa-database"></i> Copias de Seguridad</h4>
                    <p class="card-category">Administración de backups de la base de datos</p>
                </div>
                <div class="d-flex gap-2">
                    <button onclick="crearBackup(event)" class="btn btn-success btn-sm">
                        <i class="fas fa-plus-circle"></i> Backup Manual
                    </button>
                    <button onclick="actualizarLista(1)" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-sync-alt"></i> Refrescar
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="alert alert-info py-2">
                    <i class="fas fa-info-circle"></i>
                    Backup automático cada 48 horas (02:00). Se mantienen solo los 10 backups más recientes.
                </div>

                <div class="table-toolbar">
                    <div class="d-flex flex-wrap align-items-center" style="gap: 12px;">
                        <input type="text" id="backupSearch" class="form-control form-control-sm" placeholder="Buscar archivo..." style="width: 220px;">
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <label for="backupPerPage">Mostrar registros:</label>
                            <select id="backupPerPage" class="form-control form-control-sm">
                                <option value="10" selected>10</option>
                                <option value="12">12</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <label for="backupSort">Ordenar por:</label>
                            <select id="backupSort" class="form-control form-control-sm">
                                <option value="timestamp" selected>Fecha</option>
                                <option value="file">Archivo</option>
                                <option value="size">Tamaño</option>
                            </select>
                            <select id="backupDir" class="form-control form-control-sm">
                                <option value="desc" selected>Descendente</option>
                                <option value="asc">Ascendente</option>
                            </select>
                        </div>
                    </div>
                    <div id="backupsSummary" class="small text-muted font-weight-bold">Mostrando 0 de 0 registros</div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-actions-last" id="backupsTable">
                        <thead class="table-dark">
                            <tr>
                                <th><a href="#" class="sort-link" data-sort="file">Archivo <span class="sort-icon">&#8645;</span></a></th>
                                <th><a href="#" class="sort-link" data-sort="size">Tamaño <span class="sort-icon">&#8645;</span></a></th>
                                <th><a href="#" class="sort-link is-active" data-sort="timestamp">Fecha <span class="sort-icon">&#9660;</span></a></th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="backupsBody">
                            <tr><td colspan="4" class="text-center">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div id="backupsPagination" class="table-pagination-bar"></div>
            </div>
            <div class="card-footer">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let backupPage = 1;

function actualizarLista(page = 1) {
    backupPage = page;
    const tbody = document.getElementById('backupsBody');
    mostrarEstadoBackups(tbody, 'Cargando...');

    const params = new URLSearchParams({
        page: String(backupPage),
        per_page: document.getElementById('backupPerPage').value,
        sort: document.getElementById('backupSort').value,
        dir: document.getElementById('backupDir').value,
        q: document.getElementById('backupSearch').value.trim(),
    });

    fetch('{{ route("backup.list") }}?' + params.toString())
        .then(r => r.json())
        .then(data => {
            const p = data.pagination || { total: 0, from: 0, to: 0, current_page: 1, last_page: 1 };
            document.getElementById('backupsSummary').textContent = p.total > 0
                ? `Mostrando ${p.from}-${p.to} de ${p.total} copias`
                : 'Mostrando 0 de 0 copias';

            renderBackupsPagination(p);

            if (!data.success || !Array.isArray(data.backups) || !data.backups.length) {
                mostrarEstadoBackups(tbody, 'No hay backups disponibles', 'text-muted');
                return;
            }
            const fragment = document.createDocumentFragment();
            data.backups.forEach(function(backup) {
                const row = document.createElement('tr');
                const fileCell = document.createElement('td');
                const code = document.createElement('code');
                code.textContent = backup.file || '';
                fileCell.appendChild(code);
                row.appendChild(fileCell);
                [backup.size_formatted, backup.date].forEach(function(value) {
                    const cell = document.createElement('td');
                    cell.textContent = value || '—';
                    row.appendChild(cell);
                });
                const actions = document.createElement('td');
                actions.className = 'd-flex gap-1';
                const download = document.createElement('a');
                download.href = '{{ url('/api/backups/download') }}/' + encodeURIComponent(backup.file || '');
                download.className = 'btn btn-sm btn-primary';
                download.title = 'Descargar';
                const downloadIcon = document.createElement('i');
                downloadIcon.className = 'fas fa-download';
                download.appendChild(downloadIcon);
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-sm btn-danger';
                remove.title = 'Eliminar';
                const removeIcon = document.createElement('i');
                removeIcon.className = 'fas fa-trash';
                remove.appendChild(removeIcon);
                remove.addEventListener('click', () => eliminarBackup(backup.file || ''));
                actions.append(download, remove);
                row.appendChild(actions);
                fragment.appendChild(row);
            });
            tbody.replaceChildren(fragment);
        })
        .catch(() => {
            mostrarEstadoBackups(tbody, 'Error al cargar backups', 'text-danger');
        });
}

function renderBackupsPagination(p) {
    const container = document.getElementById('backupsPagination');
    if (!p || p.last_page <= 1) {
        container.innerHTML = `<div class="small text-muted">Mostrando ${p.from || 0}-${p.to || 0} de ${p.total || 0} copias | Página ${p.current_page || 1} de ${p.last_page || 1}</div>`;
        return;
    }
    let html = `<div class="small text-muted">Mostrando ${p.from}-${p.to} de ${p.total} copias | Página ${p.current_page} de ${p.last_page}</div><ul class="pagination mb-0">`;
    html += `<li class="page-item ${p.current_page <= 1 ? 'disabled' : ''}"><a class="page-link" href="#" onclick="if(${p.current_page}>1) actualizarLista(${p.current_page - 1}); return false;">&lsaquo; Anterior</a></li>`;
    for (let i = 1; i <= p.last_page; i++) {
        html += `<li class="page-item ${i === p.current_page ? 'active' : ''}"><a class="page-link" href="#" onclick="actualizarLista(${i}); return false;">${i}</a></li>`;
    }
    html += `<li class="page-item ${p.current_page >= p.last_page ? 'disabled' : ''}"><a class="page-link" href="#" onclick="if(${p.current_page}<${p.last_page}) actualizarLista(${p.current_page + 1}); return false;">Siguiente &rsaquo;</a></li></ul>`;
    container.innerHTML = html;
}

function mostrarEstadoBackups(tbody, mensaje, clase = '') {
    const row = document.createElement('tr');
    const cell = document.createElement('td');
    cell.colSpan = 4;
    cell.className = 'text-center ' + clase;
    cell.textContent = mensaje;
    row.appendChild(cell);
    tbody.replaceChildren(row);
}

function crearBackup(e) {
    const btn = e ? e.target.closest('button') : null;
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando...';
    }

    fetch('{{ route("backup.create") }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (window.showSuccess) window.showSuccess(data.message || 'Backup creado exitosamente');
                actualizarLista(1);
            } else {
                if (window.showError) window.showError('Error: ' + (data.message || 'desconocido'));
            }
        })
        .catch(() => { if (window.showError) window.showError('Error de red'); })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-plus-circle"></i> Backup Manual';
            }
        });
}

function eliminarBackup(filename) {
    if (!confirm('¿Eliminar backup ' + filename + '?')) return;

    fetch('{{ url("api/backups") }}/' + encodeURIComponent(filename), { method: 'DELETE', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                actualizarLista(backupPage);
            } else if (window.showError) {
                window.showError('Error: ' + (data.message || 'desconocido'));
            }
        })
        .catch(() => { if (window.showError) window.showError('Error de red'); });
}

document.getElementById('backupPerPage').addEventListener('change', () => actualizarLista(1));
document.getElementById('backupSort').addEventListener('change', () => actualizarLista(1));
document.getElementById('backupDir').addEventListener('change', () => actualizarLista(1));
document.getElementById('backupSearch').addEventListener('input', () => actualizarLista(1));
document.querySelectorAll('#backupsTable a.sort-link').forEach(link => {
    link.addEventListener('click', function (e) {
        e.preventDefault();
        const col = this.dataset.sort;
        const sortSel = document.getElementById('backupSort');
        const dirSel = document.getElementById('backupDir');
        if (sortSel.value === col) {
            dirSel.value = dirSel.value === 'asc' ? 'desc' : 'asc';
        } else {
            sortSel.value = col;
            dirSel.value = col === 'timestamp' ? 'desc' : 'asc';
        }
        actualizarLista(1);
    });
});

actualizarLista(1);
</script>
@endpush
@endsection
