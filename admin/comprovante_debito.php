<?php
// admin/comprovante_debito.php
require_once '../config/database.php';
require_once '../config/functions.php';

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Buscar dados do débito
$stmt = $db->prepare("
    SELECT d.*, cart.numero_cartao, cart.creditos, u.nome_completo, u.cpf, a.nome_completo as operador
    FROM debitos d 
    JOIN cartoes cart ON d.cartao_id = cart.id
    JOIN usuarios u ON cart.usuario_id = u.id
    JOIN admin_usuarios a ON d.operador_id = a.id
    WHERE d.id = ?
");
$stmt->execute([$id]);
$debito = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$debito) {
    die('Débito não encontrado!');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprovante de Débito</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: white; }
        .comprovante {
            max-width: 600px;
            margin: 20px auto;
            padding: 30px;
            border: 2px solid #333;
            border-radius: 10px;
            background: white;
        }
        .comprovante-header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .comprovante-info {
            margin: 20px 0;
        }
        .comprovante-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .comprovante-info td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .comprovante-info td:first-child {
            font-weight: bold;
            width: 40%;
        }
        .valor-destaque {
            font-size: 1.5em;
            color: #dc3545;
            font-weight: bold;
        }
        .saldo-destaque {
            font-size: 1.2em;
            color: #28a745;
            font-weight: bold;
        }
        @media print {
            .no-print { display: none; }
            .comprovante { margin: 0; border: none; }
        }
    </style>
</head>
<body>
    <div class="comprovante">
        <div class="comprovante-header">
            <h1><i class="fas fa-receipt"></i> COMPROVANTE DE DÉBITO</h1>
            <p>Sistema de Cartão - Cantina</p>
            <p>Comprovante Nº: <strong><?= str_pad($debito['id'], 6, '0', STR_PAD_LEFT) ?></strong></p>
        </div>
        
        <div class="comprovante-info">
            <table>
                <tr>
                    <td>Data/Hora da Operação:</td>
                    <td><?= date('d/m/Y às H:i:s', strtotime($debito['data_operacao'])) ?></td>
                </tr>
                <tr>
                    <td>Número do Cartão:</td>
                    <td><strong><?= $debito['numero_cartao'] ?></strong></td>
                </tr>
                <tr>
                    <td>Portador do Cartão:</td>
                    <td><?= htmlspecialchars($debito['nome_completo']) ?></td>
                </tr>
                <tr>
                    <td>CPF:</td>
                    <td><?= formatCPF($debito['cpf']) ?></td>
                </tr>
                <tr>
                    <td>Valor do Débito:</td>
                    <td><span class="valor-destaque">- <?= formatCurrency($debito['valor']) ?></span></td>
                </tr>
                <tr>
                    <td>Número do Pedido:</td>
                    <td><strong><?= htmlspecialchars($debito['numero_pedido']) ?></strong></td>
                </tr>
                <tr>
                    <td>Saldo Atual:</td>
                    <td><span class="saldo-destaque"><?= formatCurrency($debito['creditos']) ?></span></td>
                </tr>
                <tr>
                    <td>Operador:</td>
                    <td><?= htmlspecialchars($debito['operador']) ?></td>
                </tr>
            </table>
        </div>
        
        <div style="text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee;">
            <p style="font-size: 0.9em; color: #666;">
                <i class="fas fa-check-circle" style="color: #28a745;"></i>
                Débito realizado com sucesso!
            </p>
            <p style="font-size: 0.8em; color: #999;">
                Guarde este comprovante como comprovante da transação.
            </p>
        </div>
        
        <div class="no-print" style="text-align: center; margin-top: 30px;">
            <button onclick="window.print()" class="btn btn-success">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <a href="debitos.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</body>
</html>