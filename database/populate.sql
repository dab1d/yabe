-----------------------------------------
-- Populate the database
-- Run after the schema script. Everything runs in a single transaction
-- because the generalization constraint triggers are deferred to COMMIT.
-----------------------------------------

SET search_path TO lbaw26162;

BEGIN;

INSERT INTO users (id, name, email, password_hash, google_id, profile_picture, is_blocked, created_at) OVERRIDING SYSTEM VALUE VALUES
(1, 'Marta Ferreira', 'marta.ferreira@auctions.example', '$2y$10$Zr1qJ0mQ2yF8pL3wX9aK0eUo5nT7cVb1dHs4GxYk6RjWzNf2LmPqa', NULL, NULL, FALSE, CURRENT_DATE - 300),
(2, 'Rui Almeida', 'rui.almeida@auctions.example', '$2y$10$Hq7sB2xN5vC9tD1eF4gJ6uYl8oPz3WaK0mRnTb5XcVdEiLhGjQwSy', NULL, NULL, FALSE, CURRENT_DATE - 280),
(3, 'Ana Costa', 'ana.costa@example.com', '$2y$10$Bn4vC8xZ1aS5dF7gH9jK2uLq3wErTy6UiOp0MlNbVcXzAsDfGhJkm', NULL, 'uploads/profile/ana.jpg', FALSE, CURRENT_DATE - 200),
(4, 'Bruno Santos', 'bruno.santos@example.com', '$2y$10$Qw3eR5tY7uI9oP1aS2dF4gH6jK8lZ0xCvBnMqWeRtYuIoPaSdFgHj', NULL, NULL, FALSE, CURRENT_DATE - 180),
(5, 'Carla Mendes', 'carla.mendes@example.com', '$2y$10$Zx9cV7bN5mL3kJ1hG2fD4sA6pO8iU0yTrEwQzXcVbNmLkJhGfDsAp', NULL, 'uploads/profile/carla.jpg', FALSE, CURRENT_DATE - 150),
(6, 'Diogo Pereira', 'diogo.pereira@example.com', '$2y$10$Lk2jH4gF6dS8aP0oI1uY3tR5eW7qZ9xCvBnMmNbVcXzLkJhGfDsAq', NULL, NULL, FALSE, CURRENT_DATE - 120),
(7, 'Eva Rodrigues', 'eva.rodrigues@example.com', '$2y$10$Mn5bV3cX1zL9kJ7hG5fD3sA1pO9iU7yT5rEwQ3zXcVbNmLkJhGfDs', NULL, NULL, FALSE, CURRENT_DATE - 90),
(8, 'Filipe Lopes', 'filipe.lopes@example.com', NULL, 'google-oauth-10482937561', 'uploads/profile/filipe.jpg', FALSE, CURRENT_DATE - 60);

<<<<<<< HEAD
INSERT INTO authenticated_user (id_user, credit_balance) VALUES
(3, 500.00), (4, 1000.00), (5, 800.00), (6, 600.00), (7, 400.00), (8, 400.00);

INSERT INTO admin (id_user) VALUES (1), (2);

=======
INSERT INTO authenticated_user (id_user) VALUES (3), (4), (5), (6), (7), (8);

INSERT INTO admin (id_user) VALUES (1), (2);

INSERT INTO transactions (id, amount, transaction_date, id_user) OVERRIDING SYSTEM VALUE VALUES
(1, 700.00, CURRENT_DATE - 30, 3),
(2, 1000.00, CURRENT_DATE - 28, 4),
(3, 800.00, CURRENT_DATE - 25, 5),
(4, 600.00, CURRENT_DATE - 20, 6),
(5, 500.00, CURRENT_DATE - 15, 7),
(6, 400.00, CURRENT_DATE - 10, 8);

INSERT INTO deposit (id_transaction) VALUES (1), (2), (3), (4), (5), (6);

