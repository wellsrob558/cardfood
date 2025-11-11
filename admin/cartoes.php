<?php
// admin/cartoes.php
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
    $usuario_id = $_POST['usuario_id'];
    $status = $_POST['status'];
    $creditos = str_replace(',', '.', $_POST['creditos']);
    
    try {
        // Verificar se o número do cartão já existe
        $stmt = $db->prepare("SELECT id FROM cartoes WHERE numero_cartao = ?");
        $stmt->execute([$numero_cartao]);
        
        if ($stmt->rowCount() > 0) {
            $message = 'Erro: Número de cartão já existe!';
        } else {
            $stmt = $db->prepare("INSERT INTO cartoes (numero_cartao, usuario_id, status, creditos) VALUES (?, ?, ?, ?)");
            $stmt->execute([$numero_cartao, $usuario_id, $status, $creditos]);
            $message = 'Cartão cadastrado com sucesso!';
            $action = 'list';
        }
    } catch(PDOException $e) {
        $message = 'Erro: ' . $e->getMessage();
    }
}

// UPDATE
if ($_POST && $action == 'edit') {
    $numero_cartao = $_POST['numero_cartao'];
    $usuario_id = $_POST['usuario_id'];
    $status = $_POST['status'];
    $creditos = str_replace(',', '.', $_POST['creditos']);
    
    try {
        // Verificar se o número do cartão já existe em outro cartão
        $stmt = $db->prepare("SELECT id FROM cartoes WHERE numero_cartao = ? AND id != ?");
        $stmt->execute([$numero_cartao, $id]);
        
        if ($stmt->rowCount() > 0) {
            $message = 'Erro: Número de cartão já existe!';
        } else {
            $stmt = $db->prepare("UPDATE cartoes SET numero_cartao=?, usuario_id=?, status=?, creditos=? WHERE id=?");
            $stmt->execute([$numero_cartao, $usuario_id, $status, $creditos, $id]);
            $message = 'Cartão atualizado com sucesso!';
            $action = 'list';
        }
    } catch(PDOException $e) {
        $message = 'Erro: ' . $e->getMessage();
    }
}

// DELETE
if ($action == 'delete') {
    try {
        $stmt = $db->prepare("DELETE FROM cartoes WHERE id = ?");
        $stmt->execute([$id]);
        $message = 'Cartão excluído com sucesso!';
        $action = 'list';
    } catch(PDOException $e) {
        $message = 'Erro: ' . $e->getMessage();
    }
}

// Gerar número de cartão
if (isset($_GET['generate_card'])) {
    header('Content-Type: application/json');
    echo json_encode(['numero' => generateCardNumber()]);
    exit;
}

// READ - Get single card for edit
$cartao = null;
if ($action == 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM cartoes WHERE id = ?");
    $stmt->execute([$id]);
    $cartao = $stmt->fetch(PDO::FETCH_ASSOC);
}

// GET users for select
$usuarios = [];
$stmt = $db->query("SELECT id, nome_completo FROM usuarios ORDER BY nome_completo");
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// READ - List all cards
$cartoes = [];
if ($action == 'list') {
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $sql = "SELECT c.*, u.nome_completo 
            FROM cartoes c 
            LEFT JOIN usuarios u ON c.usuario_id = u.id";
    $params = [];
    
    if ($search) {
        $sql .= " WHERE c.numero_cartao LIKE ? OR u.nome_completo LIKE ?";
        $params = ["%$search%", "%$search%"];
    }
    
    $sql .= " ORDER BY c.created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $cartoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cartões - Sistema Cantina</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-credit-card"></i> Gerenciar Cartões</h1>
        </div>
    </div>

    <nav class="nav">
        <div class="container">
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="usuarios.php"><i class="fas fa-users"></i> Usuários</a></li>
                <li><a href="cartoes.php" class="active"><i class="fas fa-credit-card"></i> Cartões</a></li>
                <li><a href="creditos.php"><i class="fas fa-plus-circle"></i> Créditos</a></li>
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
                    <h3>Lista de Cartões</h3>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 20px;">
                        <a href="?action=create" class="btn btn-success">
                            <i class="fas fa-plus"></i> Novo Cartão
                        </a>
                        
                        <form method="GET" style="display: inline-block; margin-left: 20px;">
                            <input type="hidden" name="action" value="list">
                            <input type="text" name="search" placeholder="Buscar..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" class="form-control" style="display: inline-block; width: 200px; margin-right: 10px;">
                            <button type="submit" class="btn"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                    
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Número do Cartão</th>
                                    <th>Usuário</th>
                                    <th>Status</th>
                                    <th>Créditos</th>
                                    <th>Data Cadastro</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartoes as $c): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($c['numero_cartao']) ?></strong></td>
                                        <td><?= htmlspecialchars($c['nome_completo']) ?></td>
                                        <td>
                                            <span class="badge badge-<?= $c['status'] == 'ativo' ? 'success' : 'danger' ?>">
                                                <?= ucfirst($c['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= formatCurrency($c['creditos']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
                                        <td>
                                            <a href="?action=edit&id=<?= $c['id'] ?>" class="btn btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?action=delete&id=<?= $c['id'] ?>" class="btn btn-danger" 
                                               onclick="return confirm('Deseja excluir este cartão?')">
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

        <?php elseif ($action == 'create' || $action == 'edit'): ?>
            <div class="card">
                <div class="card-header">
                    <h3><?= $action == 'create' ? 'Novo' : 'Editar' ?> Cartão</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Número do Cartão</label>
                                <div style="display: flex; gap: 10px;">
                                    <input type="text" name="numero_cartao" id="numero_cartao" class="form-control"
                                           value="<?= htmlspecialchars($cartao['numero_cartao'] ?? '') ?>" required>
                                    <button type="button" class="btn btn-secondary" onclick="gerarNumeroCartao()">
                                        <i class="fas fa-random"></i> Gerar
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control" required>
                                    <option value="ativo" <?= ($cartao['status'] ?? '') == 'ativo' ? 'selected' : '' ?>>Ativo</option>
                                    <option value="inativo" <?= ($cartao['status'] ?? '') == 'inativo' ? 'selected' : '' ?>>Inativo</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Usuário</label>
                                <select name="usuario_id" class="form-control" required>
                                    <option value="">Selecione um usuário</option>
                                    <?php foreach ($usuarios as $u): ?>
                                        <option value="<?= $u['id'] ?>" <?= ($cartao['usuario_id'] ?? '') == $u['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($u['nome_completo']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Créditos (R$)</label>
                                <input type="text" name="creditos" class="form-control" id="creditos"
                                       value="<?= number_format($cartao['creditos'] ?? 0, 2, ',', '.') ?>" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                        <a href="cartoes.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Máscara para créditos
        document.getElementById('creditos').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = (parseFloat(value) / 100).toFixed(2);
            value = value.replace('.', ',');
            value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            e.target.value = value;
        });
        
        // Gerar número do cartão
        function gerarNumeroCartao() {
            fetch('?generate_card=1')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('numero_cartao').value = data.numero;
                })
                .catch(error => console.error('Erro:', error));
        }
    </script>
</body>
</html>