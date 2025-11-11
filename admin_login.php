<?php
// admin_login.php
require_once 'config/database.php';
require_once 'config/functions.php';

$database = new Database();
$db = $database->getConnection();

$error = '';

if ($_POST) {
    $login = trim($_POST['login']);
    $senha = trim($_POST['senha']);
    
    if (!empty($login) && !empty($senha)) {
        $stmt = $db->prepare("SELECT id, nome_completo FROM admin_usuarios WHERE login = ? AND senha = MD5(?)");
        $stmt->execute([$login, $senha]);
        
        if ($stmt->rowCount() > 0) {
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nome'] = $admin['nome_completo'];
            
            // Log de acesso
            logAccess($db, null, $admin['id'], 'admin');
            
            header('Location: admin/dashboard.php');
            exit();
        } else {
            $error = 'Login ou senha incorretos.';
        }
    } else {
        $error = 'Preencha todos os campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrativo - Sistema Cantina</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-user-shield" style="font-size: 3em; color: #667eea; margin-bottom: 20px;"></i>
                <h2>Área Administrativa</h2>
                <p style="color: #666;">Sistema de Cartão - Cantina</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="login"><i class="fas fa-user"></i> Login</label>
                    <input type="text" id="login" name="login" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="senha"><i class="fas fa-lock"></i> Senha</label>
                    <input type="password" id="senha" name="senha" class="form-control" required>
                </div>
                
                <button type="submit" class="btn" style="width: 100%;">
                    <i class="fas fa-sign-in-alt"></i> Entrar
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="user_login.php" style="color: #667eea; text-decoration: none;">
                    <i class="fas fa-credit-card"></i> Acesso do Portador de Cartão
                </a>
            </div>
        </div>
    </div>
</body>
</html>