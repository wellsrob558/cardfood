<?php
// admin/dashboard.php
require_once '../config/database.php';
require_once '../config/functions.php';

checkAdminLogin();

$database = new Database();
$db = $database->getConnection();

// Estatísticas do dashboard
$stats = [];

// Total de usuários
$stmt = $db->query("SELECT COUNT(*) as total FROM usuarios");
$stats['usuarios'] = $stmt->fetch()['total'];

// Total de cartões ativos
$stmt = $db->query("SELECT COUNT(*) as total FROM cartoes WHERE status = 'ativo'");
$stats['cartoes_ativos'] = $stmt->fetch()['total'];

// Total de créditos hoje
$stmt = $db->query("SELECT COALESCE(SUM(valor), 0) as total FROM creditos WHERE DATE(data_operacao) = CURDATE()");
$stats['creditos_hoje'] = $stmt->fetch()['total'];

// Total de débitos hoje
$stmt = $db->query("SELECT COALESCE(SUM(valor), 0) as total FROM debitos WHERE DATE(data_operacao) = CURDATE()");
$stats['debitos_hoje'] = $stmt->fetch()['total'];

// Solicitações pendentes
$stmt = $db->query("SELECT COUNT(*) as total FROM solicitacoes_credito WHERE status = 'pendente'");
$stats['solicitacoes_pendentes'] = $stmt->fetch()['total'];

// Últimas transações
$stmt = $db->query("
    (SELECT 'credito' as tipo, c.valor, c.data_operacao, u.nome_completo, cart.numero_cartao 
     FROM creditos c 
     JOIN cartoes cart ON c.cartao_id = cart.id 
     JOIN usuarios u ON cart.usuario_id = u.id 
     ORDER BY c.data_operacao DESC LIMIT 5)
    UNION ALL
    (SELECT 'debito' as tipo, d.valor, d.data_operacao, u.nome_completo, cart.numero_cartao 
     FROM debitos d 
     JOIN cartoes cart ON d.cartao_id = cart.id 
     JOIN usuarios u ON cart.usuario_id = u.id 
     ORDER BY d.data_operacao DESC LIMIT 5)
    ORDER BY data_operacao DESC LIMIT 10
");
$ultimas_transacoes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Cantina</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-tachometer-alt"></i> Sistema de Cartão - Cantina</h1>
            <div style="text-align: right; margin-top: 10px;">
                <span>Bem-vindo, <?= $_SESSION['admin_nome'] ?></span>
                <a href="../logout.php" style="color: white; margin-left: 20px;">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>
        </div>
    </div>

    <nav class="nav">
        <div class="container">
            <ul>
                <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="usuarios.php"><i class="fas fa-users"></i> Usuários</a></li>
                <li><a href="cartoes.php"><i class="fas fa-credit-card"></i> Cartões</a></li>
                <li><a href="creditos.php"><i class="fas fa-plus-circle"></i> Créditos</a></li>
                <li><a href="debitos.php"><i class="fas fa-minus-circle"></i> Débitos</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-user-shield"></i> Administradores</a></li>
                <li><a href="solicitacoes.php"><i class="fas fa-bell"></i> Solicitações 
                    <?php if ($stats['solicitacoes_pendentes'] > 0): ?>
                        <span class="badge badge-danger"><?= $stats['solicitacoes_pendentes'] ?></span>
                    <?php endif; ?>
                </a></li>
                <li><a href="relatorios.php"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= $stats['usuarios'] ?></div>
                <div class="stat-label"><i class="fas fa-users"></i> Usuários Cadastrados</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['cartoes_ativos'] ?></div>
                <div class="stat-label"><i class="fas fa-credit-card"></i> Cartões Ativos</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= formatCurrency($stats['creditos_hoje']) ?></div>
                <div class="stat-label"><i class="fas fa-plus-circle"></i> Créditos Hoje</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= formatCurrency($stats['debitos_hoje']) ?></div>
                <div class="stat-label"><i class="fas fa-minus-circle"></i> Débitos Hoje</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Últimas Transações</h3>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Usuário</th>
                                <th>Cartão</th>
                                <th>Valor</th>
                                <th>Data/Hora</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ultimas_transacoes as $transacao): ?>
                                <tr>
                                    <td>
                                        <?php if ($transacao['tipo'] == 'credito'): ?>
                                            <span class="badge badge-success">
                                                <i class="fas fa-plus"></i> Crédito
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">
                                                <i class="fas fa-minus"></i> Débito
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($transacao['nome_completo']) ?></td>
                                    <td><?= $transacao['numero_cartao'] ?></td>
                                    <td><?= formatCurrency($transacao['valor']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($transacao['data_operacao'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification for pending requests -->
    <?php if ($stats['solicitacoes_pendentes'] > 0): ?>
        <div class="notification" onclick="window.location.href='solicitacoes.php'">
            <i class="fas fa-bell"></i>
            Você tem <?= $stats['solicitacoes_pendentes'] ?> solicitação(ões) pendente(s)
        </div>
    <?php endif; ?>

    <script>
        // Auto-hide notification after 5 seconds
        setTimeout(function() {
            const notification = document.querySelector('.notification');
            if (notification) {
                notification.style.display = 'none';
            }
        }, 5000);
    </script>
</body>
</html>