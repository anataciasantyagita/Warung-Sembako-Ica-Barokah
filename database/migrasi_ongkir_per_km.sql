-- Migrasi tarif ongkir Rp3.000 per KM.
-- Jalankan sekali pada database toko_sembako.

-- Samakan data yang tersimpan dengan hasil perhitungan jarak yang ada.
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

-- Tarif pada metode pengiriman juga diselaraskan dengan perhitungan baru.
UPDATE shipping_methods
SET base_cost = 0,
    cost_per_km = 3000;
