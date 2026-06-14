-- mysql -u root kip_zofuu < sql/seed.sql

INSERT INTO products (title, description, price, category, brand, image) VALUES
('Aviator Classic', 'Те самые авиаторы. Тонкая металлическая оправа, поляризованные линзы.', 13900, 'sun', 'Ray-Ban', 'uploads/aviator.jpg'),
('Wayfarer', 'Культовая форма. Чёрный ацетат, классические зелёные линзы.', 12500, 'sun', 'Ray-Ban', 'uploads/wayfarer.jpg'),
('Holbrook', 'Прямоугольная форма для активного дня. Линзы Prizm.', 14990, 'sun', 'Oakley', 'uploads/holbrook.jpg'),
('PO0649', 'Тонкая круглая оправа. Винтаж в современном исполнении.', 22500, 'sun', 'Persol', 'uploads/persol.jpg'),
('Cat Eye 1054', 'Женская оправа в форме кошачьего глаза.', 8990, 'sun', 'Carrera', 'uploads/cateye.jpg'),
('Round Optic 01', 'Круглая оптическая оправа из ацетата. Линзы заказываются отдельно.', 6900, 'optic', 'No-name', 'uploads/round.jpg');

-- размеры (для очков обычно One Size, иногда S/M/L по ширине)
INSERT INTO product_sizes (product_id, size, stock) VALUES (1,'One Size',5);
INSERT INTO product_sizes (product_id, size, stock) VALUES (2,'One Size',8);
-- холбрук бывает в двух ширинах
INSERT INTO product_sizes (product_id, size, stock) VALUES (3,'M',3),(3,'L',2);
INSERT INTO product_sizes (product_id, size, stock) VALUES (4,'One Size',2);
-- кошачий глаз тоже разная ширина
INSERT INTO product_sizes (product_id, size, stock) VALUES (5,'S',4),(5,'M',3);
-- круглая — закончились, чтобы видно было поведение
INSERT INTO product_sizes (product_id, size, stock) VALUES (6,'One Size',0);

-- админа создаст /init_admin.php (admin@zofuu.local / admin123)
