ALTER TABLE products 
ADD COLUMN status ENUM('ACTIVE', 'COMPLETED') NOT NULL DEFAULT 'ACTIVE' AFTER note, 
ADD COLUMN completed_at TIMESTAMP NULL AFTER status, 
ADD COLUMN completed_by INT(11) NULL AFTER completed_at;

ALTER TABLE products 
ADD CONSTRAINT fk_prod_completed_by FOREIGN KEY (completed_by) REFERENCES users(id) ON DELETE SET NULL;
