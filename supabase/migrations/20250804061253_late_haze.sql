-- Query thêm 20 sản phẩm đa dạng cho Dũng Mobi
-- Chạy query này để thêm sản phẩm vào database

INSERT INTO products (name, description, price, discount_price, image, category_id, stock_quantity, is_featured) VALUES

-- ĐIỆN THOẠI (category_id = 1)
('iPhone 15 Pro Max', 'iPhone 15 Pro Max 256GB - Titanium tự nhiên với chip A17 Pro mạnh mẽ, camera 48MP chuyên nghiệp', 34990000, 33490000, 'iphone15promax.jpg', 1, 25, TRUE),

('Samsung Galaxy S24 Ultra', 'Galaxy S24 Ultra 512GB với S Pen tích hợp, camera 200MP, màn hình Dynamic AMOLED 2X 6.8 inch', 31990000, 29990000, 'galaxys24ultra.jpg', 1, 30, TRUE),

('iPhone 14 Plus', 'iPhone 14 Plus 128GB màu Tím - Màn hình 6.7 inch, camera kép 12MP, chip A15 Bionic', 24990000, 22990000, 'iphone14plus.jpg', 1, 40, FALSE),

('Xiaomi 14 Ultra', 'Xiaomi 14 Ultra với camera Leica 50MP, chip Snapdragon 8 Gen 3, sạc nhanh 90W', 26990000, 24990000, 'xiaomi14ultra.jpg', 1, 20, TRUE),

('OPPO Find X7 Pro', 'OPPO Find X7 Pro camera Hasselblad 50MP, chip Dimensity 9300, màn hình cong 6.82 inch', 23990000, 21990000, 'oppofindx7pro.jpg', 1, 35, FALSE),

('Vivo V30 Pro', 'Vivo V30 Pro camera selfie 50MP, chip Dimensity 8200, thiết kế mỏng nhẹ chỉ 7.45mm', 12990000, 11490000, 'vivov30pro.jpg', 1, 50, FALSE),

('Realme GT 5 Pro', 'Realme GT 5 Pro gaming phone với chip Snapdragon 8 Gen 3, RAM 16GB, sạc siêu nhanh 240W', 15990000, 14490000, 'realmegtpro.jpg', 1, 25, FALSE),

('Google Pixel 8 Pro', 'Google Pixel 8 Pro với AI photography, chip Tensor G3, camera 50MP với tính năng Magic Eraser', 21990000, 19990000, 'pixel8pro.jpg', 1, 15, TRUE),

-- PHỤ KIỆN (category_id = 2)
('AirPods Pro 2', 'AirPods Pro thế hệ 2 với chip H2, chống ồn chủ động, âm thanh không gian', 6490000, 5990000, 'airpodspro2.jpg', 2, 80, TRUE),

('Samsung Galaxy Buds2 Pro', 'Galaxy Buds2 Pro với 360 Audio, chống ồn thông minh, kháng nước IPX7', 4490000, 3990000, 'galaxybuds2pro.jpg', 2, 60, FALSE),

('Apple Watch Series 9', 'Apple Watch Series 9 GPS 45mm với chip S9, màn hình Retina Always-On', 10990000, 9990000, 'applewatch9.jpg', 2, 40, TRUE),

('Samsung Galaxy Watch 6', 'Galaxy Watch 6 44mm với theo dõi sức khỏe toàn diện, pin 40 giờ', 7990000, 6990000, 'galaxywatch6.jpg', 2, 35, FALSE),

-- SẠC VÀ CÁP (category_id = 3)
('Sạc nhanh Anker 67W', 'Sạc nhanh Anker PowerPort III 67W USB-C PD với công nghệ PowerIQ 3.0', 1290000, 990000, 'anker67w.jpg', 3, 100, FALSE),

('Cáp Lightning to USB-C', 'Cáp Lightning to USB-C chính hãng Apple dài 1m, hỗ trợ sạc nhanh và truyền dữ liệu', 690000, 590000, 'lightning-usbc.jpg', 3, 150, FALSE),

('Sạc không dây Belkin 15W', 'Đế sạc không dây Belkin BoostCharge Pro 15W với MagSafe cho iPhone', 1990000, 1690000, 'belkin15w.jpg', 3, 80, FALSE),

('Pin dự phòng Xiaomi 20000mAh', 'Pin sạc dự phòng Xiaomi Redmi 20000mAh với sạc nhanh 18W, 2 cổng USB', 890000, 690000, 'xiaomi20000.jpg', 3, 120, TRUE),

('Cáp USB-C to USB-C 100W', 'Cáp USB-C to USB-C hỗ trợ sạc nhanh 100W và truyền dữ liệu 10Gbps', 490000, 390000, 'usbc-usbc.jpg', 3, 200, FALSE),

-- ỐP LƯNG (category_id = 4)
('Ốp lưng iPhone 15 Pro Max Leather', 'Ốp lưng da thật Apple cho iPhone 15 Pro Max màu Midnight, bảo vệ toàn diện', 1690000, 1490000, 'iphone15-leather.jpg', 4, 60, FALSE),

('Ốp UAG Pathfinder Galaxy S24', 'Ốp lưng UAG Pathfinder cho Galaxy S24 Ultra chuẩn quân đội, chống sốc 4.3m', 1290000, 990000, 'uag-pathfinder.jpg', 4, 45, FALSE),

('Ốp MagSafe Clear iPhone 15', 'Ốp lưng trong suốt MagSafe cho iPhone 15 series, tương thích sạc không dây', 890000, 690000, 'magsafe-clear.jpg', 4, 100, TRUE);