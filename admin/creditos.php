<?php
// admin/creditos.php
require_once '../config/database.php';
require_once '../config/functions.php';

checkAdminLogin();

$database = new Database();
$db = $database->getConnection();

$message = '';
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// CREATE
if ($_POST && $action == 'create') {
    $numero_cartao = $_POST['numero_cartao'];
    $valor = str_replace(',', '.', str_replace('.', '', $_POST['valor']));
    $forma_pagamento = $_POST['forma_pagamento'];
    
    try {
        $db->beginTransaction();
        
        // Buscar cartão
        $stmt = $db->prepare("SELECT id, creditos FROM cartoes WHERE numero_cartao = ?");
        $stmt->execute([$numero_cartao]);
        $cartao = $stmt->fetch();
        
        if (!$cartao) {
            throw new Exception('Cartão não encontrado!');
        }
        
        // Inserir crédito
        $stmt = $db->prepare("INSERT INTO creditos (cartao_id, valor, forma_pagamento, operador_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$cartao['id'], $valor, $forma_pagamento, $_SESSION['admin_id']]);
        $credito_id = $db->lastInsertId();
        
        // Atualizar saldo do cartão
        $novo_saldo = $cartao['creditos'] + $valor;
        $stmt = $db->prepare("UPDATE cartoes SET creditos = ? WHERE id = ?");
        $stmt->execute([$novo_saldo, $cartao['id']]);
        
        $db->commit();
        
        $_SESSION['credito_id'] = $credito_id;
        header('Location: comprovante_credito.php?id=' . $credito_id);
        exit();
        
    } catch(Exception $e) {
        $db->rollBack();
        $message = 'Erro: ' . $e->getMessage();
    }
}

// DELETE
if ($action == 'delete') {
    try {
        $db->beginTransaction();
        
        // Buscar dados do crédito
        $stmt = $db->prepare("SELECT c.cartao_id, c.valor, cart.creditos FROM creditos c JOIN cartoes cart ON c.cartao_id = cart.id WHERE c.id = ?");
        $stmt->execute([$id]);
        $credito = $stmt->fetch();
        
        if ($credito) {
            // Atualizar saldo do cartão
            $novo_saldo = $credito['creditos'] - $credito['valor'];
            $stmt = $db->prepare("UPDATE cartoes SET creditos = ? WHERE id = ?");
            $stmt->execute([$novo_saldo, $credito['cartao_id']]);
            
            // Excluir crédito
            $stmt = $db->prepare("DELETE FROM creditos WHERE id = ?");
            $stmt->execute([$id]);
        }
        
        $db->commit();
        $message = 'Crédito excluído com sucesso!';
        $action = 'list';
    } catch(Exception $e) {
        $db->rollBack();
        $message = 'Erro: ' . $e->getMessage();
    }
}

// Buscar dados do cartão
if (isset($_GET['buscar_cartao'])) {
    $numero = $_GET['numero_cartao'];
    $stmt = $db->prepare("SELECT c.id, c.creditos, u.nome_completo FROM cartoes c JOIN usuarios u ON c.usuario_id = u.id WHERE c.numero_cartao = ?");
    $stmt->execute([$numero]);
    $result = $stmt->fetch();
    
    header('Content-Type: application/json');
    echo json_encode($result ?: ['erro' => 'Cartão não encontrado']);
    exit;
}

// READ - List all credits
$creditos = [];
if ($action == 'list') {
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : '';
    $data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : '';
    
    $sql = "SELECT c.*, cart.numero_cartao, u.nome_completo, a.nome_completo as operador
            FROM creditos c 
            JOIN cartoes cart ON c.cartao_id = cart.id
            JOIN usuarios u ON cart.usuario_id = u.id
            JOIN admin_usuarios a ON c.operador_id = a.id
            WHERE 1=1";
    $params = [];
    
    if ($search) {
        $sql .= " AND (cart.numero_cartao LIKE ? OR u.nome_completo LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if ($data_inicio) {
        $sql .= " AND DATE(c.data_operacao) >= ?";
        $params[] = $data_inicio;
    }
    
    if ($data_fim) {
        $sql .= " AND DATE(c.data_operacao) <= ?";
        $params[] = $data_fim;
    }
    
    $sql .= " ORDER BY c.data_operacao DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $creditos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créditos - Sistema Cantina</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-plus-circle"></i> Gerenciar Créditos</h1>
        </div>
    </div>

    <nav class="nav">
        <div class="container">
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="usuarios.php"><i class="fas fa-users"></i> Usuários</a></li>
                <li><a href="cartoes.php"><i class="fas fa-credit-card"></i> Cartões</a></li>
                <li><a href="creditos.php" class="active"><i class="fas fa-plus-circle"></i> Créditos</a></li>
                <li><a href="debitos.php"><i class="fas fa-minus-circle"></i> Débitos</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-user-shield"></i> Administradores</a></li>
                <li><a href="solicitacoes.php"><i class="fas fa-bell"></i> Solicitações</a></li>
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

        <?php if ($action == 'list'): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Lista de Créditos</h3>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 20px;">
                        <a href="?action=create" class="btn btn-success">
                            <i class="fas fa-plus"></i> Adicionar Crédito
                        </a>
                    </div>
                    
                    <!-- Filtros -->
                    <form method="GET" class="card" style="margin-bottom: 20px;">
                        <div class="card-body">
                            <div class="form-row">
                                <div class="form-group">
                                    <input type="text" name="search" placeholder="Buscar por cartão ou usuário..." 
                                           value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" class="form-control">
                                </div>
                                <div class="form-group">
                                    <input type="date" name="data_inicio" class="form-control" 
                                           value="<?= htmlspecialchars($_GET['data_inicio'] ?? '') ?>" placeholder="Data início">
                                </div>
                                <div class="form-group">
                                    <input type="date" name="data_fim" class="form-control" 
                                           value="<?= htmlspecialchars($_GET['data_fim'] ?? '') ?>" placeholder="Data fim">
                                </div>
                                <div class="form-group">
                                    <button type="submit" class="btn"><i class="fas fa-search"></i> Buscar</button>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Data/Hora</th>
                                    <th>Cartão</th>
                                    <th>Usuário</th>
                                    <th>Valor</th>
                                    <th>Forma Pagamento</th>
                                    <th>Operador</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($creditos as $c): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($c['data_operacao'])) ?></td>
                                        <td><?= htmlspecialchars($c['numero_cartao']) ?></td>
                                        <td><?= htmlspecialchars($c['nome_completo']) ?></td>
                                        <td><strong><?= formatCurrency($c['valor']) ?></strong></td>
                                        <td>
                                            <span class="badge badge-info"><?= $c['forma_pagamento'] ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($c['operador']) ?></td>
                                        <td>
                                            <a href="comprovante_credito.php?id=<?= $c['id'] ?>" class="btn btn-success" target="_blank">
                                                <i class="fas fa-receipt"></i>
                                            </a>
                                            <a href="?action=delete&id=<?= $c['id'] ?>" class="btn btn-danger" 
                                               onclick="return confirm('Deseja excluir este crédito? O valor será descontado do cartão.')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php elseif ($action == 'create'): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Adicionar Crédito</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Número do Cartão</label>
                                <input type="text" name="numero_cartao" id="numero_cartao" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Valor (R$)</label>
                                <input type="text" name="valor" id="valor" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Forma de Pagamento</label>
                                <select name="forma_pagamento" class="form-control" required>
                                    <option value="">Selecione</option>
                                    <option value="Cartão Crédito">Cartão Crédito</option>
                                    <option value="Débito">Débito</option>
                                    <option value="Pix">Pix</option>
                                    <option value="Dinheiro">Dinheiro</option>
                                    <option value="Outros">Outros</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Info do cartão -->
                        <div id="info_cartao" style="display: none;">
                            <div class="alert alert-info">
                                <strong>Usuário:</strong> <span id="usuario_nome"></span><br>
                                <strong>Saldo atual:</strong> <span id="saldo_atual"></span>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Adicionar Crédito
                        </button>
                        <a href="creditos.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Máscara para valor
        document.getElementById('valor').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = (parseFloat(value) / 100).toFixed(2);
            value = value.replace('.', ',');
            value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            e.target.value = value;
        });
        
        // Buscar dados do cartão
        document.getElementById('numero_cartao').addEventListener('blur', function(e) {
            const numero = e.target.value;
            if (numero) {
                fetch(`?buscar_cartao=1&numero_cartao=${numero}`)
                    .then(response => response.json())
                    .then(data => {
                        const infoDiv = document.getElementById('info_cartao');
                        if (data.erro) {
                            infoDiv.style.display = 'none';
                            alert('Cartão não encontrado!');
                        } else {
                            document.getElementById('usuario_nome').textContent = data.nome_completo;
                            document.getElementById('saldo_atual').textContent = 'R$ ' + parseFloat(data.creditos).toFixed(2).replace('.', ',');
                            infoDiv.style.display = 'block';
                        }
                    })
                    .catch(error => {
                        console.error('Erro:', error);
                        document.getElementById('info_cartao').style.display = 'none';
                    });
            }
        });
    </script>
</body>
</html>