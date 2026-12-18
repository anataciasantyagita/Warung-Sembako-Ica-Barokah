-- Migrasi fitur pengembalian barang dan refund.
-- Aman dijalankan pada tabel yang sudah ada; tidak menghapus tabel/data lama.

ALTER TABLE returns
    MODIFY COLUMN status ENUM(
        'pending',
        'approved',
        'waiting_refund',
        'rejected',
        'processing',
        'completed'
    ) NOT NULL DEFAULT 'pending',
    ADD COLUMN IF NOT EXISTS refund_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER status,
    ADD COLUMN IF NOT EXISTS bank_name VARCHAR(100) NULL AFTER refund_amount,
    ADD COLUMN IF NOT EXISTS account_number VARCHAR(100) NULL AFTER bank_name,
    ADD COLUMN IF NOT EXISTS account_holder VARCHAR(100) NULL AFTER account_number,
    ADD COLUMN IF NOT EXISTS evidence_file VARCHAR(255) NULL AFTER account_holder,
    ADD COLUMN IF NOT EXISTS refund_proof VARCHAR(255) NULL AFTER evidence_file,
    ADD COLUMN IF NOT EXISTS approved_at DATETIME NULL AFTER refund_proof,
    ADD COLUMN IF NOT EXISTS refunded_at DATETIME NULL AFTER approved_at,
    ADD COLUMN IF NOT EXISTS completed_at DATETIME NULL AFTER refunded_at;

ALTER TABLE return_items
    ADD COLUMN IF NOT EXISTS order_item_id INT NULL AFTER return_id,
    ADD COLUMN IF NOT EXISTS product_name VARCHAR(150) NULL AFTER product_id,
    ADD COLUMN IF NOT EXISTS price DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER product_name,
    ADD COLUMN IF NOT EXISTS subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER quantity,
    ADD INDEX IF NOT EXISTS idx_return_items_order_item (order_item_id),
    ADD UNIQUE KEY IF NOT EXISTS uq_return_item (return_id, order_item_id);

-- Data penjemputan barang oleh kurir toko.
ALTER TABLE returns
    ADD COLUMN IF NOT EXISTS pickup_name VARCHAR(150) NULL AFTER completed_at,
    ADD COLUMN IF NOT EXISTS pickup_phone VARCHAR(30) NULL AFTER pickup_name,
    ADD COLUMN IF NOT EXISTS pickup_address TEXT NULL AFTER pickup_phone;
