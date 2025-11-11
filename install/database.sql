-- install/database.sql
-- Script SQL para instalação automática do Sistema de Cartão Cantina

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- Tabela de usuários comuns (portadores de cartão)
CREATE TABLE `usuarios` (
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
  UNIQUE KEY `email` (`email`),
  KEY `idx_usuario_cpf` (`cpf`),
  KEY `idx_usuario_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Tabela de usuários administradores do sistema
CREATE TABLE `admin_usuarios` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Tabela de cartões
CREATE TABLE `cartoes` (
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
  KEY `idx_cartao_numero` (`numero_cartao`),
  CONSTRAINT `cartoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Tabela de créditos
CREATE TABLE `creditos` (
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
  KEY `idx_creditos_data` (`data_operacao`),
  CONSTRAINT `creditos_ibfk_1` FOREIGN KEY (`cartao_id`) REFERENCES `cartoes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `creditos_ibfk_2` FOREIGN KEY (`operador_id`) REFERENCES `admin_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Tabela de débitos
CREATE TABLE `debitos` (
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
  KEY `idx_debitos_data` (`data_operacao`),
  CONSTRAINT `debitos_ibfk_1` FOREIGN KEY (`cartao_id`) REFERENCES `cartoes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `debitos_ibfk_2` FOREIGN KEY (`operador_id`) REFERENCES `admin_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Tabela de solicitações de crédito
CREATE TABLE `solicitacoes_credito` (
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
  KEY `idx_solicitacoes_status` (`status`),
  KEY `idx_solicitacoes_data` (`data_solicitacao`),
  CONSTRAINT `solicitacoes_credito_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `solicitacoes_credito_ibfk_2` FOREIGN KEY (`cartao_id`) REFERENCES `cartoes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `solicitacoes_credito_ibfk_3` FOREIGN KEY (`admin_id`) REFERENCES `admin_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Tabela de logs de acesso
CREATE TABLE `logs_acesso` (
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
  KEY `idx_logs_data` (`data_acesso`),
  KEY `idx_logs_tipo` (`tipo_usuario`),
  CONSTRAINT `logs_acesso_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `logs_acesso_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admin_usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Tabela de configurações do sistema (para futuras implementações)
CREATE TABLE `configuracoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `chave` varchar(100) NOT NULL,
  `valor` text,
  `descricao` varchar(255) DEFAULT NULL,
  `tipo` enum('string','number','boolean','json') NOT NULL DEFAULT 'string',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Inserir configurações padrão
INSERT INTO `configuracoes` (`chave`, `valor`, `descricao`, `tipo`) VALUES
('site_name', 'Sistema de Cartão - Cantina', 'Nome do sistema', 'string'),
('site_version', '1.0.0', 'Versão do sistema', 'string'),
('min_credit_value', '1.00', 'Valor mínimo de crédito', 'number'),
('max_credit_value', '1000.00', 'Valor máximo de crédito', 'number'),
('min_debit_value', '0.50', 'Valor mínimo de débito', 'number'),
('notification_timeout', '5000', 'Timeout das notificações em ms', 'number'),
('records_per_page', '50', 'Registros por página nos relatórios', 'number'),
('enable_user_registration', 'false', 'Permitir auto-registro de usuários', 'boolean'),
('require_email_verification', 'false', 'Exigir verificação de email', 'boolean'),
('auto_backup_enabled', 'false', 'Backup automático habilitado', 'boolean'),
('backup_frequency', '86400', 'Frequência de backup em segundos', 'number'),
('session_timeout', '3600', 'Timeout da sessão em segundos', 'number'),
('max_login_attempts', '3', 'Máximo de tentativas de login', 'number'),
('lockout_time', '900', 'Tempo de bloqueio após tentativas em segundos', 'number'),
('enable_access_log', 'true', 'Habilitar log de acesso', 'boolean'),
('enable_transaction_log', 'true', 'Habilitar log de transações', 'boolean');

-- Inserir formas de pagamento padrão (para futuras implementações)
CREATE TABLE `formas_pagamento` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `ativo` boolean NOT NULL DEFAULT TRUE,
  `ordem` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

INSERT INTO `formas_pagamento` (`nome`, `ordem`) VALUES
('Cartão Crédito', 1),
('Débito', 2),
('Pix', 3),
('Dinheiro', 4),
('Outros', 5),
('Solicitação Aprovada', 6);

-- Views úteis para relatórios
CREATE VIEW `view_transacoes_completas` AS
SELECT 
    'credito' as tipo,
    c.id,
    c.data_operacao,
    c.valor,
    cart.numero_cartao,
    u.nome_completo as usuario_nome,
    u.cpf as usuario_cpf,
    a.nome_completo as operador_nome,
    c.forma_pagamento,
    NULL as numero_pedido
FROM creditos c
JOIN cartoes cart ON c.cartao_id = cart.id
JOIN usuarios u ON cart.usuario_id = u.id
JOIN admin_usuarios a ON c.operador_id = a.id

UNION ALL

SELECT 
    'debito' as tipo,
    d.id,
    d.data_operacao,
    d.valor,
    cart.numero_cartao,
    u.nome_completo as usuario_nome,
    u.cpf as usuario_cpf,
    a.nome_completo as operador_nome,
    'Débito' as forma_pagamento,
    d.numero_pedido
FROM debitos d
JOIN cartoes cart ON d.cartao_id = cart.id
JOIN usuarios u ON cart.usuario_id = u.id
JOIN admin_usuarios a ON d.operador_id = a.id;

-- View para estatísticas do dashboard
CREATE VIEW `view_estatisticas_dashboard` AS
SELECT 
    (SELECT COUNT(*) FROM usuarios) as total_usuarios,
    (SELECT COUNT(*) FROM cartoes WHERE status = 'ativo') as cartoes_ativos,
    (SELECT COUNT(*) FROM cartoes WHERE status = 'inativo') as cartoes_inativos,
    (SELECT COALESCE(SUM(valor), 0) FROM creditos WHERE DATE(data_operacao) = CURDATE()) as creditos_hoje,
    (SELECT COALESCE(SUM(valor), 0) FROM debitos WHERE DATE(data_operacao) = CURDATE()) as debitos_hoje,
    (SELECT COALESCE(SUM(creditos), 0) FROM cartoes WHERE status = 'ativo') as saldo_total,
    (SELECT COUNT(*) FROM solicitacoes_credito WHERE status = 'pendente') as solicitacoes_pendentes;

-- Triggers para auditoria
DELIMITER ;;

-- Trigger para log de alterações em cartões
CREATE TRIGGER `tr_cartoes_update` AFTER UPDATE ON `cartoes`
FOR EACH ROW
BEGIN
    IF OLD.creditos != NEW.creditos THEN
        INSERT INTO logs_acesso (admin_id, tipo_usuario, data_acesso, ip_address, user_agent) 
        VALUES (NULL, 'admin', NOW(), 'SYSTEM', CONCAT('Saldo alterado - Cartão: ', NEW.numero_cartao, ' - De: ', OLD.creditos, ' Para: ', NEW.creditos));
    END IF;
END;;

-- Trigger para validação de saldo antes de débito
CREATE TRIGGER `tr_debitos_insert` BEFORE INSERT ON `debitos`
FOR EACH ROW
BEGIN
    DECLARE saldo_atual DECIMAL(10,2);
    SELECT creditos INTO saldo_atual FROM cartoes WHERE id = NEW.cartao_id;
    
    IF saldo_atual < NEW.valor THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Saldo insuficiente para realizar o débito';
    END IF;
END;;

DELIMITER ;

-- Índices adicionais para performance
CREATE INDEX `idx_creditos_cartao_data` ON `creditos` (`cartao_id`, `data_operacao`);
CREATE INDEX `idx_debitos_cartao_data` ON `debitos` (`cartao_id`, `data_operacao`);
CREATE INDEX `idx_usuarios_nome` ON `usuarios` (`nome_completo`);
CREATE INDEX `idx_cartoes_status` ON `cartoes` (`status`);
CREATE INDEX `idx_solicitacoes_usuario_status` ON `solicitacoes_credito` (`usuario_id`, `status`);

COMMIT;