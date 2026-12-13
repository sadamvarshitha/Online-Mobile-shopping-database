INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'Samsung'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'Samsung Galaxy S25 Ultra', 129999.00, 25, '12GB', '256GB', '200MP', '5000mAh',
       'Flagship Samsung smartphone with a high-resolution camera and large display.', 'images/samsung_s23.jpg'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'Samsung Galaxy S25 Ultra');

INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'Samsung'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'Samsung Galaxy S25', 80999.00, 30, '12GB', '256GB', '50MP', '4000mAh',
       'Premium compact Samsung smartphone with an advanced multi-camera system.', 'images/samsung_s23.jpg'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'Samsung Galaxy S25');

INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'Samsung'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'Samsung Galaxy A56 5G', 39999.00, 40, '8GB', '128GB', '50MP', '5000mAh',
       'Mid-range Samsung 5G phone for everyday use.', 'images/samsung_s23.jpg'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'Samsung Galaxy A56 5G');

INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'Apple'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'Apple iPhone 16 Pro', 119900.00, 18, '8GB', '256GB', '48MP', '3582mAh',
       'Apple Pro smartphone with an advanced camera system and premium display.', 'images/iphone15.png'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'Apple iPhone 16 Pro');

INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'Apple'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'Apple iPhone 16', 79900.00, 22, '8GB', '128GB', '48MP', '3561mAh',
       'Apple smartphone with a dual-camera system and current-generation performance.', 'images/iphone15.png'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'Apple iPhone 16');

INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'OnePlus'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'OnePlus 13', 69999.00, 28, '12GB', '256GB', '50MP', '6000mAh',
       'OnePlus flagship smartphone with a large battery and triple-camera system.', 'images/oneplus12.png'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'OnePlus 13');

INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'OnePlus'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'OnePlus Nord 5', 31999.00, 35, '8GB', '128GB', '50MP', '5500mAh',
       'OnePlus Nord 5G smartphone with fast charging and a bright display.', 'images/OnePlus_nord5.jpg'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'OnePlus Nord 5');

INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'Xiaomi'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'Xiaomi 15', 64999.00, 20, '12GB', '256GB', '50MP', '5240mAh',
       'Compact Xiaomi flagship smartphone with a high-performance processor.', 'images/redmi13.png'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'Xiaomi 15');

INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'Xiaomi'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'Redmi Note 14 Pro+ 5G', 29999.00, 38, '8GB', '256GB', '200MP', '5110mAh',
       'Redmi 5G phone with a high-resolution camera and fast charging.', 'images/redmi13.png'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'Redmi Note 14 Pro+ 5G');

INSERT INTO mobiles
    (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
SELECT (SELECT MIN(brand_id) FROM brands WHERE brand_name = 'Realme'),
       (SELECT MIN(category_id) FROM categories WHERE category_name = 'Smartphone'),
       'Realme GT 7 Pro', 57999.00, 24, '12GB', '256GB', '50MP', '5800mAh',
       'Realme performance smartphone with a high-refresh-rate display.', 'images/realme12pro.png'
WHERE NOT EXISTS (SELECT 1 FROM mobiles WHERE name = 'Realme GT 7 Pro');
