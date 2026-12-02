-- ============================================================================
--  NucleoDeDados - schema do exemplo (MySQL 8)
--  Compatível com o backend FastAPI existente e com o backend PHP.
--
--  Uso:
--    sudo mysql < database/NucleoDeDados.sql
--  ou
--    mysql -u root -p < database/NucleoDeDados.sql
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `NucleoDeDados`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `NucleoDeDados`;

-- Usuário de aplicação (evita usar root na API)
CREATE USER IF NOT EXISTS 'nucleo'@'localhost' IDENTIFIED BY 'nucleo123';
ALTER USER 'nucleo'@'localhost' IDENTIFIED BY 'nucleo123';
GRANT ALL PRIVILEGES ON `NucleoDeDados`.* TO 'nucleo'@'localhost';
FLUSH PRIVILEGES;

-- ----------------------------------------------------------------------------
-- Tabelas (os nomes seguem exatamente o que o main.py do FastAPI usa)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `TdClientes` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `Documento` VARCHAR(30)  NULL,
  `Nome`      VARCHAR(150) NOT NULL,
  `Telefone`  VARCHAR(30)  NULL,
  `Email`     VARCHAR(150) NULL,
  `Endereco`  VARCHAR(255) NULL,
  `Estado`    CHAR(2)      NULL,
  PRIMARY KEY (`id`),
  KEY `idx_clientes_nome` (`Nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tdFornecedores` (
  `Id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `Documento` VARCHAR(30)  NULL,
  `Nome`      VARCHAR(150) NOT NULL,
  `Email`     VARCHAR(150) NULL,
  `Telefone`  VARCHAR(30)  NULL,
  `Endereco`  VARCHAR(255) NULL,
  `Estado`    CHAR(2)      NULL,
  PRIMARY KEY (`Id`),
  KEY `idx_fornecedores_nome` (`Nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tdProdutos` (
  `Id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `IdFornecedor` INT UNSIGNED NOT NULL,
  `Codigo`       VARCHAR(60)  NULL,
  `Nome`         VARCHAR(150) NULL,
  `Descricao`    VARCHAR(255) NULL,
  `Estoque`      INT NOT NULL DEFAULT 0,
  `preco`        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`Id`),
  KEY `idx_produtos_fornecedor` (`IdFornecedor`),
  CONSTRAINT `fk_produtos_fornecedor`
    FOREIGN KEY (`IdFornecedor`) REFERENCES `tdFornecedores` (`Id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tdVendas` (
  `Id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idCliente`  INT UNSIGNED NOT NULL,
  `idProduto`  INT UNSIGNED NOT NULL,
  `Quantidade` INT NOT NULL DEFAULT 1,
  `valor`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`Id`),
  KEY `idx_vendas_cliente` (`idCliente`),
  KEY `idx_vendas_produto` (`idProduto`),
  CONSTRAINT `fk_vendas_cliente`
    FOREIGN KEY (`idCliente`) REFERENCES `TdClientes` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_vendas_produto`
    FOREIGN KEY (`idProduto`) REFERENCES `tdProdutos` (`Id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- Dados de exemplo
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `TdClientes` (`id`,`Documento`,`Nome`,`Telefone`,`Email`,`Endereco`,`Estado`) VALUES
  (1,'123.456.789-00','Ana Souza',     '(11) 99999-1111','ana.souza@exemplo.com',   'Rua das Flores, 100','SP'),
  (2,'987.654.321-00','Bruno Lima',    '(21) 98888-2222','bruno.lima@exemplo.com',  'Av. Atlântica, 250',  'RJ'),
  (3,'111.222.333-44','Carla Mendes',  '(31) 97777-3333','carla.mendes@exemplo.com','Rua da Bahia, 900',   'MG');

INSERT IGNORE INTO `tdFornecedores` (`Id`,`Documento`,`Nome`,`Email`,`Telefone`,`Endereco`,`Estado`) VALUES
  (1,'12.345.678/0001-90','Distribuidora Alfa', 'contato@alfa.com',   '(11) 3333-1000','Rod. Anhanguera, km 20','SP'),
  (2,'98.765.432/0001-10','Metalúrgica Beta',   'vendas@beta.com',    '(41) 3222-2000','Rua Industrial, 45',   'PR');

INSERT IGNORE INTO `tdProdutos` (`Id`,`IdFornecedor`,`Codigo`,`Nome`,`Descricao`,`Estoque`,`preco`) VALUES
  (1,1,'P-001','Parafuso Sextavado','Parafuso aço inox 8mm',   500, 0.75),
  (2,1,'P-002','Porca Sextavada',   'Porca aço inox 8mm',      800, 0.45),
  (3,2,'P-003','Chapa de Aço',      'Chapa 1m x 2m, 3mm',       40, 189.90);

INSERT IGNORE INTO `tdVendas` (`Id`,`idCliente`,`idProduto`,`Quantidade`,`valor`) VALUES
  (1,1,1,100,75.00),
  (2,2,3,2,379.80),
  (3,3,2,50,22.50);