>>>>>>> f9294b3 (fix: update schema and populate code)
INSERT INTO password_reset_token (id, token_hash, expires_at, used_at, id_user) OVERRIDING SYSTEM VALUE VALUES
(1, 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855', CURRENT_TIMESTAMP + INTERVAL '1 hour', NULL, 4),
(2, '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP - INTERVAL '2 days' + INTERVAL '10 minutes', 6);

INSERT INTO category (id, name) OVERRIDING SYSTEM VALUE VALUES
(1, 'Jewelry & Watches'), (2, 'Furniture'), (3, 'Electronics'), (4, 'Sports & Outdoors'),
(5, 'Music'), (6, 'Clothing'), (7, 'Home & Kitchen'), (8, 'Collectibles');

INSERT INTO auction (id, title, description, start_date, end_date, start_price, min_increment, reserve_price, buy_now_price, status, id_owner) OVERRIDING SYSTEM VALUE VALUES
(1, 'Vintage Omega Seamaster Watch', 'Automatic 1970s dress watch, recently serviced, original bracelet.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '3 days', 150, 10, 300, 600, 'active', 3),
(2, 'Antique Oak Writing Desk', 'Solid oak desk from the 1930s with three drawers and brass handles.', CURRENT_TIMESTAMP - INTERVAL '1 day', CURRENT_TIMESTAMP + INTERVAL '5 days', 120, 10, NULL, NULL, 'active', 3),
(3, 'Canon AE-1 Film Camera', '35mm SLR with 50mm lens, light seals replaced, fully tested.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '2 days', 60, 5, NULL, 150, 'active', 4),
(4, 'Gaming Laptop 16GB RAM', '15-inch laptop, 512GB SSD, dedicated graphics card, one year old.', CURRENT_TIMESTAMP - INTERVAL '1 day', CURRENT_TIMESTAMP + INTERVAL '4 days', 300, 20, 500, 900, 'active', 4),
(5, 'Trek Mountain Bike', 'Medium frame, 21 gears, hydraulic disc brakes, lightly used.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '6 days', 200, 10, NULL, 450, 'active', 5),
(6, 'Handmade Persian Rug', 'Wool rug, 200x300 cm, red and navy tones, excellent condition.', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP + INTERVAL '7 days', 250, 25, 400, NULL, 'active', 5),
(7, 'Yamaha Acoustic Guitar', 'Dreadnought guitar with a spruce top, includes soft case.', CURRENT_TIMESTAMP - INTERVAL '10 days', CURRENT_TIMESTAMP + INTERVAL '1 day', 80, 5, NULL, NULL, 'active', 6),
(8, 'Leather Jacket Size M', 'Black leather biker jacket, worn only a few times.', CURRENT_TIMESTAMP - INTERVAL '10 days', CURRENT_TIMESTAMP + INTERVAL '1 day', 40, 5, NULL, NULL, 'active', 6),
(9, 'Collectible Coin Set', 'Set of twelve commemorative silver coins in a display case.', CURRENT_TIMESTAMP + INTERVAL '1 day', CURRENT_TIMESTAMP + INTERVAL '8 days', 90, 10, NULL, NULL, 'draft', 7),
(10, 'Vinyl Record Collection', 'About fifty jazz and soul records, sleeves in good condition.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '5 days', 70, 5, NULL, NULL, 'stopped', 7),
(11, 'Semi-automatic Espresso Machine', 'Italian espresso machine with steam wand, descaled and working.', CURRENT_TIMESTAMP - INTERVAL '1 day', CURRENT_TIMESTAMP + INTERVAL '3 days', 50, 5, NULL, 200, 'active', 8),
(12, 'Ceramic Vase Set', 'Three hand-painted ceramic vases in graduated sizes.', CURRENT_TIMESTAMP - INTERVAL '20 days', CURRENT_TIMESTAMP - INTERVAL '5 days', 30, 5, NULL, NULL, 'ended', 8);

INSERT INTO item (id, name, description, condition, id_auction, id_category) OVERRIDING SYSTEM VALUE VALUES
(1, 'Omega Seamaster', 'Stainless steel case, 35 mm, automatic movement.', 'used', 1, 1),
(2, 'Oak writing desk', 'Three drawers, minor scratches on the top.', 'used', 2, 2),
(3, 'Canon AE-1 camera', 'Body and 50mm f/1.8 lens, strap included.', 'refurbished', 3, 3),
(4, 'Gaming laptop', 'Charger and carrying bag included.', 'used', 4, 3),
(5, 'Trek Marlin bike', 'Aluminium frame, size M.', 'used', 5, 4),
(6, 'Persian rug', 'Hand knotted wool.', 'used', 6, 2),
(7, 'Yamaha guitar', 'Includes strap and spare strings.', 'used', 7, 5),
(8, 'Leather jacket', 'Genuine leather, quilted lining.', 'used', 8, 6),
(9, 'Silver coin set', 'Twelve coins, certificates included.', 'new', 9, 8),
(10, 'Jazz and soul records', 'Fifty LPs.', 'used', 10, 5),
(11, 'Espresso machine', 'Two portafilters and a tamper.', 'refurbished', 11, 7),
(12, 'Ceramic vases', 'Set of three.', 'new', 12, 7);

INSERT INTO image (id, path, id_item) OVERRIDING SYSTEM VALUE VALUES
(1, 'uploads/items/omega_1.jpg', 1), (2, 'uploads/items/omega_2.jpg', 1),
(3, 'uploads/items/desk_1.jpg', 2),
(4, 'uploads/items/canon_1.jpg', 3), (5, 'uploads/items/canon_2.jpg', 3),
(6, 'uploads/items/laptop_1.jpg', 4),
(7, 'uploads/items/bike_1.jpg', 5), (8, 'uploads/items/bike_2.jpg', 5),
(9, 'uploads/items/rug_1.jpg', 6),
(10, 'uploads/items/guitar_1.jpg', 7),
(11, 'uploads/items/jacket_1.jpg', 8),
(12, 'uploads/items/coins_1.jpg', 9),
(13, 'uploads/items/records_1.jpg', 10),
(14, 'uploads/items/espresso_1.jpg', 11),
(15, 'uploads/items/vases_1.jpg', 12);

-- Bids are inserted in increasing amount order for each auction so that they
-- respect the minimum increment enforced by TRIGGER03.
INSERT INTO bid (id, amount, bid_date, id_auction, id_bidder) OVERRIDING SYSTEM VALUE VALUES
(1, 160, CURRENT_TIMESTAMP - INTERVAL '40 hours', 1, 4),
(2, 180, CURRENT_TIMESTAMP - INTERVAL '30 hours', 1, 5),
(3, 200, CURRENT_TIMESTAMP - INTERVAL '20 hours', 1, 6),
(4, 220, CURRENT_TIMESTAMP - INTERVAL '5 hours', 1, 4),
(5, 60, CURRENT_TIMESTAMP - INTERVAL '2 days', 3, 5),
(6, 70, CURRENT_TIMESTAMP - INTERVAL '1 day', 3, 6),
(7, 300, CURRENT_TIMESTAMP - INTERVAL '10 hours', 4, 3),
(8, 200, CURRENT_TIMESTAMP - INTERVAL '30 hours', 5, 8),
(9, 220, CURRENT_TIMESTAMP - INTERVAL '12 hours', 5, 3),
(10, 85, CURRENT_TIMESTAMP - INTERVAL '9 days', 7, 7),
(11, 90, CURRENT_TIMESTAMP - INTERVAL '6 days', 7, 8),
(12, 100, CURRENT_TIMESTAMP - INTERVAL '2 days', 7, 7),
(13, 45, CURRENT_TIMESTAMP - INTERVAL '8 days', 8, 3),
(14, 55, CURRENT_TIMESTAMP - INTERVAL '3 days', 8, 5),
(15, 50, CURRENT_TIMESTAMP - INTERVAL '20 hours', 11, 4);

-- Close auctions 7 and 8 (BR05 checks the winning bid).
UPDATE auction SET status = 'ended', end_date = CURRENT_TIMESTAMP - INTERVAL '1 day', id_winning_bid = 12 WHERE id = 7;
UPDATE auction SET status = 'ended', end_date = CURRENT_TIMESTAMP - INTERVAL '1 day', id_winning_bid = 14 WHERE id = 8;

INSERT INTO auto_bid (id, max_amount, is_active, created_at, id_user, id_auction) OVERRIDING SYSTEM VALUE VALUES
(1, 300, TRUE, CURRENT_DATE - 1, 5, 1),
(2, 150, FALSE, CURRENT_DATE, 8, 3),
(3, 450, TRUE, CURRENT_DATE - 1, 3, 5);

INSERT INTO follow_auction (id_user, id_auction) VALUES
(4, 2), (5, 1), (6, 1), (3, 11), (7, 4), (8, 6), (5, 3);

INSERT INTO report (id, reason, report_date, status, id_author, id_auction, id_admin) OVERRIDING SYSTEM VALUE VALUES
(1, 'The description does not match the photos.', CURRENT_DATE - 3, 'resolved', 4, 2, 1),
(2, 'Suspected counterfeit item.', CURRENT_DATE - 1, 'pending', 8, 6, NULL),
(3, 'Duplicate of another listing.', CURRENT_DATE - 6, 'dismissed', 7, 11, 2);

INSERT INTO review (id_author, id_auction, rating, comment, review_date) VALUES
(7, 7, 5, 'Guitar exactly as described, fast handover.', CURRENT_DATE),
(8, 7, 4, 'Good seller, communication could be quicker.', CURRENT_DATE),
(5, 8, 3, 'Jacket was fine but smaller than expected.', CURRENT_DATE),
(3, 8, 4, NULL, CURRENT_DATE);

WITH notification_data (message, creation_date, is_read, snoozed_until, type, id_user, id_auction) AS (
    VALUES
    ('You won the auction Yamaha Acoustic Guitar.', CURRENT_TIMESTAMP - INTERVAL '1 day', FALSE, NULL::TIMESTAMP, 'auctionWon'::NotificationType, 7, 7),
    ('Your auction Yamaha Acoustic Guitar has ended.', CURRENT_TIMESTAMP - INTERVAL '1 day', TRUE, NULL::TIMESTAMP, 'auctionEnded'::NotificationType, 6, 7),
    ('You won the auction Leather Jacket Size M.', CURRENT_TIMESTAMP - INTERVAL '1 day', FALSE, NULL::TIMESTAMP, 'auctionWon'::NotificationType, 5, 8),
    ('Your auction Leather Jacket Size M has ended.', CURRENT_TIMESTAMP - INTERVAL '1 day', FALSE, NULL::TIMESTAMP, 'auctionEnded'::NotificationType, 6, 8),
    ('An auction you follow is ending soon.', CURRENT_TIMESTAMP, FALSE, CURRENT_TIMESTAMP + INTERVAL '1 day', 'auctionEnding'::NotificationType, 4, 1),
    ('Your auction Vinyl Record Collection was stopped by an administrator.', CURRENT_TIMESTAMP - INTERVAL '1 day', FALSE, NULL::TIMESTAMP, 'auctionStopped'::NotificationType, 7, 10)
),
inserted_notifications AS (
    INSERT INTO notification (message, creation_date, is_read, snoozed_until, type, id_user)
    SELECT message, creation_date, is_read, snoozed_until, type, id_user
    FROM notification_data
    RETURNING id, message
)
INSERT INTO auction_notification (id_notification, id_auction)
SELECT inserted_notifications.id, notification_data.id_auction
FROM inserted_notifications
JOIN notification_data USING (message);

INSERT INTO transactions (id, amount, transaction_date, id_user) OVERRIDING SYSTEM VALUE VALUES
<<<<<<< HEAD
(1, 700.00, CURRENT_DATE - 30, 3),
(2, 1000.00, CURRENT_DATE - 28, 4),
(3, 800.00, CURRENT_DATE - 25, 5),
(4, 600.00, CURRENT_DATE - 20, 6),
(5, 500.00, CURRENT_DATE - 15, 7),
(6, 400.00, CURRENT_DATE - 10, 8),
(7, 100.00, CURRENT_DATE - 1, 7),
(8, 200.00, CURRENT_DATE - 5, 3);

INSERT INTO deposit (id_transaction) VALUES (1), (2), (3), (4), (5), (6);
INSERT INTO payment (id_transaction, id_auction) VALUES (7, 7);
INSERT INTO withdrawal (id_transaction) VALUES (8);

=======
(7, 100.00, CURRENT_DATE - 1, 7),
(8, 200.00, CURRENT_DATE - 5, 3);

INSERT INTO payment (id_transaction, id_auction) VALUES (7, 7);
INSERT INTO withdrawal (id_transaction) VALUES (8);


>>>>>>> f9294b3 (fix: update schema and populate code)
-- Identity columns were given explicit values; move the sequences past them.
SELECT setval(pg_get_serial_sequence('users', 'id'), (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('password_reset_token', 'id'), (SELECT MAX(id) FROM password_reset_token));
SELECT setval(pg_get_serial_sequence('category', 'id'), (SELECT MAX(id) FROM category));
SELECT setval(pg_get_serial_sequence('auction', 'id'), (SELECT MAX(id) FROM auction));
SELECT setval(pg_get_serial_sequence('item', 'id'), (SELECT MAX(id) FROM item));
SELECT setval(pg_get_serial_sequence('image', 'id'), (SELECT MAX(id) FROM image));
SELECT setval(pg_get_serial_sequence('bid', 'id'), (SELECT MAX(id) FROM bid));
SELECT setval(pg_get_serial_sequence('auto_bid', 'id'), (SELECT MAX(id) FROM auto_bid));
SELECT setval(pg_get_serial_sequence('report', 'id'), (SELECT MAX(id) FROM report));
SELECT setval(pg_get_serial_sequence('notification', 'id'), (SELECT MAX(id) FROM notification));
SELECT setval(pg_get_serial_sequence('transactions', 'id'), (SELECT MAX(id) FROM transactions));

<<<<<<< HEAD
COMMIT;
=======
COMMIT;
>>>>>>> f9294b3 (fix: update schema and populate code)
