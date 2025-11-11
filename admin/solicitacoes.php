<?php
// admin/solicitacoes.php
require_once '../config/database.php';
require_once '../config/functions.php';

checkAdminLogin();

$database = new Database();
$db = $database->getConnection();

$message = '';

// Aprovar solicitação
if (isset($_GET['aprovar'])) {
    $id = $_GET['aprovar'];
    try {
        $db->beginTransaction();
        
        // Buscar dados da solicitação
        $stmt = $db->prepare("
            SELECT s.*, cart.creditos, cart.id as cartao_id 
            FROM solicitacoes_credito s 
            JOIN cartoes cart ON s.cartao_id = cart.id 
            WHERE s.id = ? AND s.status = 'pendente'
        ");
        $stmt->execute([$id]);
        $solicitacao = $stmt->fetch();
        
        if ($solicitacao) {
            // Atualizar status da solicitação
            $stmt = $db->prepare("UPDATE solicitacoes_credito SET status = 'aprovada', data_resposta = NOW(), admin_id = ? WHERE id = ?");
            $stmt->execute([$_SESSION['admin_id'], $id]);
            
            // Adicionar crédito automaticamente
            $stmt = $db->prepare("INSERT INTO creditos (cartao_id, valor, forma_pagamento, operador_id) VALUES (?, ?, 'Solicitação Aprovada', ?)");
            $stmt->execute([$solicitacao['cartao_id'], $solicitacao['valor_solicitado'], $_SESSION['admin_id']]);
            
            // Atualizar saldo do cartão
            $novo_saldo = $solicitacao['creditos'] + $solicitacao['valor_solicitado'];
            $stmt = $db->prepare("UPDATE cartoes SET creditos = ? WHERE id = ?");
            $stmt->execute([$novo_saldo, $solicitacao['cartao_id']]);
            
            $message = 'Solicitação aprovada e crédito adicionado com sucesso!';
        }
        
        $db->commit();
    } catch(Exception $e) {
        $db->rollBack();
        $message = 'Erro ao aprovar solicitação: ' . $e->getMessage();
    }
}

// Rejeitar solicitação
if (isset($_GET['rejeitar'])) {
    $id = $_GET['rejeitar'];
    try {
        $stmt = $db->prepare("UPDATE solicitacoes_credito SET status = 'rejeitada', data_resposta = NOW(), admin_id = ? WHERE id = ? AND status = 'pendente'");
        $stmt->execute([$_SESSION['admin_id'], $id]);
        $message = 'Solicitação rejeitada com sucesso!';
    } catch(Exception $e) {
        $message = 'Erro ao rejeitar solicitação: ' . $e->getMessage();
    }
}

// Filtros
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'pendente';
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : '';
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : '';

// Buscar solicitações
$sql = "SELECT s.*, u.nome_completo, cart.numero_cartao, a.nome_completo as admin_nome
        FROM solicitacoes_credito s 
        JOIN usuarios u ON s.usuario_id = u.id
        JOIN cartoes cart ON s.cartao_id = cart.id
        LEFT JOIN admin_usuarios a ON s.admin_id = a.id
        WHERE s.status = ?";
$params = [$status_filter];

if ($data_inicio) {
    $sql .= " AND DATE(s.data_solicitacao) >= ?";
    $params[] = $data_inicio;
}

if ($data_fim) {
    $sql .= " AND DATE(s.data_solicitacao) <= ?";
    $params[] = $data_fim;
}

$sql .= " ORDER BY s.data_solicitacao DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$solicitacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Contar solicitações pendentes para o badge
$stmt = $db->query("SELECT COUNT(*) as total FROM solicitacoes_credito WHERE status = 'pendente'");
$pendentes = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitações de Crédito - Sistema Cantina</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-bell"></i> Solicitações de Crédito</h1>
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
                <li><a href="solicitacoes.php" class="active"><i class="fas fa-bell"></i> Solicitações 
                    <?php if ($pendentes > 0): ?>
                        <span class="badge badge-danger"><?= $pendentes ?></span>
                    <?php endif; ?>
                </a></li>
                <li><a href="relatorios.php"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?= strpos($message, 'Erro') !== false ? 'danger' : 'success' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Gerenciar Solicitações</h3>
            </div>
            <div class="card-body">
                <!-- Filtros -->
                <form method="GET" class="card" style="margin-bottom: 20px;">
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="pendente" <?= $status_filter == 'pendente' ? 'selected' : '' ?>>Pendentes</option>
                                    <option value="aprovada" <?= $status_filter == 'aprovada' ? 'selected' : '' ?>>Aprovadas</option>
                                    <option value="rejeitada" <?= $status_filter == 'rejeitada' ? 'selected' : '' ?>>Rejeitadas</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Data início</label>
                                <input type="date" name="data_inicio" class="form-control" 
                                       value="<?= htmlspecialchars($data_inicio) ?>">
                            </div>
                            <div class="form-group">
                                <label>Data fim</label>
                                <input type="date" name="data_fim" class="form-control" 
                                       value="<?= htmlspecialchars($data_fim) ?>">
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn"><i class="fas fa-search"></i> Filtrar</button>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- Lista de solicitações -->
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Data/Hora</th>
                                <th>Usuário</th>
                                <th>Cartão</th>
                                <th>Valor</th>
                                <th>Status</th>
                                <?php if ($status_filter != 'pendente'): ?>
                                    <th>Respondido por</th>
                                    <th>Data Resposta</th>
                                <?php endif; ?>
                                <?php if ($status_filter == 'pendente'): ?>
                                    <th>Ações</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($solicitacoes)): ?>
                                <tr>
                                    <td colspan="<?= $status_filter == 'pendente' ? '6' : '7' ?>" style="text-align: center; color: #666;">
                                        Nenhuma solicitação encontrada
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($solicitacoes as $s): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($s['data_solicitacao'])) ?></td>
                                        <td><?= htmlspecialchars($s['nome_completo']) ?></td>
                                        <td><?= $s['numero_cartao'] ?></td>
                                        <td><strong><?= formatCurrency($s['valor_solicitado']) ?></strong></td>
                                        <td>
                                            <?php
                                            $badge_class = '';
                                            $icon = '';
                                            switch($s['status']) {
                                                case 'pendente':
                                                    $badge_class = 'badge-warning';
                                                    $icon = 'fas fa-clock';
                                                    break;
                                                case 'aprovada':
                                                    $badge_class = 'badge-success';
                                                    $icon = 'fas fa-check';
                                                    break;
                                                case 'rejeitada':
                                                    $badge_class = 'badge-danger';
                                                    $icon = 'fas fa-times';
                                                    break;
                                            }
                                            ?>
                                            <span class="badge <?= $badge_class ?>">
                                                <i class="<?= $icon ?>"></i> <?= ucfirst($s['status']) ?>
                                            </span>
                                        </td>
                                        <?php if ($status_filter != 'pendente'): ?>
                                            <td><?= $s['admin_nome'] ? htmlspecialchars($s['admin_nome']) : '-' ?></td>
                                            <td><?= $s['data_resposta'] ? date('d/m/Y H:i', strtotime($s['data_resposta'])) : '-' ?></td>
                                        <?php endif; ?>
                                        <?php if ($status_filter == 'pendente'): ?>
                                            <td>
                                                <a href="?aprovar=<?= $s['id'] ?>" class="btn btn-success" 
                                                   onclick="return confirm('Confirma a aprovação desta solicitação? O crédito será adicionado automaticamente.')">
                                                    <i class="fas fa-check"></i> Aprovar
                                                </a>
                                                <a href="?rejeitar=<?= $s['id'] ?>" class="btn btn-danger" 
                                                   onclick="return confirm('Confirma a rejeição desta solicitação?')">
                                                    <i class="fas fa-times"></i> Rejeitar
                                                </a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Notificação automática -->
    <?php if ($pendentes > 0 && $status_filter == 'pendente'): ?>
        <script>
            // Auto-refresh a cada 30 segundos se há solicitações pendentes
            setTimeout(function() {
                location.reload();
            }, 30000);
        </script>
    <?php endif; ?>
</body>
</html>