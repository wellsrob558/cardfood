<?php
session_start();

function checkAdminLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../admin_login.php');
        exit();
    }
}

function checkUserLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../user_login.php');
        exit();
    }
}

function formatCurrency($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

function formatCPF($cpf) {
    return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf);
}

function generateCardNumber() {
    return date('Y') . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
}

function logAccess($db, $userId = null, $adminId = null, $type) {
    $stmt = $db->prepare('INSERT INTO logs_acesso (usuario_id, admin_id, tipo_usuario, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $adminId, $type, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
}
