USE daily_greens;

SET @days = IFNULL(GREATEST(DATEDIFF(CURDATE() - INTERVAL 1 DAY, (SELECT MAX(created_at) FROM orders)), 0), 0);

UPDATE orders SET created_at = created_at + INTERVAL @days DAY,
                  delivered_at = delivered_at + INTERVAL @days DAY,
                  received_at = received_at + INTERVAL @days DAY;
UPDATE customers SET created_at = created_at + INTERVAL @days DAY,
                     notif_seen_at = notif_seen_at + INTERVAL @days DAY;
UPDATE customer_addresses SET created_at = created_at + INTERVAL @days DAY;
UPDATE reviews SET created_at = created_at + INTERVAL @days DAY;
UPDATE return_requests SET created_at = created_at + INTERVAL @days DAY,
                           decided_at = decided_at + INTERVAL @days DAY;
UPDATE contact_messages SET created_at = created_at + INTERVAL @days DAY,
                            replied_at = replied_at + INTERVAL @days DAY;
UPDATE notifications SET created_at = created_at + INTERVAL @days DAY;
UPDATE admin_logs SET created_at = created_at + INTERVAL @days DAY;
UPDATE favorites SET created_at = created_at + INTERVAL @days DAY;
UPDATE stock_alerts SET created_at = created_at + INTERVAL @days DAY;
UPDATE newsletter_subscribers SET created_at = created_at + INTERVAL @days DAY;
UPDATE wallet SET updated_at = updated_at + INTERVAL @days DAY;
UPDATE wallet_transactions SET created_at = created_at + INTERVAL @days DAY;
UPDATE products SET expiry_date = expiry_date + INTERVAL @days DAY WHERE expiry_date IS NOT NULL;
UPDATE vouchers SET created_at = created_at + INTERVAL @days DAY,
                    starts_at = starts_at + INTERVAL @days DAY,
                    ends_at = ends_at + INTERVAL @days DAY
WHERE code <> 'MERDEKA10';
UPDATE vouchers SET created_at = created_at + INTERVAL @days DAY WHERE code = 'MERDEKA10';

SET @green15End = (SELECT DATE_FORMAT(ends_at, '%e %M') FROM vouchers WHERE code = 'GREEN15');
UPDATE site_banner SET message = CONCAT('GREEN15: 15% off orders of RM80 and above, until ', @green15End),
                       updated_at = updated_at + INTERVAL @days DAY
WHERE message LIKE 'GREEN15:%' AND @green15End IS NOT NULL;
UPDATE site_banner SET updated_at = updated_at + INTERVAL @days DAY WHERE message NOT LIKE 'GREEN15:%';
UPDATE admin_logs SET details = CONCAT('GREEN15: 15% off orders of RM80 and above, until ', @green15End)
WHERE action = 'Push banner' AND details LIKE 'GREEN15:%' AND @green15End IS NOT NULL;
UPDATE notifications SET body = CONCAT('Spend RM80 or more and use GREEN15 for 15% off (up to RM15). Valid until ', @green15End, '.')
WHERE body LIKE 'Spend RM80 or more and use GREEN15%' AND @green15End IS NOT NULL;

SELECT @days AS days_moved, (SELECT MAX(created_at) FROM orders) AS newest_order_now;
