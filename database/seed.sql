PRAGMA foreign_keys = ON;

INSERT INTO users (id, full_name, email, password_hash, role) VALUES
                                                                  (1, 'Туревич Дмитро Олексійович', 'manager@pcstore.ua', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager'),
                                                                  (2, 'Коваленко Андрій Ігорович', 'buyer@example.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

INSERT INTO categories (id, slug, name, sort_order) VALUES
                                                        (1, 'cpu', 'Процесори', 1),
                                                        (2, 'motherboard', 'Материнські плати', 2),
                                                        (3, 'ram', 'Оперативна памʼять', 3),
                                                        (4, 'gpu', 'Відеокарти', 4),
                                                        (5, 'storage', 'Накопичувачі SSD', 5),
                                                        (6, 'psu', 'Блоки живлення', 6),
                                                        (7, 'case', 'Корпуси', 7),
                                                        (8, 'cooler', 'Системи охолодження', 8);

INSERT INTO components (id, category_id, sku, brand, model, price, stock_qty, socket, ram_type, form_factor, tdp_watts, psu_wattage, length_mm, height_mm, capacity_gb, description) VALUES
                                                                                                                                                                                         (1, 1, 'CPU-AMD-7600', 'AMD', 'Ryzen 5 7600', 8499.00, 12, 'AM5', 'DDR5', NULL, 65, NULL, NULL, NULL, NULL, '6 ядер / 12 потоків, 3.8–5.1 ГГц, кеш L3 32 МБ, вбудована графіка Radeon'),
                                                                                                                                                                                         (2, 1, 'CPU-AMD-7800X3D', 'AMD', 'Ryzen 7 7800X3D', 16999.00, 5, 'AM5', 'DDR5', NULL, 120, NULL, NULL, NULL, NULL, '8 ядер / 16 потоків, 96 МБ 3D V-Cache, ігровий процесор AM5'),
                                                                                                                                                                                         (3, 1, 'CPU-INT-14600KF', 'Intel', 'Core i5-14600KF', 11299.00, 8, 'LGA1700', 'DDR5', NULL, 181, NULL, NULL, NULL, NULL, '14 ядер (6P+8E) / 20 потоків, до 5.3 ГГц, розблокований множник'),
                                                                                                                                                                                         (4, 1, 'CPU-INT-12400F', 'Intel', 'Core i5-12400F', 4899.00, 15, 'LGA1700', 'DDR4', NULL, 65, NULL, NULL, NULL, NULL, '6 ядер / 12 потоків, 2.5–4.4 ГГц, базовий ігровий процесор'),

                                                                                                                                                                                         (5, 2, 'MB-ASUS-B650P', 'ASUS', 'TUF GAMING B650-PLUS', 7899.00, 7, 'AM5', 'DDR5', 'ATX', 25, NULL, NULL, NULL, NULL, 'Чипсет AMD B650, 4x DDR5 до 128 ГБ, PCIe 5.0 M.2, 2.5G Ethernet'),
                                                                                                                                                                                         (6, 2, 'MB-MSI-B650M', 'MSI', 'PRO B650M-P', 4999.00, 10, 'AM5', 'DDR5', 'Micro-ATX', 20, NULL, NULL, NULL, NULL, 'Компактна плата Micro-ATX на B650, 4x DDR5, 2 слоти M.2'),
                                                                                                                                                                                         (7, 2, 'MB-GIG-B760D5', 'Gigabyte', 'B760 GAMING X AX', 6799.00, 6, 'LGA1700', 'DDR5', 'ATX', 25, NULL, NULL, NULL, NULL, 'Чипсет Intel B760, підтримка DDR5, Wi-Fi 6E, радіатори VRM'),
                                                                                                                                                                                         (8, 2, 'MB-ASR-B660D4', 'ASRock', 'B660M Pro RS', 4199.00, 9, 'LGA1700', 'DDR4', 'Micro-ATX', 20, NULL, NULL, NULL, NULL, 'Чипсет Intel B660, підтримка DDR4, форм-фактор Micro-ATX'),

                                                                                                                                                                                         (9, 3, 'RAM-KNG-32D5', 'Kingston', 'Fury Beast Black 32GB (2x16GB) DDR5-6000', 4699.00, 14, NULL, 'DDR5', 'DIMM', 10, NULL, NULL, NULL, 32, 'Двоканальний комплект DDR5 6000 МТ/с, CL36, AMD EXPO / Intel XMP'),
                                                                                                                                                                                         (10, 3, 'RAM-COR-16D4', 'Corsair', 'Vengeance LPX 16GB (2x8GB) DDR4-3200', 1799.00, 20, NULL, 'DDR4', 'DIMM', 8, NULL, NULL, NULL, 16, 'Комплект DDR4 3200 МТ/с, CL16, низькопрофільні радіатори'),

                                                                                                                                                                                         (11, 4, 'GPU-ASUS-4060', 'ASUS', 'Dual GeForce RTX 4060 OC 8GB', 13999.00, 9, NULL, NULL, 'PCIe 4.0 x8', 115, NULL, 227, NULL, 8, '8 ГБ GDDR6, DLSS 3, компактна двовентиляторна система (227 мм)'),
                                                                                                                                                                                         (12, 4, 'GPU-SAP-7800XT', 'Sapphire', 'PULSE Radeon RX 7800 XT 16GB', 22499.00, 4, NULL, NULL, 'PCIe 4.0 x16', 263, NULL, 280, NULL, 16, '16 ГБ GDDR6, шина 256 біт, довжина 280 мм'),
                                                                                                                                                                                         (13, 4, 'GPU-GIG-4070TIS', 'Gigabyte', 'GeForce RTX 4070 Ti SUPER GAMING OC 16GB', 36999.00, 3, NULL, NULL, 'PCIe 4.0 x16', 285, NULL, 300, NULL, 16, '16 ГБ GDDR6X, тривентиляторна система WINDFORCE, довжина 300 мм'),

                                                                                                                                                                                         (14, 5, 'SSD-SAM-990P1', 'Samsung', '990 PRO 1TB NVMe M.2', 4399.00, 16, NULL, NULL, 'M.2 2280', 6, NULL, NULL, NULL, 1000, 'PCIe 4.0 x4 NVMe, читання до 7450 МБ/с, запис до 6900 МБ/с'),
                                                                                                                                                                                         (15, 5, 'SSD-CRU-T5001', 'Crucial', 'T500 1TB PCIe Gen4 NVMe M.2', 3699.00, 11, NULL, NULL, 'M.2 2280', 5, NULL, NULL, NULL, 1000, 'PCIe 4.0 x4 NVMe з буфером DRAM, швидкість читання до 7300 МБ/с'),

                                                                                                                                                                                         (16, 6, 'PSU-BQ-550', 'be quiet!', 'System Power 10 550W', 2499.00, 10, NULL, NULL, 'ATX', 0, 550, NULL, NULL, NULL, 'Сертифікат 80 PLUS Bronze, тихий 120-мм вентилятор'),
                                                                                                                                                                                         (17, 6, 'PSU-MSI-850G', 'MSI', 'MPG A850G PCIE5 850W', 5899.00, 6, NULL, NULL, 'ATX 3.0', 0, 850, NULL, NULL, NULL, '80 PLUS Gold, повністю модульний, кабель 12VHPWR для сучасних GPU'),

                                                                                                                                                                                         (18, 7, 'CASE-FRAC-POP', 'Fractal Design', 'Pop Air Black TG Clear Tint', 4299.00, 7, NULL, NULL, 'ATX', 5, NULL, 405, 170, NULL, 'Mid-Tower (ATX / Micro-ATX / Mini-ITX), GPU до 405 мм, кулер до 170 мм'),
                                                                                                                                                                                         (19, 7, 'CASE-DEEP-MAC', 'DeepCool', 'MACUBE 110 Black', 2199.00, 8, NULL, NULL, 'Micro-ATX', 5, NULL, 290, 165, NULL, 'Компактний Mini-Tower (лише Micro-ATX / Mini-ITX), GPU до 290 мм, кулер до 165 мм'),

                                                                                                                                                                                         (20, 8, 'COOL-ID-224', 'ID-COOLING', 'SE-224-XTS Black', 1199.00, 18, 'AM5,LGA1700', NULL, 'Tower', 5, NULL, NULL, 151, NULL, 'Баштовий кулер, 4 теплові трубки, висота 151 мм, TDP до 220 Вт'),
                                                                                                                                                                                         (21, 8, 'COOL-BQ-DRP5', 'be quiet!', 'Dark Rock Pro 5', 4199.00, 4, 'AM5,LGA1700', NULL, 'Dual-Tower', 8, NULL, NULL, 168, NULL, 'Двосекційна башта, висота 168 мм, для гарячих процесорів');

INSERT INTO builds (id, user_id, title, total_price, estimated_wattage, is_compatible) VALUES
    (1, 2, 'Оптимальна ігрова збірка AM5 (1440p)', 58692.00, 378, 1);

INSERT INTO build_items (build_id, component_id, quantity) VALUES
                                                               (1, 1, 1),
                                                               (1, 5, 1),
                                                               (1, 9, 1),
                                                               (1, 12, 1),
                                                               (1, 15, 1),
                                                               (1, 17, 1),
                                                               (1, 18, 1),
                                                               (1, 20, 1);

INSERT INTO orders (id, user_id, customer_name, customer_phone, customer_email, delivery_address, status, total_amount) VALUES
    (1, 2, 'Коваленко Андрій Ігорович', '+380671234567', 'buyer@example.com', 'м. Львів, вул. Степана Бандери, 12', 'confirmed', 13198.00);

INSERT INTO order_items (order_id, component_id, quantity, unit_price) VALUES
                                                                           (1, 1, 1, 8499.00),
                                                                           (1, 9, 1, 4699.00);