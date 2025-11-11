<?php
// admin/comprovante_credito.php
require_once '../config/database.php';
require_once '../config/functions.php';

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Buscar dados do crédito
$stmt = $db->prepare("
    SELECT c.*, cart.numero_cartao, u.nome_completo, u.cpf, a.nome_completo as operador
    FROM creditos c 
    JOIN cartoes cart ON c.cartao_id = cart.id
    JOIN usuarios u ON cart.usuario_id = u.id
    JOIN admin_usuarios a ON c.operador_id = a.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$credito = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$credito) {
    die('Crédito não encontrado!');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprovante de Crédito</title>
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
            <h1><i class="fas fa-receipt"></i> COMPROVANTE DE CRÉDITO</h1>
            <p>Sistema de Cartão - Cantina</p>
            <p>Comprovante Nº: <strong><?= str_pad($credito['id'], 6, '0', STR_PAD_LEFT) ?></strong></p>
        </div>
        
        <div class="comprovante-info">
            <table>
                <tr>
                    <td>Data/Hora da Operação:</td>
                    <td><?= date('d/m/Y às H:i:s', strtotime($credito['data_operacao'])) ?></td>
                </tr>
                <tr>
                    <td>Número do Cartão:</td>
                    <td><strong><?= $credito['numero_cartao'] ?></strong></td>
                </tr>
                <tr>
                    <td>Portador do Cartão:</td>
                    <td><?= htmlspecialchars($credito['nome_completo']) ?></td>
                </tr>
                <tr>
                    <td>CPF:</td>
                    <td><?= formatCPF($credito['cpf']) ?></td>
                </tr>
                <tr>
                    <td>Valor do Crédito:</td>
                    <td><span class="valor-destaque"><?= formatCurrency($credito['valor']) ?></span></td>
                </tr>
                <tr>
                    <td>Forma de Pagamento:</td>
                    <td><?= $credito['forma_pagamento'] ?></td>
                </tr>
                <tr>
                    <td>Operador:</td>
                    <td><?= htmlspecialchars($credito['operador']) ?></td>
                </tr>
            </table>
        </div>
        
        <div style="text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee;">
            <p style="font-size: 0.9em; color: #666;">
                <i class="fas fa-check-circle" style="color: #28a745;"></i>
                Transação realizada com sucesso!
            </p>
            <p style="font-size: 0.8em; color: #999;">
                Guarde este comprovante como comprovante de pagamento.
            </p>
        </div>
        
        <div class="no-print" style="text-align: center; margin-top: 30px;">
            <button onclick="window.print()" class="btn btn-success">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <a href="creditos.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</body>
</html>