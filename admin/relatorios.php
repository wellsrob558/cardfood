<?php
// admin/relatorios.php
require_once '../config/database.php';
require_once '../config/functions.php';

checkAdminLogin();

$database = new Database();
$db = $database->getConnection();

$tipo_relatorio = isset($_GET['tipo']) ? $_GET['tipo'] : 'cartoes';
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-d');
$formato = isset($_GET['formato']) ? $_GET['formato'] : 'html';

// Função para gerar relatório
function gerarRelatorio($db, $tipo, $data_inicio, $data_fim) {
    $dados = [];
    $titulo = '';
    
    switch($tipo) {
        case 'cartoes':
            $titulo = 'Relatório de Cartões Cadastrados';
            $stmt = $db->prepare("
                SELECT c.numero_cartao, u.nome_completo, u.cpf, c.status, c.creditos, c.created_at
                FROM cartoes c 
                JOIN usuarios u ON c.usuario_id = u.id
                WHERE DATE(c.created_at) BETWEEN ? AND ?
                ORDER BY c.created_at DESC
            ");
            $stmt->execute([$data_inicio, $data_fim]);
            $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;
            
        case 'creditos':
            $titulo = 'Relatório de Créditos por Data';
            $stmt = $db->prepare("
                SELECT c.data_operacao, cart.numero_cartao, u.nome_completo, c.valor, c.forma_pagamento, a.nome_completo as operador
                FROM creditos c 
                JOIN cartoes cart ON c.cartao_id = cart.id
                JOIN usuarios u ON cart.usuario_id = u.id
                JOIN admin_usuarios a ON c.operador_id = a.id
                WHERE DATE(c.data_operacao) BETWEEN ? AND ?
                ORDER BY c.data_operacao DESC
            ");
            $stmt->execute([$data_inicio, $data_fim]);
            $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;
            
        case 'debitos':
            $titulo = 'Relatório de Débitos por Data';
            $stmt = $db->prepare("
                SELECT d.data_operacao, cart.numero_cartao, u.nome_completo, d.valor, d.numero_pedido, a.nome_completo as operador
                FROM debitos d 
                JOIN cartoes cart ON d.cartao_id = cart.id
                JOIN usuarios u ON cart.usuario_id = u.id
                JOIN admin_usuarios a ON d.operador_id = a.id
                WHERE DATE(d.data_operacao) BETWEEN ? AND ?
                ORDER BY d.data_operacao DESC
            ");
            $stmt->execute([$data_inicio, $data_fim]);
            $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;
            
        case 'acessos_admin':
            $titulo = 'Relatório de Acessos Administrativos';
            $stmt = $db->prepare("
                SELECT l.data_acesso, a.nome_completo, a.login, l.ip_address
                FROM logs_acesso l 
                JOIN admin_usuarios a ON l.admin_id = a.id
                WHERE l.tipo_usuario = 'admin' AND DATE(l.data_acesso) BETWEEN ? AND ?
                ORDER BY l.data_acesso DESC
            ");
            $stmt->execute([$data_inicio, $data_fim]);
            $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;
            
        case 'acessos_usuario':
            $titulo = 'Relatório de Acessos de Usuários';
            $stmt = $db->prepare("
                SELECT l.data_acesso, u.nome_completo, u.email, l.ip_address
                FROM logs_acesso l 
                JOIN usuarios u ON l.usuario_id = u.id
                WHERE l.tipo_usuario = 'comum' AND DATE(l.data_acesso) BETWEEN ? AND ?
                ORDER BY l.data_acesso DESC
            ");
            $stmt->execute([$data_inicio, $data_fim]);
            $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;
    }
    
    return ['titulo' => $titulo, 'dados' => $dados];
}

// Gerar relatório se solicitado
$relatorio = null;
if (isset($_GET['gerar'])) {
    $relatorio = gerarRelatorio($db, $tipo_relatorio, $data_inicio, $data_fim);
    
    // Se formato for PDF, gerar PDF
    if ($formato == 'pdf') {
        $html = gerarHTMLRelatorio($relatorio, $tipo_relatorio, $data_inicio, $data_fim);
        
        // Aqui você pode usar uma biblioteca como DOMPDF ou TCPDF
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="relatorio_' . $tipo_relatorio . '_' . date('Y-m-d') . '.pdf"');
        
        // Por simplicidade, vou retornar HTML que pode ser convertido para PDF pelo navegador
        echo $html;
        exit;
    }
}

function gerarHTMLRelatorio($relatorio, $tipo, $data_inicio, $data_fim) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>' . $relatorio['titulo'] . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
            .info { margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; font-weight: bold; }
            .total { font-weight: bold; background-color: #e8f5e8; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>' . $relatorio['titulo'] . '</h1>
            <p>Período: ' . date('d/m/Y', strtotime($data_inicio)) . ' a ' . date('d/m/Y', strtotime($data_fim)) . '</p>
            <p>Gerado em: ' . date('d/m/Y H:i:s') . '</p>
        </div>';
        
    $html .= '<table>';
    
    if ($tipo == 'cartoes') {
        $html .= '<tr><th>Número Cartão</th><th>Usuário</th><th>CPF</th><th>Status</th><th>Créditos</th><th>Data Cadastro</th></tr>';
        foreach ($relatorio['dados'] as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $row['numero_cartao'] . '</td>';
            $html .= '<td>' . htmlspecialchars($row['nome_completo']) . '</td>';
            $html .= '<td>' . formatCPF($row['cpf']) . '</td>';
            $html .= '<td>' . ucfirst($row['status']) . '</td>';
            $html .= '<td>' . formatCurrency($row['creditos']) . '</td>';
            $html .= '<td>' . date('d/m/Y', strtotime($row['created_at'])) . '</td>';
            $html .= '</tr>';
        }
    } elseif ($tipo == 'creditos') {
        $html .= '<tr><th>Data/Hora</th><th>Cartão</th><th>Usuário</th><th>Valor</th><th>Forma Pagamento</th><th>Operador</th></tr>';
        $total = 0;
        foreach ($relatorio['dados'] as $row) {
            $html .= '<tr>';
            $html .= '<td>' . date('d/m/Y H:i', strtotime($row['data_operacao'])) . '</td>';
            $html .= '<td>' . $row['numero_cartao'] . '</td>';
            $html .= '<td>' . htmlspecialchars($row['nome_completo']) . '</td>';
            $html .= '<td>' . formatCurrency($row['valor']) . '</td>';
            $html .= '<td>' . $row['forma_pagamento'] . '</td>';
            $html .= '<td>' . htmlspecialchars($row['operador']) . '</td>';
            $html .= '</tr>';
            $total += $row['valor'];
        }
        $html .= '<tr class="total"><td colspan="3">TOTAL</td><td>' . formatCurrency($total) . '</td><td colspan="2"></td></tr>';
    } elseif ($tipo == 'debitos') {
        $html .= '<tr><th>Data/Hora</th><th>Cartão</th><th>Usuário</th><th>Valor</th><th>Nº Pedido</th><th>Operador</th></tr>';
        $total = 0;
        foreach ($relatorio['dados'] as $row) {
            $html .= '<tr>';
            $html .= '<td>' . date('d/m/Y H:i', strtotime($row['data_operacao'])) . '</td>';
            $html .= '<td>' . $row['numero_cartao'] . '</td>';
            $html .= '<td>' . htmlspecialchars($row['nome_completo']) . '</td>';
            $html .= '<td>' . formatCurrency($row['valor']) . '</td>';
            $html .= '<td>' . $row['numero_pedido'] . '</td>';
            $html .= '<td>' . htmlspecialchars($row['operador']) . '</td>';
            $html .= '</tr>';
            $total += $row['valor'];
        }
        $html .= '<tr class="total"><td colspan="3">TOTAL</td><td>' . formatCurrency($total) . '</td><td colspan="2"></td></tr>';
    } elseif ($tipo == 'acessos_admin') {
        $html .= '<tr><th>Data/Hora</th><th>Nome</th><th>Login</th><th>IP</th></tr>';
        foreach ($relatorio['dados'] as $row) {
            $html .= '<tr>';
            $html .= '<td>' . date('d/m/Y H:i:s', strtotime($row['data_acesso'])) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['nome_completo']) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['login']) . '</td>';
            $html .= '<td>' . $row['ip_address'] . '</td>';
            $html .= '</tr>';
        }
    } elseif ($tipo == 'acessos_usuario') {
        $html .= '<tr><th>Data/Hora</th><th>Nome</th><th>E-mail</th><th>IP</th></tr>';
        foreach ($relatorio['dados'] as $row) {
            $html .= '<tr>';
            $html .= '<td>' . date('d/m/Y H:i:s', strtotime($row['data_acesso'])) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['nome_completo']) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['email']) . '</td>';
            $html .= '<td>' . $row['ip_address'] . '</td>';
            $html .= '</tr>';
        }
    }
    
    $html .= '</table>';
    $html .= '<p style="margin-top: 30px; text-align: center; color: #666;">Total de registros: ' . count($relatorio['dados']) . '</p>';
    $html .= '</body></html>';
    
    return $html;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - Sistema Cantina</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-chart-bar"></i> Relatórios</h1>
        </div>
    </div>

    <nav class="nav">
        <div class="container">
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="usuarios.php"><i class="fas fa-users"></i> Usuários</a></li>
                <li><a href="cartoes.php"><i class="fas fa-credit-card"></i> Cartões</a></li>
                <li><a href="creditos.php"><i class="fas fa-plus-circle"></i> Créditos</a></li>
                <li><a href="debitos.php"><i class="fas fa-minus-circle"></i> Débitos</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-user-shield"></i> Administradores</a></li>
                <li><a href="solicitacoes.php"><i class="fas fa-bell"></i> Solicitações</a></li>
                <li><a href="relatorios.php" class="active"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h3>Gerar Relatórios</h3>
            </div>
            <div class="card-body">
                <form method="GET">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tipo de Relatório</label>
                            <select name="tipo" class="form-control" required>
                                <option value="cartoes" <?= $tipo_relatorio == 'cartoes' ? 'selected' : '' ?>>Cartões Cadastrados</option>
                                <option value="creditos" <?= $tipo_relatorio == 'creditos' ? 'selected' : '' ?>>Créditos por Data</option>
                                <option value="debitos" <?= $tipo_relatorio == 'debitos' ? 'selected' : '' ?>>Débitos por Data</option>
                                <option value="acessos_admin" <?= $tipo_relatorio == 'acessos_admin' ? 'selected' : '' ?>>Acessos Administrativos</option>
                                <option value="acessos_usuario" <?= $tipo_relatorio == 'acessos_usuario' ? 'selected' : '' ?>>Acessos de Usuários</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Data Início</label>
                            <input type="date" name="data_inicio" class="form-control" value="<?= $data_inicio ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Data Fim</label>
                            <input type="date" name="data_fim" class="form-control" value="<?= $data_fim ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <button type="submit" name="gerar" class="btn btn-success">
                                <i class="fas fa-chart-line"></i> Gerar Relatório
                            </button>
                            <button type="submit" name="gerar" value="1" onclick="this.form.formato.value='pdf'" class="btn btn-danger">
                                <i class="fas fa-file-pdf"></i> Gerar PDF
                            </button>
                            <input type="hidden" name="formato" value="html">
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($relatorio && $formato == 'html'): ?>
            <div class="card">
                <div class="card-header">
                    <h3><?= $relatorio['titulo'] ?></h3>
                    <div style="float: right;">
                        <button onclick="window.print()" class="btn btn-secondary">
                            <i class="fas fa-print"></i> Imprimir
                        </button>
                        <a href="?<?= http_build_query(['tipo' => $tipo_relatorio, 'data_inicio' => $data_inicio, 'data_fim' => $data_fim, 'gerar' => 1, 'formato' => 'pdf']) ?>" 
                           class="btn btn-danger" target="_blank">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Período:</strong> <?= date('d/m/Y', strtotime($data_inicio)) ?> a <?= date('d/m/Y', strtotime($data_fim)) ?><br>
                        <strong>Total de registros:</strong> <?= count($relatorio['dados']) ?>
                    </div>
                    
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <?php if ($tipo_relatorio == 'cartoes'): ?>
                                        <th>Número Cartão</th>
                                        <th>Usuário</th>
                                        <th>CPF</th>
                                        <th>Status</th>
                                        <th>Créditos</th>
                                        <th>Data Cadastro</th>
                                    <?php elseif ($tipo_relatorio == 'creditos'): ?>
                                        <th>Data/Hora</th>
                                        <th>Cartão</th>
                                        <th>Usuário</th>
                                        <th>Valor</th>
                                        <th>Forma Pagamento</th>
                                        <th>Operador</th>
                                    <?php elseif ($tipo_relatorio == 'debitos'): ?>
                                        <th>Data/Hora</th>
                                        <th>Cartão</th>
                                        <th>Usuário</th>
                                        <th>Valor</th>
                                        <th>Nº Pedido</th>
                                        <th>Operador</th>
                                    <?php elseif ($tipo_relatorio == 'acessos_admin'): ?>
                                        <th>Data/Hora</th>
                                        <th>Nome</th>
                                        <th>Login</th>
                                        <th>IP</th>
                                    <?php elseif ($tipo_relatorio == 'acessos_usuario'): ?>
                                        <th>Data/Hora</th>
                                        <th>Nome</th>
                                        <th>E-mail</th>
                                        <th>IP</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($relatorio['dados'])): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: #666;">
                                            Nenhum registro encontrado no período selecionado
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php 
                                    $total_valor = 0;
                                    foreach ($relatorio['dados'] as $row): 
                                    ?>
                                        <tr>
                                            <?php if ($tipo_relatorio == 'cartoes'): ?>
                                                <td><strong><?= $row['numero_cartao'] ?></strong></td>
                                                <td><?= htmlspecialchars($row['nome_completo']) ?></td>
                                                <td><?= formatCPF($row['cpf']) ?></td>
                                                <td>
                                                    <span class="badge badge-<?= $row['status'] == 'ativo' ? 'success' : 'danger' ?>">
                                                        <?= ucfirst($row['status']) ?>
                                                    </span>
                                                </td>
                                                <td><?= formatCurrency($row['creditos']) ?></td>
                                                <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                                            <?php elseif ($tipo_relatorio == 'creditos'): ?>
                                                <td><?= date('d/m/Y H:i', strtotime($row['data_operacao'])) ?></td>
                                                <td><?= $row['numero_cartao'] ?></td>
                                                <td><?= htmlspecialchars($row['nome_completo']) ?></td>
                                                <td><strong><?= formatCurrency($row['valor']) ?></strong></td>
                                                <td><?= $row['forma_pagamento'] ?></td>
                                                <td><?= htmlspecialchars($row['operador']) ?></td>
                                                <?php $total_valor += $row['valor']; ?>
                                            <?php elseif ($tipo_relatorio == 'debitos'): ?>
                                                <td><?= date('d/m/Y H:i', strtotime($row['data_operacao'])) ?></td>
                                                <td><?= $row['numero_cartao'] ?></td>
                                                <td><?= htmlspecialchars($row['nome_completo']) ?></td>
                                                <td><strong><?= formatCurrency($row['valor']) ?></strong></td>
                                                <td><?= htmlspecialchars($row['numero_pedido']) ?></td>
                                                <td><?= htmlspecialchars($row['operador']) ?></td>
                                                <?php $total_valor += $row['valor']; ?>
                                            <?php elseif ($tipo_relatorio == 'acessos_admin'): ?>
                                                <td><?= date('d/m/Y H:i:s', strtotime($row['data_acesso'])) ?></td>
                                                <td><?= htmlspecialchars($row['nome_completo']) ?></td>
                                                <td><?= htmlspecialchars($row['login']) ?></td>
                                                <td><?= $row['ip_address'] ?></td>
                                            <?php elseif ($tipo_relatorio == 'acessos_usuario'): ?>
                                                <td><?= date('d/m/Y H:i:s', strtotime($row['data_acesso'])) ?></td>
                                                <td><?= htmlspecialchars($row['nome_completo']) ?></td>
                                                <td><?= htmlspecialchars($row['email']) ?></td>
                                                <td><?= $row['ip_address'] ?></td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (($tipo_relatorio == 'creditos' || $tipo_relatorio == 'debitos') && $total_valor > 0): ?>
                                        <tr style="background-color: #e8f5e8; font-weight: bold;">
                                            <td colspan="3"><strong>TOTAL GERAL</strong></td>
                                            <td><strong><?= formatCurrency($total_valor) ?></strong></td>
                                            <td colspan="2"></td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <style>
        @media print {
            .no-print, .nav, .card-header .btn, .alert { display: none; }
            .card { box-shadow: none; border: none; }
        }
    </style>
</body>
</html>