-- Script para adicionar campo 'ativo' na tabela clientes
-- Execute este comando no seu banco de dados MySQL

ALTER TABLE clientes ADD COLUMN ativo TINYINT(1) DEFAULT 1 COMMENT 'Status do cliente: 1=Ativo, 0=Inativo';

-- Atualizar todos os clientes existentes para ativo por padrão
UPDATE clientes SET ativo = 1 WHERE ativo IS NULL;

