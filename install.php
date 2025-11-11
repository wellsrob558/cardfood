<?php
// install.php - Script de instalação automática simplificado
session_start();

// Verificar se já foi instalado
if (file_exists('config/installed.lock')) {
    die('<h1>Sistema já foi instalado!</h1><p>Para reinstalar, exclua o arquivo <code>config/installed.lock</code></p>');
}

// Definir step atual
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$errors = [];
$success = [];

// Debug - remover em produção
// echo "Step atual: " . $step . "<br>";
// echo "POST data: "; print_r($_POST); echo "<br>";

// Processar ações
if ($_POST && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action == 'check_requirements') {
        // Redirecionar para etapa 2
        header('Location: install.php?step=2');
        exit();
        
    } elseif ($action == 'configure_database') {
        // Configurar banco de dados
        $host = trim($_POST['db_host']);
        $name = trim($_POST['db_name']);
        $user = trim($_POST['db_user']);
        $pass = trim($_POST['db_pass']);
        
        try {
            // Testar conexão
            $pdo = new PDO("mysql:host=$host", $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Criar banco
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8 COLLATE utf8_general_ci");
            $pdo->exec("USE `$name`");
            
            // Criar tabelas
            $sql = "
            CREATE TABLE IF NOT EXISTS `usuarios` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `nome_completo` varchar(255) NOT NULL,
              `cpf` varchar(14) NOT NULL,
              `telefone` varchar(20) DEFAULT NULL,
              `cep` varchar(9) DEFAULT NULL,
              `endereco` varchar(255) DEFAULT NULL,
              `numero` varchar(10) DEFAULT NULL,
              `bairro` varchar(100) DEFAULT NULL,
              `cidade` varchar(100) DEFAULT NULL,
              `estado` varchar(2) DEFAULT NULL,
              `email` varchar(255) NOT NULL,
              `senha` varchar(255) NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `cpf` (`cpf`),
              UNIQUE KEY `email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            
            CREATE TABLE IF NOT EXISTS `admin_usuarios` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `nome_completo` varchar(255) NOT NULL,
              `cpf` varchar(14) NOT NULL,
              `login` varchar(100) NOT NULL,
              `senha` varchar(255) NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `cpf` (`cpf`),
              UNIQUE KEY `login` (`login`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            
            CREATE TABLE IF NOT EXISTS `cartoes` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `numero_cartao` varchar(20) NOT NULL,
              `usuario_id` int(11) NOT NULL,
              `status` enum('ativo','inativo') NOT NULL DEFAULT 'ativo',
              `creditos` decimal(10,2) NOT NULL DEFAULT '0.00',
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `numero_cartao` (`numero_cartao`),
              KEY `usuario_id` (`usuario_id`),
              CONSTRAINT `cartoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            
            CREATE TABLE IF NOT EXISTS `creditos` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `cartao_id` int(11) NOT NULL,
              `valor` decimal(10,2) NOT NULL,
              `data_operacao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `forma_pagamento` enum('Cartão Crédito','Débito','Pix','Dinheiro','Outros','Solicitação Aprovada') NOT NULL,
              `operador_id` int(11) NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `cartao_id` (`cartao_id`),
              KEY `operador_id` (`operador_id`),
              CONSTRAINT `creditos_ibfk_1` FOREIGN KEY (`cartao_id`) REFERENCES `cartoes` (`id`) ON DELETE CASCADE,
              CONSTRAINT `creditos_ibfk_2` FOREIGN KEY (`operador_id`) REFERENCES `admin_usuarios` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            
            CREATE TABLE IF NOT EXISTS `debitos` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `cartao_id` int(11) NOT NULL,
              `valor` decimal(10,2) NOT NULL,
              `data_operacao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `numero_pedido` varchar(50) NOT NULL,
              `operador_id` int(11) NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `cartao_id` (`cartao_id`),
              KEY `operador_id` (`operador_id`),
              CONSTRAINT `debitos_ibfk_1` FOREIGN KEY (`cartao_id`) REFERENCES `cartoes` (`id`) ON DELETE CASCADE,
              CONSTRAINT `debitos_ibfk_2` FOREIGN KEY (`operador_id`) REFERENCES `admin_usuarios` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            
            CREATE TABLE IF NOT EXISTS `solicitacoes_credito` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `usuario_id` int(11) NOT NULL,
              `cartao_id` int(11) NOT NULL,
              `valor_solicitado` decimal(10,2) NOT NULL,
              `status` enum('pendente','aprovada','rejeitada') NOT NULL DEFAULT 'pendente',
              `data_solicitacao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `data_resposta` timestamp NULL DEFAULT NULL,
              `admin_id` int(11) DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `usuario_id` (`usuario_id`),
              KEY `cartao_id` (`cartao_id`),
              KEY `admin_id` (`admin_id`),
              CONSTRAINT `solicitacoes_credito_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
              CONSTRAINT `solicitacoes_credito_ibfk_2` FOREIGN KEY (`cartao_id`) REFERENCES `cartoes` (`id`) ON DELETE CASCADE,
              CONSTRAINT `solicitacoes_credito_ibfk_3` FOREIGN KEY (`admin_id`) REFERENCES `admin_usuarios` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            
            CREATE TABLE IF NOT EXISTS `logs_acesso` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `usuario_id` int(11) DEFAULT NULL,
              `admin_id` int(11) DEFAULT NULL,
              `tipo_usuario` enum('comum','admin') NOT NULL,
              `data_acesso` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `ip_address` varchar(45) DEFAULT NULL,
              `user_agent` text,
              PRIMARY KEY (`id`),
              KEY `usuario_id` (`usuario_id`),
              KEY `admin_id` (`admin_id`),
              CONSTRAINT `logs_acesso_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
              CONSTRAINT `logs_acesso_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admin_usuarios` (`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            ";
            
            $pdo->exec($sql);
            
            // Criar diretório config
            if (!is_dir('config')) {
                mkdir('config', 0755, true);
            }
            
            // Criar arquivo de configuração database.php
            $config_content = "<?php\n";
            $config_content .= "class Database {\n";
            $config_content .= "    private \$host = \"$host\";\n";
            $config_content .= "    private \$db_name = \"$name\";\n";
            $config_content .= "    private \$username = \"$user\";\n";
            $config_content .= "    private \$password = \"$pass\";\n";
            $config_content .= "    public \$conn;\n\n";
            $config_content .= "    public function getConnection() {\n";
            $config_content .= "        \$this->conn = null;\n";
            $config_content .= "        try {\n";
            $config_content .= "            \$this->conn = new PDO(\"mysql:host=\" . \$this->host . \";dbname=\" . \$this->db_name, \$this->username, \$this->password);\n";
            $config_content .= "            \$this->conn->exec(\"set names utf8\");\n";
            $config_content .= "            \$this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n";
            $config_content .= "        } catch(PDOException \$exception) {\n";
            $config_content .= "            echo \"Connection error: \" . \$exception->getMessage();\n";
            $config_content .= "        }\n";
            $config_content .= "        return \$this->conn;\n";
            $config_content .= "    }\n";
            $config_content .= "}\n";
            
            file_put_contents('config/database.php', $config_content);
            
            // Criar arquivo functions.php
            $functions_content = "<?php\n";
            $functions_content .= "session_start();\n\n";
            $functions_content .= "function checkAdminLogin() {\n";
            $functions_content .= "    if (!isset(\$_SESSION['admin_id'])) {\n";
            $functions_content .= "        header('Location: ../admin_login.php');\n";
            $functions_content .= "        exit();\n";
            $functions_content .= "    }\n";
            $functions_content .= "}\n\n";
            $functions_content .= "function checkUserLogin() {\n";
            $functions_content .= "    if (!isset(\$_SESSION['user_id'])) {\n";
            $functions_content .= "        header('Location: ../user_login.php');\n";
            $functions_content .= "        exit();\n";
            $functions_content .= "    }\n";
            $functions_content .= "}\n\n";
            $functions_content .= "function formatCurrency(\$value) {\n";
            $functions_content .= "    return 'R\$ ' . number_format(\$value, 2, ',', '.');\n";
            $functions_content .= "}\n\n";
            $functions_content .= "function formatCPF(\$cpf) {\n";
            $functions_content .= "    return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '\$1.\$2.\$3-\$4', \$cpf);\n";
            $functions_content .= "}\n\n";
            $functions_content .= "function generateCardNumber() {\n";
            $functions_content .= "    return date('Y') . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);\n";
            $functions_content .= "}\n\n";
            $functions_content .= "function logAccess(\$db, \$userId = null, \$adminId = null, \$type) {\n";
            $functions_content .= "    \$stmt = \$db->prepare('INSERT INTO logs_acesso (usuario_id, admin_id, tipo_usuario, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');\n";
            $functions_content .= "    \$stmt->execute([\$userId, \$adminId, \$type, \$_SERVER['REMOTE_ADDR'], \$_SERVER['HTTP_USER_AGENT']]);\n";
            $functions_content .= "}\n";
            
            file_put_contents('config/functions.php', $functions_content);
            
            $success[] = "Banco de dados configurado com sucesso!";
            header('Location: install.php?step=3');
            exit();
            
        } catch (Exception $e) {
            $errors[] = "Erro ao configurar banco: " . $e->getMessage();
        }
        
    } elseif ($action == 'create_admin') {
        // Criar administrador
        $nome = trim($_POST['admin_nome']);
        $cpf = preg_replace('/[^0-9]/', '', $_POST['admin_cpf']);
        $login = trim($_POST['admin_login']);
        $senha = $_POST['admin_senha'];
        
        if (empty($nome) || empty($cpf) || empty($login) || empty($senha)) {
            $errors[] = "Todos os campos são obrigatórios!";
        } else {
            try {
                require_once 'config/database.php';
                $database = new Database();
                $db = $database->getConnection();
                
                $stmt = $db->prepare("INSERT INTO admin_usuarios (nome_completo, cpf, login, senha) VALUES (?, ?, ?, MD5(?))");
                $stmt->execute([$nome, $cpf, $login, $senha]);
                
                $success[] = "Administrador criado com sucesso!";
                header('Location: install.php?step=4');
                exit();
                
            } catch (Exception $e) {
                $errors[] = "Erro ao criar administrador: " . $e->getMessage();
            }
        }
        
    } elseif ($action == 'finish_installation') {
        // Finalizar instalação
        try {
            // Criar diretórios
            $dirs = ['logs', 'backups', 'uploads', 'assets', 'assets/css', 'api', 'admin', 'user'];
            foreach ($dirs as $dir) {
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
            }
            
            // Criar API CEP
            $cep_content = "<?php\nheader('Content-Type: application/json');\nif (!isset(\$_GET['cep'])) {\n    echo json_encode(['erro' => 'CEP não informado']);\n    exit;\n}\n\$cep = preg_replace('/[^0-9]/', '', \$_GET['cep']);\nif (strlen(\$cep) !== 8) {\n    echo json_encode(['erro' => 'CEP inválido']);\n    exit;\n}\n\$url = \"https://viacep.com.br/ws/{\$cep}/json/\";\n\$ch = curl_init();\ncurl_setopt(\$ch, CURLOPT_URL, \$url);\ncurl_setopt(\$ch, CURLOPT_RETURNTRANSFER, true);\ncurl_setopt(\$ch, CURLOPT_TIMEOUT, 10);\n\$response = curl_exec(\$ch);\ncurl_close(\$ch);\necho \$response;\n";
            file_put_contents('api/cep.php', $cep_content);
            
            // Criar CSS básico
            $css_content = "* { margin: 0; padding: 0; box-sizing: border-box; }\nbody { font-family: 'Segoe UI', sans-serif; background: #f8f9fa; }\n.container { max-width: 1200px; margin: 0 auto; padding: 20px; }\n.btn { background: #667eea; color: white; padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; display: inline-block; }\n.btn:hover { background: #5a67d8; }\n.card { background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }\n.card-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; }\n.card-body { padding: 20px; }\n.form-control { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 6px; }\n.form-group { margin-bottom: 20px; }\n.alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; }\n.alert-success { background: #d4edda; color: #155724; }\n.alert-danger { background: #f8d7da; color: #721c24; }\n";
            file_put_contents('assets/css/style.css', $css_content);
            
            // Criar arquivo de lock
            file_put_contents('config/installed.lock', date('Y-m-d H:i:s'));
            
            header('Location: install.php?step=5');
            exit();
            
        } catch (Exception $e) {
            $errors[] = "Erro na finalização: " . $e->getMessage();
        }
    }
}

