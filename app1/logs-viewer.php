<?php
session_start();
require_once "conexion.php";

// Verificar que el usuario está autenticado
if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit();
}

// Verificar que es administrador
if ($_SESSION["usuario"] !== "admin") {
    header("Location: dashboard.php?error=acceso_denegado");
    exit();
}

// MANEJO DE EXPORTACIÓN CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filtros_export = [
        'usuario' => isset($_GET['usuario']) ? trim($_GET['usuario']) : '',
        'fecha' => isset($_GET['fecha']) ? trim($_GET['fecha']) : '',
        'ip' => isset($_GET['ip']) ? trim($_GET['ip']) : '',
        'modulo' => isset($_GET['modulo']) ? trim($_GET['modulo']) : '',
        'accion' => isset($_GET['accion']) ? trim($_GET['accion']) : '',
        'resultado' => isset($_GET['resultado']) ? trim($_GET['resultado']) : '',
        'busca' => isset($_GET['busca']) ? trim($_GET['busca']) : ''
    ];

    $where = "WHERE 1=1";
    $params = [];
    $types = "";

    if (!empty($filtros_export['usuario'])) {
        $where .= " AND usuario LIKE ?";
        $params[] = '%' . $filtros_export['usuario'] . '%';
        $types .= 's';
    }
    if (!empty($filtros_export['fecha'])) {
        $where .= " AND DATE(fecha_hora) = ?";
        $params[] = $filtros_export['fecha'];
        $types .= 's';
    }
    if (!empty($filtros_export['ip'])) {
        $where .= " AND direccion_ip = ?";
        $params[] = $filtros_export['ip'];
        $types .= 's';
    }
    if (!empty($filtros_export['modulo'])) {
        $where .= " AND modulo = ?";
        $params[] = $filtros_export['modulo'];
        $types .= 's';
    }
    if (!empty($filtros_export['accion'])) {
        $where .= " AND accion = ?";
        $params[] = $filtros_export['accion'];
        $types .= 's';
    }
    if (!empty($filtros_export['resultado'])) {
        $where .= " AND resultado = ?";
        $params[] = $filtros_export['resultado'];
        $types .= 's';
    }
    if (!empty($filtros_export['busca'])) {
        $where .= " AND (descripcion LIKE ? OR datos_relevantes LIKE ?)";
        $params[] = '%' . $filtros_export['busca'] . '%';
        $params[] = '%' . $filtros_export['busca'] . '%';
        $types .= 'ss';
    }

    $query = "SELECT * FROM auditoria $where ORDER BY fecha_hora DESC";
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $registros = $result->fetch_all(MYSQLI_ASSOC);

    // Generar CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="auditoria_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Encabezados
    fputcsv($output, [
        'ID',
        'Fecha/Hora',
        'Usuario',
        'Sesión ID',
        'Dirección IP',
        'User Agent',
        'Módulo',
        'Acción',
        'Resultado',
        'Descripción',
        'Tipo Evento',
        'ID Registro Afectado'
    ], ',');
    
    // Datos
    foreach ($registros as $evento) {
        fputcsv($output, [
            $evento['id'],
            $evento['fecha_hora'],
            $evento['usuario'] ?? '-',
            $evento['id_sesion'],
            $evento['direccion_ip'],
            $evento['user_agent'],
            $evento['modulo'],
            $evento['accion'],
            $evento['resultado'],
            $evento['descripcion'],
            $evento['tipo_evento'],
            $evento['id_registro_afectado'] ?? '-'
        ], ',');
    }
    
    fclose($output);
    exit();
}

// Inicializar filtros
$filtros = [
    'usuario' => isset($_GET['usuario']) ? trim($_GET['usuario']) : '',
    'fecha' => isset($_GET['fecha']) ? trim($_GET['fecha']) : '',
    'ip' => isset($_GET['ip']) ? trim($_GET['ip']) : '',
    'modulo' => isset($_GET['modulo']) ? trim($_GET['modulo']) : '',
    'accion' => isset($_GET['accion']) ? trim($_GET['accion']) : '',
    'resultado' => isset($_GET['resultado']) ? trim($_GET['resultado']) : '',
    'busca' => isset($_GET['busca']) ? trim($_GET['busca']) : '',
    'pagina' => isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1
];

$por_pagina = 20;
$offset = ($filtros['pagina'] - 1) * $por_pagina;

// Construir query
$where = "WHERE 1=1";
$params = [];
$types = "";

if (!empty($filtros['usuario'])) {
    $where .= " AND usuario LIKE ?";
    $params[] = '%' . $filtros['usuario'] . '%';
    $types .= 's';
}

if (!empty($filtros['fecha'])) {
    $where .= " AND DATE(fecha_hora) = ?";
    $params[] = $filtros['fecha'];
    $types .= 's';
}

