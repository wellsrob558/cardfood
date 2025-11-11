<?php
// user/dashboard.php
require_once '../config/database.php';
require_once '../config/functions.php';

checkUserLogin();

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$message = '';

// Processar solicitação de crédito
if ($_POST && isset($_POST['solicitar_credito'])) {
    $cartao_id = $_POST['cartao_id'];
    $valor_solicitado = str_replace(',', '.', str_replace('.', '', $_POST['valor_solicitado']));
    
    try {
        $stmt = $db->prepare("INSERT INTO solicitacoes_credito (usuario_id, cartao_id, valor_solicitado) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $cartao_id, $valor_solicitado]);
        $message = 'Solicitação de crédito enviada com sucesso!';
    } catch(Exception $e) {
        $message = 'Erro ao enviar solicitação: ' . $e->getMessage();
    }
}

// Buscar dados do usuário
$stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

// Buscar cartões do usuário
$stmt = $db->prepare("SELECT * FROM cartoes WHERE usuario_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$cartoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar últimos créditos
$stmt = $db->prepare("
    SELECT c.*, cart.numero_cartao 
    FROM creditos c 
    JOIN cartoes cart ON c.cartao_id = cart.id 
    WHERE cart.usuario_id = ? 
    ORDER BY c.data_operacao DESC 
    LIMIT 10
");
$stmt->execute([$user_id]);
$creditos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar últimos débitos
$stmt = $db->prepare("
    SELECT d.*, cart.numero_cartao 
    FROM debitos d 
    JOIN cartoes cart ON d.cartao_id = cart.id 
    WHERE cart.usuario_id = ? 
    ORDER BY d.data_operacao DESC 
    LIMIT 10
");
$stmt->execute([$user_id]);
$debitos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar solicitações pendentes
$stmt = $db->prepare("
    SELECT s.*, cart.numero_cartao 
    FROM solicitacoes_credito s 
    JOIN cartoes cart ON s.cartao_id = cart.id 
    WHERE s.usuario_id = ? AND s.status = 'pendente' 
    ORDER BY s.data_solicitacao DESC
");
$stmt->execute([$user_id]);
$solicitacoes_pendentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Cartão - Sistema Cantina</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-credit-card"></i> Meu Cartão - Cantina</h1>
            <div style="text-align: right; margin-top: 10px;">
                <span>Olá, <?= htmlspecialchars($_SESSION['user_nome']) ?></span>
                <a href="../logout.php" style="color: white; margin-left: 20px;">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?= strpos($message, 'Erro') !== false ? 'danger' : 'success' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <!-- Cartões do usuário -->
        <div class="stats-grid">
            <?php foreach ($cartoes as $cartao): ?>
                <div class="stat-card">
                    <div style="margin-bottom: 15px;">
                        <strong>Cartão: <?= $cartao['numero_cartao'] ?></strong>
                        <span class="badge badge-<?= $cartao['status'] == 'ativo' ? 'success' : 'danger' ?>" style="float: right;">
                            <?= ucfirst($cartao['status']) ?>
                        </span>
                    </div>
                    <div class="stat-value"><?= formatCurrency($cartao['creditos']) ?></div>
                    <div class="stat-label">Saldo Disponível</div>
                    <?php if ($cartao['status'] == 'ativo'): ?>
                        <button onclick="abrirModalSolicitacao(<?= $cartao['id'] ?>, '<?= $cartao['numero_cartao'] ?>')" 
                                class="btn btn-success" style="margin-top: 15px; width: 100%;">
                            <i class="fas fa-plus"></i> Solicitar Crédito
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Solicitações pendentes -->
        <?php if ($solicitacoes_pendentes): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-clock"></i> Solicitações Pendentes</h3>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Cartão</th>
                                    <th>Valor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($solicitacoes_pendentes as $sol): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($sol['data_solicitacao'])) ?></td>
                                        <td><?= $sol['numero_cartao'] ?></td>
                                        <td><?= formatCurrency($sol['valor_solicitado']) ?></td>
                                        <td><span class="badge badge-warning">Pendente</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <!-- Últimos créditos -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-plus-circle"></i> Últimos Créditos</h3>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Valor</th>
                                    <th>Forma Pagamento</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($creditos as $c): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($c['data_operacao'])) ?></td>
                                        <td><?= formatCurrency($c['valor']) ?></td>
                                        <td><?= $c['forma_pagamento'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Últimos débitos -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-minus-circle"></i> Últimos Débitos</h3>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Valor</th>
                                    <th>Nº Pedido</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($debitos as $d): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($d['data_operacao'])) ?></td>
                                        <td><?= formatCurrency($d['valor']) ?></td>
                                        <td><?= htmlspecialchars($d['numero_pedido']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Solicitação de Crédito -->
    <div id="modalSolicitacao" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Solicitar Crédito</h3>
                <span class="close" onclick="fecharModal()">&times;</span>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <p>Cartão: <strong id="cartao_modal"></strong></p>
                    <input type="hidden" name="cartao_id" id="cartao_id_modal">
                    <input type="hidden" name="solicitar_credito" value="1">
                    
                    <div class="form-group">
                        <label>Valor solicitado (R$)</label>
                        <input type="text" name="valor_solicitado" id="valor_solicitado" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-paper-plane"></i> Enviar Solicitação
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="fecharModal()">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModalSolicitacao(cartaoId, numeroCartao) {
            document.getElementById('cartao_id_modal').value = cartaoId;
            document.getElementById('cartao_modal').textContent = numeroCartao;
            document.getElementById('modalSolicitacao').style.display = 'block';
        }

        function fecharModal() {
            document.getElementById('modalSolicitacao').style.display = 'none';
        }

        // Máscara para valor
        document.getElementById('valor_solicitado').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = (parseFloat(value) / 100).toFixed(2);
            value = value.replace('.', ',');
            value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            e.target.value = value;
        });

        // Fechar modal clicando fora
        window.onclick = function(event) {
            const modal = document.getElementById('modalSolicitacao');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>