// Função para verificar requisitos
function checkRequirements() {
    return [
        'PHP Version' => [
            'required' => '7.4+',
            'current' => PHP_VERSION,
            'status' => version_compare(PHP_VERSION, '7.4.0', '>=')
        ],
        'PDO Extension' => [
            'required' => 'Enabled',
            'current' => extension_loaded('pdo') ? 'Enabled' : 'Disabled',
            'status' => extension_loaded('pdo')
        ],
        'PDO MySQL' => [
            'required' => 'Enabled',
            'current' => extension_loaded('pdo_mysql') ? 'Enabled' : 'Disabled',
            'status' => extension_loaded('pdo_mysql')
        ],
        'cURL Extension' => [
            'required' => 'Enabled',
            'current' => extension_loaded('curl') ? 'Enabled' : 'Disabled',
            'status' => extension_loaded('curl')
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação - Sistema Cantina</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .installer { 
            background: white;
            max-width: 700px;
            width: 100%;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .header h1 { font-size: 2.2em; margin-bottom: 10px; font-weight: 600; }
        .header p { opacity: 0.9; font-size: 1.1em; }
        .content { padding: 40px; }
        
        .steps {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
            gap: 20px;
        }
        .step {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            position: relative;
        }
        .step.active { background: #667eea; color: white; }
        .step.completed { background: #4caf50; color: white; }
        .step::after {
            content: '';
            position: absolute;
            right: -30px;
            width: 20px;
            height: 3px;
            background: #e0e0e0;
            top: 50%;
            transform: translateY(-50%);
        }
        .step:last-child::after { display: none; }
        
        .form-group { margin-bottom: 25px; }
        .form-group label { 
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .form-row { display: flex; gap: 20px; }
        .form-row .form-group { flex: 1; }
        
        .btn {
            background: #667eea;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn:hover { background: #5a67d8; transform: translateY(-2px); }
        .btn-success { background: #4caf50; }
        .btn-success:hover { background: #45a049; }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-danger { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        
        .requirements-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .requirements-table th,
        .requirements-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .requirements-table th { background: #f8f9fa; font-weight: 600; }
        .status-ok { color: #28a745; font-weight: bold; }
        .status-error { color: #dc3545; font-weight: bold; }
        
        @media (max-width: 600px) {
            .form-row { flex-direction: column; }
            .steps { gap: 10px; }
            .step { width: 40px; height: 40px; }
        }
    </style>
</head>
<body>
    <div class="installer">
        <div class="header">
            <h1>🍽️ Sistema Cantina</h1>
            <p>Instalador Automático</p>
        </div>
        
        <div class="content">
            <!-- Indicador de etapas -->
            <div class="steps">
                <div class="step <?= $step >= 1 ? 'active' : '' ?> <?= $step > 1 ? 'completed' : '' ?>">1</div>
                <div class="step <?= $step >= 2 ? 'active' : '' ?> <?= $step > 2 ? 'completed' : '' ?>">2</div>
                <div class="step <?= $step >= 3 ? 'active' : '' ?> <?= $step > 3 ? 'completed' : '' ?>">3</div>
                <div class="step <?= $step >= 4 ? 'active' : '' ?> <?= $step > 4 ? 'completed' : '' ?>">4</div>
                <div class="step <?= $step >= 5 ? 'active' : '' ?>">✓</div>
            </div>
            
            <!-- Mensagens -->
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
            
            <?php foreach ($success as $msg): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
            <?php endforeach; ?>
            
            <?php if ($step == 1): ?>
                <!-- Etapa 1: Verificação -->
                <h2>Etapa 1: Verificação de Requisitos</h2>
                <p style="margin-bottom: 30px;">Verificando se seu servidor atende aos requisitos...</p>
                
                <table class="requirements-table">
                    <thead>
                        <tr>
                            <th>Requisito</th>
                            <th>Necessário</th>
                            <th>Atual</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $requirements = checkRequirements();
                        $canProceed = true;
                        foreach ($requirements as $name => $req): 
                            if (!$req['status']) $canProceed = false;
                        ?>
                            <tr>
                                <td><?= $name ?></td>
                                <td><?= $req['required'] ?></td>
                                <td><?= $req['current'] ?></td>
                                <td class="<?= $req['status'] ? 'status-ok' : 'status-error' ?>">
                                    <?= $req['status'] ? '✓ OK' : '✗ Erro' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if ($canProceed): ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="check_requirements">
                        <button type="submit" class="btn btn-success">✓ Continuar para Configuração</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-danger">
                        <strong>Atenção!</strong> Alguns requisitos não foram atendidos. Corrija os problemas antes de continuar.
                    </div>
                <?php endif; ?>
                
            <?php elseif ($step == 2): ?>
                <!-- Etapa 2: Configuração do Banco -->
                <h2>Etapa 2: Configuração do Banco de Dados</h2>
                <p style="margin-bottom: 30px;">Configure a conexão com seu banco MySQL:</p>
                
                <form method="POST">
                    <input type="hidden" name="action" value="configure_database">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Host MySQL</label>
                            <input type="text" name="db_host" class="form-control" value="localhost" required>
                        </div>
                        <div class="form-group">
                            <label>Nome do Banco</label>
                            <input type="text" name="db_name" class="form-control" value="cantina_cartao" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Usuário MySQL</label>
                            <input type="text" name="db_user" class="form-control" value="root" required>
                        </div>
                        <div class="form-group">
                            <label>Senha MySQL</label>
                            <input type="password" name="db_pass" class="form-control" placeholder="Digite a senha do MySQL">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn">🗄️ Configurar Banco de Dados</button>
                </form>
                
            <?php elseif ($step == 3): ?>
                <!-- Etapa 3: Criar Admin -->
                <h2>Etapa 3: Criar Administrador</h2>
                <p style="margin-bottom: 30px;">Crie o primeiro usuário administrador:</p>
                
                <form method="POST">
                    <input type="hidden" name="action" value="create_admin">
                    
                    <div class="form-group">
                        <label>Nome Completo</label>
                        <input type="text" name="admin_nome" class="form-control" placeholder="Seu nome completo" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>CPF</label>
                            <input type="text" name="admin_cpf" class="form-control" id="cpf" placeholder="000.000.000-00" required>
                        </div>
                        <div class="form-group">
                            <label>Login</label>
                            <input type="text" name="admin_login" class="form-control" placeholder="admin" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Senha</label>
                        <input type="password" name="admin_senha" class="form-control" placeholder="Digite uma senha segura" required>
                    </div>
                    
                    <button type="submit" class="btn">👤 Criar Administrador</button>
                </form>
                
            <?php elseif ($step == 4): ?>
                <!-- Etapa 4: Finalizar -->
                <h2>Etapa 4: Finalização</h2>
                <p style="margin-bottom: 30px;">Criando arquivos e finalizando a instalação...</p>
                
                <form method="POST">
                    <input type="hidden" name="action" value="finish_installation">
                    <button type="submit" class="btn btn-success">🚀 Finalizar Instalação</button>
                </form>
                
            <?php else: ?>
                <!-- Etapa 5: Concluído -->
                <h2>🎉 Instalação Concluída!</h2>
                <div class="alert alert-success">
                    <strong>Parabéns!</strong> O sistema foi instalado com sucesso!
                </div>
                
                <h3 style="margin: 30px 0 20px 0;">Próximos Passos:</h3>
                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                    <ol style="padding-left: 20px; line-height: 1.8;">
                        <li>Acesse a área administrativa</li>
                        <li>Configure usuários e cartões</li>
                        <li><strong>Exclua este arquivo (install.php) por segurança</strong></li>
                    </ol>
                </div>
                
                <div style="text-align: center;">
                    <a href="admin_login.php" class="btn btn-success" style="margin-right: 15px;">🔐 Acessar Sistema</a>
                    <a href="index.php" class="btn">🏠 Página Inicial</a>
                </div>
                
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Máscara para CPF
        const cpfInput = document.getElementById('cpf');
        if (cpfInput) {
            cpfInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
                e.target.value = value;
            });
        }
    </script>
</body>
</html>