if (!empty($filtros['ip'])) {
    $where .= " AND direccion_ip = ?";
    $params[] = $filtros['ip'];
    $types .= 's';
}

if (!empty($filtros['modulo'])) {
    $where .= " AND modulo = ?";
    $params[] = $filtros['modulo'];
    $types .= 's';
}

if (!empty($filtros['accion'])) {
    $where .= " AND accion = ?";
    $params[] = $filtros['accion'];
    $types .= 's';
}

if (!empty($filtros['resultado'])) {
    $where .= " AND resultado = ?";
    $params[] = $filtros['resultado'];
    $types .= 's';
}

if (!empty($filtros['busca'])) {
    $where .= " AND (descripcion LIKE ? OR datos_relevantes LIKE ?)";
    $params[] = '%' . $filtros['busca'] . '%';
    $params[] = '%' . $filtros['busca'] . '%';
    $types .= 'ss';
}

// Contar total
$count_query = "SELECT COUNT(*) as total FROM auditoria $where";
$stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$count_result = $stmt->get_result();
$total_registros = $count_result->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $por_pagina);

// Obtener registros
$query = "SELECT * FROM auditoria $where ORDER BY fecha_hora DESC LIMIT ? OFFSET ?";
$params[] = $por_pagina;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$registros = $result->fetch_all(MYSQLI_ASSOC);

// Obtener valores únicos para filtros
$usuarios_query = "SELECT DISTINCT usuario FROM auditoria WHERE usuario IS NOT NULL ORDER BY usuario";
$usuarios_result = $conn->query($usuarios_query);
$usuarios_list = $usuarios_result->fetch_all(MYSQLI_ASSOC);

$modulos_query = "SELECT DISTINCT modulo FROM auditoria ORDER BY modulo";
$modulos_result = $conn->query($modulos_query);
$modulos_list = $modulos_result->fetch_all(MYSQLI_ASSOC);

