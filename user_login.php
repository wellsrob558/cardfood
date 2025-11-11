<?php
// user_login.php
require_once 'config/database.php';
require_once 'config/functions.php';

$database = new Database();
$db = $database->getConnection();

$error = '';

if ($_POST) {
    $email = trim($_POST['email']);
    $senha = trim($_POST['senha']);
    
    if (!empty($email) && !empty($senha)) {
        $stmt = $db->prepare("SELECT id, nome_completo FROM usuarios WHERE email = ? AND senha = MD5(?)");
        $stmt->execute([$email, $senha]);
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nome'] = $user['nome_completo'];
            
            // Log de acesso
            logAccess($db, $user['id'], null, 'comum');
            
            header('Location: user/dashboard.php');
            exit();
        } else {
            $error = 'E-mail ou senha incorretos.';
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
    <title>Login Usuário - Sistema Cantina</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-credit-card" style="font-size: 3em; color: #667eea; margin-bottom: 20px;"></i>
                <h2>Área do Usuário</h2>
                <p style="color: #666;">Consulte seu cartão da cantina</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> E-mail</label>
                    <input type="email" id="email" name="email" class="form-control" required>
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
                <a href="admin_login.php" style="color: #667eea; text-decoration: none;">
                    <i class="fas fa-user-shield"></i> Acesso Administrativo
                </a>
            </div>
        </div>
    </div>
</body>
</html>