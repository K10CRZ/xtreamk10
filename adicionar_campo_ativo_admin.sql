ALTER TABLE admin ADD COLUMN ativo TINYINT(1) DEFAULT 1 COMMENT 'Status do revendedor: 1=Ativo, 0=Inativo';
UPDATE admin SET ativo = 1 WHERE ativo IS NULL;

