-- Migrasi presisi jarak pengiriman ke satuan meter.
-- 0.001 KM = 1 meter, sehingga tarif Rp3.000/KM sama dengan Rp3/meter.
-- Jalankan sekali pada database toko_sembako.

ALTER TABLE deliveries
    MODIFY distance_km DECIMAL(10,3) NULL DEFAULT 0.000;

-- Samakan sementara ongkir lama dengan jarak yang tersimpan.
-- Penyesuaian jarak aktual dilakukan oleh migrasi_jarak_meter.php.
UPDATE deliveries d
JOIN orders o
    ON o.order_id = d.order_id
JOIN payments p
    ON p.order_id = d.order_id
SET d.shipping_cost = ROUND(d.distance_km * 3000, 0),
    o.shipping_cost = ROUND(d.distance_km * 3000, 0),
    o.total_amount = o.subtotal + ROUND(d.distance_km * 3000, 0) - o.discount,
    p.amount = o.subtotal + ROUND(d.distance_km * 3000, 0) - o.discount
WHERE d.distance_km IS NOT NULL AND d.distance_km >= 0;
