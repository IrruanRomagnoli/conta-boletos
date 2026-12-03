-- Conta Boletos: esquema MySQL. Rode com: php bin/criar_banco.php
CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  firebase_uid VARCHAR(128) NULL UNIQUE,  -- a conta no Firebase (o login é todo pelo Firebase)
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS razoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  nome VARCHAR(120) NOT NULL,
  observacao TEXT NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boletos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  razao_id INT NOT NULL,
  beneficiario VARCHAR(160) NOT NULL,
  valor_centavos BIGINT NOT NULL,        -- centavos, sem erro de arredondamento
  vencimento DATE NOT NULL,
  pagamento_efetivo DATE NOT NULL,       -- próximo dia útil quando vence em fim de semana/feriado
  pago TINYINT(1) NOT NULL DEFAULT 0,
  pago_em DATE NULL,                     -- dia em que tocou "Marcar como pago" (para o "Pago no mês")
  linha_digitavel CHAR(47) NULL,
  codigo_barras CHAR(44) NULL,
  FOREIGN KEY (razao_id) REFERENCES razoes(id) ON DELETE CASCADE,
  INDEX (pagamento_efetivo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inscricoes_push (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  endpoint VARCHAR(500) NOT NULL UNIQUE,
  p256dh VARCHAR(200) NOT NULL,
  auth VARCHAR(100) NOT NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
