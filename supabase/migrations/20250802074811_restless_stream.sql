/*
  # Cập nhật bảng orders

  1. Thay đổi bảng orders
    - Thêm cột `full_name` để lưu tên người nhận
    - Thêm cột `phone` để lưu số điện thoại người nhận  
    - Thêm cột `notes` để lưu ghi chú đơn hàng
    - Cập nhật cột `status` với các trạng thái mới

  2. Bảo mật
    - Giữ nguyên các ràng buộc hiện có
*/

-- Thêm các cột mới vào bảng orders nếu chưa tồn tại
DO $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_name = 'orders' AND column_name = 'full_name'
  ) THEN
    ALTER TABLE orders ADD COLUMN full_name VARCHAR(100);
  END IF;
END $$;

DO $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_name = 'orders' AND column_name = 'phone'
  ) THEN
    ALTER TABLE orders ADD COLUMN phone VARCHAR(20);
  END IF;
END $$;

DO $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_name = 'orders' AND column_name = 'notes'
  ) THEN
    ALTER TABLE orders ADD COLUMN notes TEXT;
  END IF;
END $$;

-- Cập nhật enum status nếu cần
DO $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM pg_type t 
    JOIN pg_enum e ON t.oid = e.enumtypid  
    WHERE t.typname = 'order_status' AND e.enumlabel = 'confirmed'
  ) THEN
    ALTER TYPE order_status ADD VALUE 'confirmed';
  END IF;
EXCEPTION
  WHEN duplicate_object THEN null;
END $$;