-- Helpdesk: estrutura do banco
-- Rode este arquivo uma vez (phpMyAdmin > Importar, ou: mysql -u root < database/schema.sql)

CREATE DATABASE IF NOT EXISTS helpdesk
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE helpdesk;

CREATE TABLE IF NOT EXISTS usuarios (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL UNIQUE,
  senha_hash  VARCHAR(255) NOT NULL,
  perfil      ENUM('usuario', 'tecnico') NOT NULL DEFAULT 'usuario',
  criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS chamados (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo          VARCHAR(150) NOT NULL,
  descricao       TEXT NOT NULL,
  categoria       ENUM('acesso', 'sistema', 'hardware', 'outro') NOT NULL,
  prioridade      ENUM('baixa', 'media', 'alta') NOT NULL DEFAULT 'media',
  status          ENUM('aberto', 'em_andamento', 'resolvido') NOT NULL DEFAULT 'aberto',
  solicitante_id  INT UNSIGNED NOT NULL,
  tecnico_id      INT UNSIGNED NULL,
  criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  resolvido_em    DATETIME NULL,
  CONSTRAINT fk_chamado_solicitante FOREIGN KEY (solicitante_id) REFERENCES usuarios (id),
  CONSTRAINT fk_chamado_tecnico     FOREIGN KEY (tecnico_id)     REFERENCES usuarios (id) ON DELETE SET NULL,
  INDEX idx_chamados_status (status),
  INDEX idx_chamados_solicitante (solicitante_id)
) ENGINE=InnoDB;

-- Histórico do chamado: comentários das pessoas e registros automáticos (mudança de status etc.)
CREATE TABLE IF NOT EXISTS comentarios (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chamado_id  INT UNSIGNED NOT NULL,
  autor_id    INT UNSIGNED NOT NULL,
  texto       TEXT NOT NULL,
  tipo        ENUM('comentario', 'sistema') NOT NULL DEFAULT 'comentario',
  criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comentario_chamado FOREIGN KEY (chamado_id) REFERENCES chamados (id) ON DELETE CASCADE,
  CONSTRAINT fk_comentario_autor   FOREIGN KEY (autor_id)   REFERENCES usuarios (id),
  INDEX idx_comentarios_chamado (chamado_id)
) ENGINE=InnoDB;
