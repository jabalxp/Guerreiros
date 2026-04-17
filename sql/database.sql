-- ============================================================
-- GUERREIROS OFFLINE - Modelagem de Banco de Dados
-- Luderia | Votuporanga-SP
-- Charset: utf8mb4 | Engine: InnoDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS guerreiros_offline
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE guerreiros_offline;

-- ============================================================
-- 1. USUÁRIOS
-- ============================================================
CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome_completo VARCHAR(150) NOT NULL,
  nome_usuario VARCHAR(60) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  celular VARCHAR(20) DEFAULT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  role ENUM('usuario', 'admin') NOT NULL DEFAULT 'usuario',
  pontos INT UNSIGNED NOT NULL DEFAULT 0,
  avatar VARCHAR(255) DEFAULT NULL,
  aceite_termos TINYINT(1) NOT NULL DEFAULT 0,
  aceite_termos_data DATETIME DEFAULT NULL,
  solicitacao_exclusao TINYINT(1) NOT NULL DEFAULT 0,
  solicitacao_exclusao_data DATETIME DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_nome_usuario (nome_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. SALAS
-- ============================================================
CREATE TABLE IF NOT EXISTS salas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  descricao TEXT DEFAULT NULL,
  capacidade INT UNSIGNED NOT NULL DEFAULT 10,
  ativa TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Salas padrão
INSERT INTO salas (nome, descricao, capacidade) VALUES
('Sala Principal', 'Espaço amplo para grupos grandes e eventos.', 20),
('Sala VIP', 'Sala reservada para experiências exclusivas.', 8),
('Sala de Tabuleiros', 'Ambiente dedicado a jogos de tabuleiro.', 12);

-- ============================================================
-- 3. CARDÁPIOS (Agrupador Principal)
-- ============================================================
CREATE TABLE IF NOT EXISTS cardapios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(200) NOT NULL,
  descricao TEXT DEFAULT NULL,
  tipo ENUM('jogos', 'comidas_bebidas') NOT NULL DEFAULT 'comidas_bebidas',
  data_inicio DATE DEFAULT NULL,
  data_fim DATE DEFAULT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_tipo (tipo),
  INDEX idx_datas (data_inicio, data_fim)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. ITENS DE CARDÁPIO (Blocos - Relação 1:N com cardapios)
-- ============================================================

-- 4a. Itens de Jogos
CREATE TABLE IF NOT EXISTS itens_jogos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cardapio_id INT UNSIGNED NOT NULL,
  titulo VARCHAR(200) NOT NULL,
  descricao TEXT DEFAULT NULL,
  imagem VARCHAR(255) DEFAULT NULL,
  categoria VARCHAR(100) DEFAULT NULL,
  min_jogadores INT UNSIGNED DEFAULT 1,
  max_jogadores INT UNSIGNED DEFAULT 10,
  ordem INT UNSIGNED NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_itens_jogos_cardapio
    FOREIGN KEY (cardapio_id) REFERENCES cardapios(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_cardapio (cardapio_id),
  INDEX idx_categoria (categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4b. Itens de Comidas/Bebidas
CREATE TABLE IF NOT EXISTS itens_comidas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cardapio_id INT UNSIGNED NOT NULL,
  nome VARCHAR(200) NOT NULL,
  descricao TEXT DEFAULT NULL,
  ingredientes TEXT DEFAULT NULL,
  preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  imagem VARCHAR(255) DEFAULT NULL,
  destaque_mes TINYINT(1) NOT NULL DEFAULT 0,
  ordem INT UNSIGNED NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_itens_comidas_cardapio
    FOREIGN KEY (cardapio_id) REFERENCES cardapios(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_cardapio (cardapio_id),
  INDEX idx_destaque (destaque_mes)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. RESERVAS
-- ============================================================
CREATE TABLE IF NOT EXISTS reservas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  sala_id INT UNSIGNED NOT NULL,
  data_reserva DATE NOT NULL,
  horario_inicio TIME NOT NULL,
  horario_fim TIME NOT NULL,
  status ENUM('pendente', 'confirmada', 'fila_espera', 'cancelada', 'expirada') NOT NULL DEFAULT 'pendente',
  posicao_fila INT UNSIGNED DEFAULT NULL,
  prazo_confirmacao DATETIME DEFAULT NULL,
  observacoes TEXT DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_reservas_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_reservas_sala
    FOREIGN KEY (sala_id) REFERENCES salas(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_usuario (usuario_id),
  INDEX idx_sala_data (sala_id, data_reserva),
  INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. TASKS (Gamificação)
-- ============================================================
CREATE TABLE IF NOT EXISTS tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(200) NOT NULL,
  descricao TEXT DEFAULT NULL,
  pontos INT UNSIGNED NOT NULL DEFAULT 0,
  tipo ENUM('diaria', 'semanal', 'especial') NOT NULL DEFAULT 'diaria',
  ativa TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. USER_TASKS (Relação N:N entre usuários e tasks)
-- ============================================================
CREATE TABLE IF NOT EXISTS user_tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  task_id INT UNSIGNED NOT NULL,
  concluida TINYINT(1) NOT NULL DEFAULT 0,
  pontos_atribuidos INT UNSIGNED NOT NULL DEFAULT 0,
  atribuido_por INT UNSIGNED DEFAULT NULL,
  data_conclusao DATETIME DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_tasks_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_user_tasks_task
    FOREIGN KEY (task_id) REFERENCES tasks(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_user_tasks_admin
    FOREIGN KEY (atribuido_por) REFERENCES usuarios(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_usuario (usuario_id),
  INDEX idx_task (task_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. LOGS LGPD (Auditoria de consentimento)
-- ============================================================
CREATE TABLE IF NOT EXISTS logs_lgpd (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED DEFAULT NULL,
  acao VARCHAR(100) NOT NULL,
  detalhes TEXT DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_usuario (usuario_id),
  INDEX idx_acao (acao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. COOKIES CONSENT
-- ============================================================
CREATE TABLE IF NOT EXISTS cookies_consent (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id VARCHAR(128) NOT NULL,
  usuario_id INT UNSIGNED DEFAULT NULL,
  consentimento TINYINT(1) NOT NULL DEFAULT 0,
  ip_address VARCHAR(45) DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_session (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- ADMIN PADRÃO (senha: admin123 - TROCAR EM PRODUÇÃO)
-- Hash gerado via password_hash('admin123', PASSWORD_BCRYPT)
-- ============================================================
INSERT INTO usuarios (nome_completo, nome_usuario, email, senha_hash, role, aceite_termos, aceite_termos_data)
VALUES (
  'Administrador',
  'admin',
  'admin@guerreirosoffline.com.br',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  'admin',
  1,
  NOW()
);
