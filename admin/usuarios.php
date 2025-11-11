<?php
// admin/usuarios.php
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
    $telefone = $_POST['telefone'];
    $cep = preg_replace('/[^0-9]/', '', $_POST['cep']);
    $endereco = $_POST['endereco'];
    $numero = $_POST['numero'];
    $bairro = $_POST['bairro'];
    $cidade = $_POST['cidade'];
    $estado = $_POST['estado'];
    $email = $_POST['email'];
    $senha = $_POST['senha'];
    
    try {
        $stmt = $db->prepare("INSERT INTO usuarios (nome_completo, cpf, telefone, cep, endereco, numero, bairro, cidade, estado, email, senha) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, MD5(?))");
        $stmt->execute([$nome, $cpf, $telefone, $cep, $endereco, $numero, $bairro, $cidade, $estado, $email, $senha]);
        $message = 'Usuário cadastrado com sucesso!';
        $action = 'list';
    } catch(PDOException $e) {
        $message = 'Erro: ' . $e->getMessage();
    }
}

// UPDATE
if ($_POST && $action == 'edit') {
    $nome = trim($_POST['nome_completo']);
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']);
    $telefone = $_POST['telefone'];
    $cep = preg_replace('/[^0-9]/', '', $_POST['cep']);
    $endereco = $_POST['endereco'];
    $numero = $_POST['numero'];
    $bairro = $_POST['bairro'];
    $cidade = $_POST['cidade'];
    $estado = $_POST['estado'];
    $email = $_POST['email'];
    
    try {
        $sql = "UPDATE usuarios SET nome_completo=?, cpf=?, telefone=?, cep=?, endereco=?, numero=?, bairro=?, cidade=?, estado=?, email=?";
        $params = [$nome, $cpf, $telefone, $cep, $endereco, $numero, $bairro, $cidade, $estado, $email];
        
        if (!empty($_POST['senha'])) {
            $sql .= ", senha=MD5(?)";
            $params[] = $_POST['senha'];
        }
        
        $sql .= " WHERE id=?";
        $params[] = $id;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $message = 'Usuário atualizado com sucesso!';
        $action = 'list';
    } catch(PDOException $e) {
        $message = 'Erro: ' . $e->getMessage();
    }
}

// DELETE
if ($action == 'delete') {
    try {
        $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $message = 'Usuário excluído com sucesso!';
        $action = 'list';
    } catch(PDOException $e) {
        $message = 'Erro: ' . $e->getMessage();
    }
}

// READ - Get single user for edit
$user = null;
if ($action == 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// READ - List all users
$users = [];
if ($action == 'list') {
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $sql = "SELECT * FROM usuarios";
    $params = [];
    
    if ($search) {
        $sql .= " WHERE nome_completo LIKE ? OR cpf LIKE ? OR email LIKE ?";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    
    $sql .= " ORDER BY nome_completo";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuários - Sistema Cantina</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-users"></i> Gerenciar Usuários</h1>
        </div>
    </div>

    <nav class="nav">
        <div class="container">
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="usuarios.php" class="active"><i class="fas fa-users"></i> Usuários</a></li>
                <li><a href="cartoes.php"><i class="fas fa-credit-card"></i> Cartões</a></li>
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
                    <h3>Lista de Usuários</h3>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 20px;">
                        <a href="?action=create" class="btn btn-success">
                            <i class="fas fa-plus"></i> Novo Usuário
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
                                    <th>E-mail</th>
                                    <th>Telefone</th>
                                    <th>Cidade</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($u['nome_completo']) ?></td>
                                        <td><?= formatCPF($u['cpf']) ?></td>
                                        <td><?= htmlspecialchars($u['email']) ?></td>
                                        <td><?= htmlspecialchars($u['telefone']) ?></td>
                                        <td><?= htmlspecialchars($u['cidade'] . '/' . $u['estado']) ?></td>
                                        <td>
                                            <a href="?action=edit&id=<?= $u['id'] ?>" class="btn btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?action=delete&id=<?= $u['id'] ?>" class="btn btn-danger" 
                                               onclick="return confirm('Deseja excluir este usuário?')">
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
                    <h3><?= $action == 'create' ? 'Novo' : 'Editar' ?> Usuário</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Nome Completo</label>
                                <input type="text" name="nome_completo" class="form-control" 
                                       value="<?= htmlspecialchars($user['nome_completo'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>CPF</label>
                                <input type="text" name="cpf" class="form-control" id="cpf"
                                       value="<?= $user ? formatCPF($user['cpf']) : '' ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Telefone</label>
                                <input type="text" name="telefone" class="form-control" id="telefone"
                                       value="<?= htmlspecialchars($user['telefone'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>E-mail</label>
                                <input type="email" name="email" class="form-control"
                                       value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group" style="flex: 0 0 200px;">
                                <label>CEP</label>
                                <input type="text" name="cep" class="form-control" id="cep"
                                       value="<?= $user ? preg_replace('/(\d{5})(\d{3})/', '$1-$2', $user['cep']) : '' ?>">
                            </div>
                            <div class="form-group">
                                <label>Endereço</label>
                                <input type="text" name="endereco" class="form-control" id="endereco"
                                       value="<?= htmlspecialchars($user['endereco'] ?? '') ?>">
                            </div>
                            <div class="form-group" style="flex: 0 0 100px;">
                                <label>Número</label>
                                <input type="text" name="numero" class="form-control"
                                       value="<?= htmlspecialchars($user['numero'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Bairro</label>
                                <input type="text" name="bairro" class="form-control" id="bairro"
                                       value="<?= htmlspecialchars($user['bairro'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>Cidade</label>
                                <input type="text" name="cidade" class="form-control" id="cidade"
                                       value="<?= htmlspecialchars($user['cidade'] ?? '') ?>">
                            </div>
                            <div class="form-group" style="flex: 0 0 80px;">
                                <label>Estado</label>
                                <input type="text" name="estado" class="form-control" id="estado" maxlength="2"
                                       value="<?= htmlspecialchars($user['estado'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Senha <?= $action == 'edit' ? '(deixe em branco para manter)' : '' ?></label>
                                <input type="password" name="senha" class="form-control" 
                                       <?= $action == 'create' ? 'required' : '' ?>>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                        <a href="usuarios.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Máscaras
        document.getElementById('cpf').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.replace(/(\d{3})(\d)/, '$1.$2');
            value = value.replace(/(\d{3})(\d)/, '$1.$2');
            value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            e.target.value = value;
        });
        
        document.getElementById('telefone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 10) {
                value = value.replace(/(\d{2})(\d)/, '($1) $2');
                value = value.replace(/(\d{4})(\d)/, '$1-$2');
            } else {
                value = value.replace(/(\d{2})(\d)/, '($1) $2');
                value = value.replace(/(\d{5})(\d)/, '$1-$2');
            }
            e.target.value = value;
        });
        
        document.getElementById('cep').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.replace(/(\d{5})(\d)/, '$1-$2');
            e.target.value = value;
        });
        
        // Buscar CEP
        document.getElementById('cep').addEventListener('blur', function(e) {
            const cep = e.target.value.replace(/\D/g, '');
            if (cep.length === 8) {
                fetch(`../api/cep.php?cep=${cep}`)
                    .then(response => response.json())
                    .then(data => {
                        if (!data.erro) {
                            document.getElementById('endereco').value = data.logradouro;
                            document.getElementById('bairro').value = data.bairro;
                            document.getElementById('cidade').value = data.localidade;
                            document.getElementById('estado').value = data.uf;
                        }
                    })
                    .catch(error => console.error('Erro:', error));
            }
        });
    </script>
</body>
</html>