<?php
// admin/admin_usuarios.php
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
    $nome = trim($_POST['nome_completo']);
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']);
    $login = trim($_POST['login']);
    $senha = $_POST['senha'];
    
    try {
        $stmt = $db->prepare("INSERT INTO admin_usuarios (nome_completo, cpf, login, senha) VALUES (?, ?, ?, MD5(?))");
        $stmt->execute([$nome, $cpf, $login, $senha]);
        $message = 'Administrador cadastrado com sucesso!';
        $action = 'list';
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            $message = 'Erro: CPF ou Login já cadastrado!';
        } else {
            $message = 'Erro: ' . $e->getMessage();
        }
    }
}

// UPDATE
if ($_POST && $action == 'edit') {
    $nome = trim($_POST['nome_completo']);
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']);
    $login = trim($_POST['login']);
    
    try {
        $sql = "UPDATE admin_usuarios SET nome_completo=?, cpf=?, login=?";
        $params = [$nome, $cpf, $login];
        
        if (!empty($_POST['senha'])) {
            $sql .= ", senha=MD5(?)";
            $params[] = $_POST['senha'];
        }
        
        $sql .= " WHERE id=?";
        $params[] = $id;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $message = 'Administrador atualizado com sucesso!';
        $action = 'list';
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            $message = 'Erro: CPF ou Login já cadastrado!';
        } else {
            $message = 'Erro: ' . $e->getMessage();
        }
    }
}

// DELETE
if ($action == 'delete') {
    try {
        // Verificar se não é o próprio usuário logado
        if ($id == $_SESSION['admin_id']) {
            $message = 'Erro: Você não pode excluir seu próprio usuário!';
        } else {
            // Verificar se há transações vinculadas
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM creditos WHERE operador_id = ?");
            $stmt->execute([$id]);
            $creditos_count = $stmt->fetch()['total'];
            
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM debitos WHERE operador_id = ?");
            $stmt->execute([$id]);
            $debitos_count = $stmt->fetch()['total'];
            
            if ($creditos_count > 0 || $debitos_count > 0) {
                $message = 'Erro: Este administrador possui transações vinculadas e não pode ser excluído!';
            } else {
                $stmt = $db->prepare("DELETE FROM admin_usuarios WHERE id = ?");
                $stmt->execute([$id]);
                $message = 'Administrador excluído com sucesso!';
            }
        }
        $action = 'list';
    } catch(PDOException $e) {
        $message = 'Erro: ' . $e->getMessage();
    }
}

// READ - Get single admin for edit
$admin_user = null;
if ($action == 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM admin_usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $admin_user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// READ - List all admins
$admin_users = [];
if ($action == 'list') {
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $sql = "SELECT * FROM admin_usuarios";
    $params = [];
    
    if ($search) {
        $sql .= " WHERE nome_completo LIKE ? OR cpf LIKE ? OR login LIKE ?";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    
    $sql .= " ORDER BY nome_completo";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $admin_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administradores - Sistema Cantina</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-user-shield"></i> Gerenciar Administradores</h1>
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
                <li><a href="admin_usuarios.php" class="active"><i class="fas fa-user-shield"></i> Administradores</a></li>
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
                    <h3>Lista de Administradores</h3>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 20px;">
                        <a href="?action=create" class="btn btn-success">
                            <i class="fas fa-plus"></i> Novo Administrador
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
                                    <th>Nome</th>
                                    <th>CPF</th>
                                    <th>Login</th>
                                    <th>Cadastrado em</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($admin_users as $u): ?>
                                    <tr <?= $u['id'] == $_SESSION['admin_id'] ? 'style="background-color: #e8f5e8;"' : '' ?>>
                                        <td>
                                            <?= htmlspecialchars($u['nome_completo']) ?>
                                            <?php if ($u['id'] == $_SESSION['admin_id']): ?>
                                                <span class="badge badge-success">Você</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= formatCPF($u['cpf']) ?></td>
                                        <td><?= htmlspecialchars($u['login']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                                        <td>
                                            <a href="?action=edit&id=<?= $u['id'] ?>" class="btn btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($u['id'] != $_SESSION['admin_id']): ?>
                                                <a href="?action=delete&id=<?= $u['id'] ?>" class="btn btn-danger" 
                                                   onclick="return confirm('Deseja excluir este administrador?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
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
                    <h3><?= $action == 'create' ? 'Novo' : 'Editar' ?> Administrador</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Nome Completo</label>
                                <input type="text" name="nome_completo" class="form-control" 
                                       value="<?= htmlspecialchars($admin_user['nome_completo'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>CPF</label>
                                <input type="text" name="cpf" class="form-control" id="cpf"
                                       value="<?= $admin_user ? formatCPF($admin_user['cpf']) : '' ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Login</label>
                                <input type="text" name="login" class="form-control"
                                       value="<?= htmlspecialchars($admin_user['login'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Senha <?= $action == 'edit' ? '(deixe em branco para manter)' : '' ?></label>
                                <input type="password" name="senha" class="form-control" 
                                       <?= $action == 'create' ? 'required' : '' ?>>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                        <a href="admin_usuarios.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Máscara para CPF
        document.getElementById('cpf').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.replace(/(\d{3})(\d)/, '$1.$2');
            value = value.replace(/(\d{3})(\d)/, '$1.$2');
            value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            e.target.value = value;
        });
    </script>
</body>
</html>