$acciones_query = "SELECT DISTINCT accion FROM auditoria ORDER BY accion";
$acciones_result = $conn->query($acciones_query);
$acciones_list = $acciones_result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoría - Sistema Bancario</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f7fb;
            color: #1b2a41;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        header {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        h1 {
            margin: 0 0 10px;
            font-size: 1.8rem;
        }

        .header-info {
            font-size: 0.9rem;
            color: #5f6c80;
        }

        .filtros {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .filtros h2 {
            margin-top: 0;
            font-size: 1rem;
            color: #0f766e;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 12px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        label {
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 4px;
            color: #1b2a41;
        }

        input, select {
            padding: 8px;
            border: 1px solid #d9e2ec;
            border-radius: 6px;
            font-size: 0.9rem;
            outline: none;
            transition: border-color 0.2s;
        }

        input:focus, select:focus {
            border-color: #0f766e;
        }

        .button-group {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        button {
            padding: 8px 16px;
            background: #0f766e;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: background 0.2s;
        }

        button:hover {
            background: #115e59;
        }

        button.secondary {
            background: #6b7280;
        }

        button.secondary:hover {
            background: #4b5563;
        }

        button.danger {
            background: #dc2626;
        }

        button.danger:hover {
            background: #b91c1c;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: #fff;
            padding: 16px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #0f766e;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #5f6c80;
            margin-top: 4px;
        }

        .table-container {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f0f9ff;
            border-bottom: 2px solid #d9e2ec;
        }

        th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            font-size: 0.85rem;
            color: #0c4a6e;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.9rem;
        }

        tbody tr:hover {
            background: #f9fafb;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge.exitoso {
            background: #dcfce7;
            color: #166534;
        }

        .badge.fallido {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge.login {
            background: #dbeafe;
            color: #0c4a6e;
        }

        .badge.usuarios {
            background: #fcd34d;
            color: #78350f;
        }

        .badge.transferencias {
            background: #d8b4fe;
            color: #581c87;
        }

        .ip-badge {
            font-family: monospace;
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 3px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 20px;
        }

        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #d9e2ec;
            border-radius: 6px;
            text-decoration: none;
            color: #0f766e;
            cursor: pointer;
        }

        .pagination .active {
            background: #0f766e;
            color: #fff;
        }

        .pagination a:hover {
            background: #f0f9ff;
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #5f6c80;
        }

        .export-buttons {
            display: flex;
            gap: 8px;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            width: 90%;
        }

        .modal-close {
            cursor: pointer;
            float: right;
            font-size: 1.5rem;
            color: #6b7280;
        }

        .modal-close:hover {
            color: #1b2a41;
        }

        .detail-row {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .detail-label {
            font-weight: 600;
            color: #1b2a41;
        }

        .detail-value {
            color: #5f6c80;
            word-break: break-all;
        }

        .json-value {
            background: #f3f4f6;
            padding: 8px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.85rem;
            overflow-x: auto;
        }

        .nav-link {
            display: inline-block;
            margin-bottom: 20px;
            padding: 8px 16px;
            background: #0f766e;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
        }

        .nav-link:hover {
            background: #115e59;
        }
    </style>
</head>
<body>

<div class="container">
    <a href="dashboard.php" class="nav-link">← Volver al Dashboard</a>

    <header>
        <h1>📊 Registro de Auditoría</h1>
        <div class="header-info">
            Usuario autenticado: <strong><?php echo htmlspecialchars($_SESSION["usuario"]); ?></strong>
            | Total de eventos: <strong><?php echo number_format($total_registros); ?></strong>
        </div>
    </header>

    <!-- Estadísticas -->
    <div class="stats">
        <?php
        $eventos_exitosos = $conn->query("SELECT COUNT(*) as cnt FROM auditoria WHERE resultado = 'exitoso'")->fetch_assoc()['cnt'];
        $eventos_fallidos = $conn->query("SELECT COUNT(*) as cnt FROM auditoria WHERE resultado = 'fallido'")->fetch_assoc()['cnt'];
        $eventos_login = $conn->query("SELECT COUNT(*) as cnt FROM auditoria WHERE modulo = 'login'")->fetch_assoc()['cnt'];
        $usuarios_unicos = $conn->query("SELECT COUNT(DISTINCT usuario) as cnt FROM auditoria")->fetch_assoc()['cnt'];
        ?>
        <div class="stat-card">
            <div class="stat-number"><?php echo $eventos_exitosos; ?></div>
            <div class="stat-label">✅ Operaciones Exitosas</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $eventos_fallidos; ?></div>
            <div class="stat-label">❌ Operaciones Fallidas</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $eventos_login; ?></div>
            <div class="stat-label">🔓 Eventos de Login</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $usuarios_unicos; ?></div>
            <div class="stat-label">👥 Usuarios Únicos</div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filtros">
        <h2>🔍 Filtrar Eventos</h2>
        <form method="GET">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="usuario">Usuario</label>
                    <select name="usuario" id="usuario">
                        <option value="">-- Todos --</option>
                        <?php foreach ($usuarios_list as $u): ?>
                            <option value="<?php echo htmlspecialchars($u['usuario']); ?>" <?php echo $filtros['usuario'] === $u['usuario'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['usuario']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="fecha">Fecha</label>
                    <input type="date" name="fecha" id="fecha" value="<?php echo htmlspecialchars($filtros['fecha']); ?>">
                </div>

                <div class="filter-group">
                    <label for="ip">Dirección IP</label>
                    <input type="text" name="ip" id="ip" placeholder="ej: 192.168.1.1" value="<?php echo htmlspecialchars($filtros['ip']); ?>">
                </div>

                <div class="filter-group">
                    <label for="modulo">Módulo</label>
                    <select name="modulo" id="modulo">
                        <option value="">-- Todos --</option>
                        <?php foreach ($modulos_list as $m): ?>
                            <option value="<?php echo htmlspecialchars($m['modulo']); ?>" <?php echo $filtros['modulo'] === $m['modulo'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($m['modulo']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="accion">Acción</label>
                    <select name="accion" id="accion">
                        <option value="">-- Todos --</option>
                        <?php foreach ($acciones_list as $a): ?>
                            <option value="<?php echo htmlspecialchars($a['accion']); ?>" <?php echo $filtros['accion'] === $a['accion'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($a['accion']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="resultado">Resultado</label>
                    <select name="resultado" id="resultado">
                        <option value="">-- Todos --</option>
                        <option value="exitoso" <?php echo $filtros['resultado'] === 'exitoso' ? 'selected' : ''; ?>>✅ Exitoso</option>
                        <option value="fallido" <?php echo $filtros['resultado'] === 'fallido' ? 'selected' : ''; ?>>❌ Fallido</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="busca">Búsqueda de Texto</label>
                    <input type="text" name="busca" id="busca" placeholder="Buscar en descripción..." value="<?php echo htmlspecialchars($filtros['busca']); ?>">
                </div>
            </div>

            <div class="button-group">
                <button type="submit">🔍 Filtrar</button>
                <button type="reset" class="secondary" onclick="window.location.href='logs-viewer.php';">🔄 Limpiar Filtros</button>
                <button type="button" class="secondary" onclick="exportarCSV();">📥 Exportar CSV</button>
            </div>
        </form>
    </div>

    <!-- Tabla de registros -->
    <div class="table-container">
        <?php if (count($registros) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Fecha/Hora</th>
                        <th>Usuario</th>
                        <th>Módulo</th>
                        <th>Acción</th>
                        <th>Resultado</th>
                        <th>IP</th>
                        <th>Descripción</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $evento): ?>
                        <tr>
                            <td><?php echo htmlspecialchars(substr($evento['fecha_hora'], 0, 19)); ?></td>
                            <td><?php echo htmlspecialchars($evento['usuario'] ?? '-'); ?></td>
                            <td><span class="badge <?php echo htmlspecialchars($evento['modulo']); ?>"><?php echo htmlspecialchars($evento['modulo']); ?></span></td>
                            <td><?php echo htmlspecialchars($evento['accion']); ?></td>
                            <td>
                                <span class="badge <?php echo htmlspecialchars($evento['resultado']); ?>">
                                    <?php echo $evento['resultado'] === 'exitoso' ? '✅' : '❌'; ?> 
                                    <?php echo htmlspecialchars(ucfirst($evento['resultado'])); ?>
                                </span>
                            </td>
                            <td><span class="ip-badge"><?php echo htmlspecialchars($evento['direccion_ip']); ?></span></td>
                            <td><?php echo htmlspecialchars(substr($evento['descripcion'], 0, 50)); ?></td>
                            <td>
                                <button type="button" class="secondary" onclick="verDetalles(<?php echo htmlspecialchars(json_encode($evento)); ?>);">Ver Detalles</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Paginación -->
            <?php if ($total_paginas > 1): ?>
                <div class="pagination">
                    <?php if ($filtros['pagina'] > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($filtros, ['pagina' => 1])); ?>">« Primera</a>
                        <a href="?<?php echo http_build_query(array_merge($filtros, ['pagina' => $filtros['pagina'] - 1])); ?>">‹ Anterior</a>
                    <?php endif; ?>

                    <?php for ($i = max(1, $filtros['pagina'] - 2); $i <= min($total_paginas, $filtros['pagina'] + 2); $i++): ?>
                        <?php if ($i === $filtros['pagina']): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?<?php echo http_build_query(array_merge($filtros, ['pagina' => $i])); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($filtros['pagina'] < $total_paginas): ?>
                        <a href="?<?php echo http_build_query(array_merge($filtros, ['pagina' => $filtros['pagina'] + 1])); ?>">Siguiente ›</a>
                        <a href="?<?php echo http_build_query(array_merge($filtros, ['pagina' => $total_paginas])); ?>">Última »</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-data">
                <p>No se encontraron eventos que coincidan con los filtros aplicados.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal para detalles -->
<div id="detallesModal" class="modal">
    <div class="modal-content">
        <span class="modal-close" onclick="cerrarModal();">&times;</span>
        <h2>Detalles del Evento</h2>
        <div id="detallesContent"></div>
    </div>
</div>

<script>
function verDetalles(evento) {
    const html = `
        <div class="detail-row">
            <div class="detail-label">ID</div>
            <div class="detail-value">${evento.id}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Fecha/Hora</div>
            <div class="detail-value">${evento.fecha_hora}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Usuario</div>
            <div class="detail-value">${evento.usuario || '-'}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Sesión ID</div>
            <div class="detail-value" style="font-family: monospace; font-size: 0.8rem;">${evento.id_sesion}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Dirección IP</div>
            <div class="detail-value">${evento.direccion_ip}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">User Agent</div>
            <div class="detail-value" style="font-size: 0.8rem; word-break: break-word;">${evento.user_agent}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Módulo</div>
            <div class="detail-value">${evento.modulo}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Acción</div>
            <div class="detail-value">${evento.accion}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Resultado</div>
            <div class="detail-value">${evento.resultado === 'exitoso' ? '✅ Exitoso' : '❌ Fallido'}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Tipo Evento</div>
            <div class="detail-value">${evento.tipo_evento}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Descripción</div>
            <div class="detail-value">${evento.descripcion}</div>
        </div>
        ${evento.datos_relevantes ? `
            <div class="detail-row">
                <div class="detail-label">Datos Relevantes</div>
                <div class="detail-value json-value">${JSON.stringify(JSON.parse(evento.datos_relevantes), null, 2)}</div>
            </div>
        ` : ''}
        ${evento.id_registro_afectado ? `
            <div class="detail-row">
                <div class="detail-label">ID Registro Afectado</div>
                <div class="detail-value">${evento.id_registro_afectado}</div>
            </div>
        ` : ''}
    `;
    
    document.getElementById('detallesContent').innerHTML = html;
    document.getElementById('detallesModal').classList.add('active');
}

function cerrarModal() {
    document.getElementById('detallesModal').classList.remove('active');
}

function exportarCSV() {
    const form = document.querySelector('form');
    const formData = new FormData(form);
    
    // Construir URL con parámetros
    const params = new URLSearchParams(formData);
    params.set('export', 'csv');
    
    // Descargar el archivo CSV
    window.location.href = window.location.pathname + '?' + params.toString();
}

window.onclick = function(event) {
    const modal = document.getElementById('detallesModal');
    if (event.target === modal) {
        cerrarModal();
    }
}
</script>

</body>
</html>
