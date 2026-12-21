-----------------------------------------
-- Populate the database
-- Run after the schema script. Everything runs in a single transaction
-- because the generalization constraint triggers are deferred to COMMIT.
-----------------------------------------

SET search_path TO lbaw26162;

BEGIN;

-- every account uses the password 1234 php -r 'echo password_hash("1234", PASSWORD_BCRYPT, ["cost" => 12]), "\n";'
INSERT INTO users (id, name, email, password_hash, google_id, profile_picture, is_blocked, created_at) OVERRIDING SYSTEM VALUE VALUES
(1, 'David Ferreira'  , 'd@d.d'      , '$2y$12$mJyJCcpCbq5xRyhwVHUH6eELXhNFFu9WRpyEH0PWRfawZlp8nBZCy', NULL, NULL, FALSE, CURRENT_DATE - 300),
(2, 'Pedro Ferreira'  , 'pedro@d.d'  , '$2y$12$mJyJCcpCbq5xRyhwVHUH6eELXhNFFu9WRpyEH0PWRfawZlp8nBZCy', NULL, NULL, FALSE, CURRENT_DATE - 280),
(3, 'Artur Ferreira'  , 'artur@d.d'  , '$2y$12$mJyJCcpCbq5xRyhwVHUH6eELXhNFFu9WRpyEH0PWRfawZlp8nBZCy', NULL, NULL, FALSE, CURRENT_DATE - 260),
(4, 'Adan Ferreira'   , 'adan@d.d'   , '$2y$12$mJyJCcpCbq5xRyhwVHUH6eELXhNFFu9WRpyEH0PWRfawZlp8nBZCy', NULL, NULL, FALSE, CURRENT_DATE - 240),
(5, 'Sara Ferreira'   , 'sara@d.d'   , '$2y$12$mJyJCcpCbq5xRyhwVHUH6eELXhNFFu9WRpyEH0PWRfawZlp8nBZCy', NULL, NULL, FALSE, CURRENT_DATE - 220),
(6, 'Sandra Ferreira' , 'sandra@d.d' , '$2y$12$mJyJCcpCbq5xRyhwVHUH6eELXhNFFu9WRpyEH0PWRfawZlp8nBZCy', NULL, NULL, FALSE, CURRENT_DATE - 200),
(7, 'Cátia Ferreira'  , 'catia@d.d'  , '$2y$12$mJyJCcpCbq5xRyhwVHUH6eELXhNFFu9WRpyEH0PWRfawZlp8nBZCy', NULL, NULL, FALSE, CURRENT_DATE - 180),
(8, 'Mariana Ferreira', 'mariana@d.d', '$2y$12$mJyJCcpCbq5xRyhwVHUH6eELXhNFFu9WRpyEH0PWRfawZlp8nBZCy', NULL, NULL, FALSE, CURRENT_DATE - 160),
(9, 'Inês Ferreira'   , 'ines@d.d'   , '$2y$12$mJyJCcpCbq5xRyhwVHUH6eELXhNFFu9WRpyEH0PWRfawZlp8nBZCy', NULL, NULL, FALSE, CURRENT_DATE - 140);

INSERT INTO admin (id_user) VALUES (1), (2);
INSERT INTO admin_permission (id_admin, permission) VALUES
    (1, 'manageUsers'), (1, 'manageAuctions'), (1, 'manageAdmins'),
    (2, 'manageUsers'), (2, 'manageAuctions'), (2, 'manageAdmins');
INSERT INTO authenticated_user (id_user) VALUES (3), (4), (5), (6), (7), (8), (9);


INSERT INTO transaction (id, amount, transaction_date, id_user) OVERRIDING SYSTEM VALUE VALUES
(1, 1000.00, CURRENT_DATE - 30, 3),
(2,  900.00, CURRENT_DATE - 28, 4),
(3,  800.00, CURRENT_DATE - 25, 5),
(4,  700.00, CURRENT_DATE - 20, 6),
(5,  600.00, CURRENT_DATE - 15, 7),
(6,  500.00, CURRENT_DATE - 10, 8);

INSERT INTO deposit (id_transaction) VALUES (1), (2), (3), (4), (5), (6);

-- token hashes: php -r 'echo hash("sha256", "reset-d"), "\n";'   (and "reset-d1")
INSERT INTO password_reset_token (id, token_hash, expires_at, used_at, id_user) OVERRIDING SYSTEM VALUE VALUES
(1, '48bab52ac7064af94d69a241b83077e8c20169a3d17fc986e54a41babf884b1f', CURRENT_TIMESTAMP + INTERVAL '1 hour'                    , NULL                                                  , 4),
(2, '285dd7940f6dc412be30a1b4975fa2ebbc38677648d06a85b65dae44e4b23678', CURRENT_TIMESTAMP - INTERVAL '1 day' + INTERVAL '1 hour', CURRENT_TIMESTAMP - INTERVAL '1 day' + INTERVAL '10 minutes', 6);

INSERT INTO category (id, name) OVERRIDING SYSTEM VALUE VALUES
(1, 'Watches & Accessories'), (2, 'Computers & Gaming'), (3, 'Antiques & Decor'), (4, 'Bikes & Fitness'),
(5, 'Instruments & Vinyl'), (6, 'Fashion & Shoes'), (7, 'Appliances');

-- auctions 7 and 8 start active so they can receive bids; they are closed below
INSERT INTO auction (id, title, description, start_date, end_date, start_price, min_increment, reserve_price, buy_now_price, status, id_owner) OVERRIDING SYSTEM VALUE VALUES
(1 , 'Seiko Presage Automatic'     , 'Blue dial dress watch, sapphire crystal, box and papers included.'      , CURRENT_TIMESTAMP - INTERVAL '2 days' , CURRENT_TIMESTAMP + INTERVAL '4 days', 180, 10, 250 , 500 , 'active' , 3),
(2 , 'Custom Gaming PC RTX 3070'   , 'Ryzen 7, 32GB RAM, 1TB NVMe, runs everything at 1440p.'                 , CURRENT_TIMESTAMP - INTERVAL '1 day'  , CURRENT_TIMESTAMP + INTERVAL '5 days', 600, 25, 800 , 1400, 'active' , 3),
(3 , 'Victorian Mantel Clock'      , 'Black slate clock from the 1890s, keeps time, chimes on the hour.'      , CURRENT_TIMESTAMP - INTERVAL '3 days' , CURRENT_TIMESTAMP + INTERVAL '2 days', 90 , 5 , NULL, NULL, 'active' , 4),
(4 , 'Specialized Road Bike'       , 'Carbon fork, Shimano 105 groupset, size 54, serviced last month.'       , CURRENT_TIMESTAMP - INTERVAL '1 day'  , CURRENT_TIMESTAMP + INTERVAL '6 days', 400, 20, NULL, 900 , 'active' , 4),
(5 , 'Fender Stratocaster Mexico'  , 'Sunburst finish, new strings, small dent on the back.'                  , CURRENT_TIMESTAMP - INTERVAL '2 days' , CURRENT_TIMESTAMP + INTERVAL '3 days', 350, 15, 450 , NULL, 'active' , 5),
(6 , 'Levi''s Trucker Denim Jacket', 'Size L, classic blue wash, barely worn.'                                , CURRENT_TIMESTAMP                     , CURRENT_TIMESTAMP + INTERVAL '7 days', 25 , 5 , NULL, 70  , 'active' , 5),
(7 , 'KitchenAid Stand Mixer'      , 'Red, 4.8L bowl, includes whisk, hook and paddle.'                       , CURRENT_TIMESTAMP - INTERVAL '10 days', CURRENT_TIMESTAMP + INTERVAL '1 day' , 120, 10, NULL, NULL, 'active' , 6),
(8 , 'Steam Deck 512GB'            , 'Comes with the original case and charger, screen protector applied.'    , CURRENT_TIMESTAMP - INTERVAL '10 days', CURRENT_TIMESTAMP + INTERVAL '1 day' , 250, 10, 280 , NULL, 'active' , 6),
(9 , 'Box of Jazz Vinyl LPs'       , 'Around forty records: Coltrane, Davis, Monk. Sleeves worn, discs clean.', CURRENT_TIMESTAMP + INTERVAL '1 day'  , CURRENT_TIMESTAMP + INTERVAL '8 days', 80 , 5 , NULL, NULL, 'draft'  , 7),
(10, 'Teak Coffee Table'           , 'Danish design from the 60s, some water marks on top.'                   , CURRENT_TIMESTAMP - INTERVAL '2 days' , CURRENT_TIMESTAMP + INTERVAL '5 days', 100, 10, NULL, NULL, 'stopped', 7),
(11, 'Dumbbell Set 2x20kg'         , 'Adjustable cast iron dumbbells with case.'                              , CURRENT_TIMESTAMP - INTERVAL '1 day'  , CURRENT_TIMESTAMP + INTERVAL '3 days', 40 , 5 , NULL, 90  , 'active' , 8),
(12, 'Nespresso Vertuo Machine'    , 'Used for six months, descaled, works perfectly.'                        , CURRENT_TIMESTAMP - INTERVAL '20 days', CURRENT_TIMESTAMP - INTERVAL '5 days', 30 , 5 , NULL, NULL, 'ended'  , 8);

INSERT INTO item (id, name, description, condition, id_auction, id_category) OVERRIDING SYSTEM VALUE VALUES
(1 , 'Seiko Presage'    , 'Steel case, automatic movement.'      , 'used'       , 1 , 1),
(2 , 'Gaming PC'        , 'Tower, power cable and Wi-Fi antenna.', 'used'       , 2 , 2),
(3 , 'Mantel clock'     , 'Key and pendulum included.'           , 'used'       , 3 , 3),
(4 , 'Specialized Allez', 'Pedals not included.'                 , 'used'       , 4 , 4),
(5 , 'Stratocaster'     , 'Gig bag included.'                    , 'used'       , 5 , 5),
(6 , 'Denim jacket'     , 'Size L.'                              , 'used'       , 6 , 6),
(7 , 'Stand mixer'      , 'All original attachments.'            , 'refurbished', 7 , 7),
(8 , 'Steam Deck'       , 'Case and charger.'                    , 'used'       , 8 , 2),
(9 , 'Jazz LPs'         , 'About forty records.'                 , 'used'       , 9 , 5),
(10, 'Teak coffee table', '120 x 60 cm.'                         , 'used'       , 10, 3),
(11, 'Dumbbells'        , 'Two 20 kg dumbbells.'                 , 'new'        , 11, 4),
(12, 'Nespresso Vertuo' , 'Machine and milk frother.'            , 'used'       , 12, 7);

INSERT INTO image (path, id_item) VALUES
('uploads/items/seiko_1.jpg'    , 1 ), ('uploads/items/pc_1.jpg'       , 2 ), ('uploads/items/clock_1.jpg'    , 3 ),
('uploads/items/bike_1.jpg'     , 4 ), ('uploads/items/strat_1.jpg'    , 5 ), ('uploads/items/jacket_1.jpg'   , 6 ),
('uploads/items/mixer_1.jpg'    , 7 ), ('uploads/items/deck_1.jpg'     , 8 ), ('uploads/items/lps_1.jpg'      , 9 ),
('uploads/items/table_1.jpg'    , 10), ('uploads/items/dumbbells_1.jpg', 11), ('uploads/items/nespresso_1.jpg', 12);

INSERT INTO bid (id, amount, bid_date, id_auction, id_bidder) OVERRIDING SYSTEM VALUE VALUES
(1 , 180, CURRENT_TIMESTAMP - INTERVAL '40 hours', 1, 4),
(2 , 200, CURRENT_TIMESTAMP - INTERVAL '20 hours', 1, 5),
(3 , 220, CURRENT_TIMESTAMP - INTERVAL '5 hours' , 1, 4),
(4 , 90 , CURRENT_TIMESTAMP - INTERVAL '2 days'  , 3, 5),
(5 , 100, CURRENT_TIMESTAMP - INTERVAL '1 day'   , 3, 7),
(6 , 120, CURRENT_TIMESTAMP - INTERVAL '9 days'  , 7, 7),
(7 , 140, CURRENT_TIMESTAMP - INTERVAL '6 days'  , 7, 8),
(8 , 160, CURRENT_TIMESTAMP - INTERVAL '3 days'  , 7, 7),
(9 , 250, CURRENT_TIMESTAMP - INTERVAL '8 days'  , 8, 3),
(10, 290, CURRENT_TIMESTAMP - INTERVAL '4 days'  , 8, 5);

-- close auctions 7 and 8 now that they have bids
UPDATE auction SET status = 'ended', end_date = CURRENT_TIMESTAMP - INTERVAL '1 day', id_winning_bid = 8  WHERE id = 7;
UPDATE auction SET status = 'ended', end_date = CURRENT_TIMESTAMP - INTERVAL '1 day', id_winning_bid = 10 WHERE id = 8;

INSERT INTO transaction (id, amount, transaction_date, id_user) OVERRIDING SYSTEM VALUE VALUES
(7, 160.00, CURRENT_DATE    , 7),
(8, 290.00, CURRENT_DATE    , 5),
(9, 100.00, CURRENT_DATE - 2, 3);

INSERT INTO payment (id_transaction, id_auction) VALUES (7, 7), (8, 8);
INSERT INTO withdrawal (id_transaction) VALUES (9);

INSERT INTO auto_bid (max_amount, is_active, created_at, id_user, id_auction) VALUES
(300, TRUE , CURRENT_DATE - 1, 5, 1),
(150, FALSE, CURRENT_DATE    , 8, 3);

INSERT INTO follow_auction (id_user, id_auction) VALUES (4, 2), (5, 1), (6, 1), (3, 11), (7, 4), (8, 6);

INSERT INTO report (reason, report_date, status, id_author, id_auction, id_admin) VALUES
('The description does not match the photos.', CURRENT_DATE - 3, 'resolved', 4, 2, 1),
('Suspected item.'                           , CURRENT_DATE - 1, 'pending' , 8, 5, NULL);

INSERT INTO review (id_author, id_auction, rating, comment, review_date) VALUES
(7, 7, 5, 'Mixer as described.', CURRENT_DATE),
(8, 7, 4, NULL                 , CURRENT_DATE),
(5, 8, 4, 'Good seller.'       , CURRENT_DATE);

INSERT INTO notification (id, message, creation_date, is_read, type, id_user) OVERRIDING SYSTEM VALUE VALUES
(101, 'You won the auction KitchenAid Stand Mixer.'   , CURRENT_TIMESTAMP - INTERVAL '1 day', FALSE, 'auctionWon'  , 7),
(102, 'Your auction KitchenAid Stand Mixer has ended.', CURRENT_TIMESTAMP - INTERVAL '1 day', TRUE , 'auctionEnded', 6),
(103, 'You won the auction Steam Deck 512GB.'         , CURRENT_TIMESTAMP - INTERVAL '1 day', FALSE, 'auctionWon'  , 5);

INSERT INTO auction_notification (id_notification, id_auction) VALUES (101, 7), (102, 7), (103, 8);

-- move MAX(id) to avoid duplicate keys.
SELECT setval(pg_get_serial_sequence('users', 'id'), (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('transaction', 'id'), (SELECT MAX(id) FROM transaction));
SELECT setval(pg_get_serial_sequence('password_reset_token', 'id'), (SELECT MAX(id) FROM password_reset_token));
SELECT setval(pg_get_serial_sequence('category', 'id'), (SELECT MAX(id) FROM category));
SELECT setval(pg_get_serial_sequence('auction', 'id'), (SELECT MAX(id) FROM auction));
SELECT setval(pg_get_serial_sequence('item', 'id'), (SELECT MAX(id) FROM item));
SELECT setval(pg_get_serial_sequence('bid', 'id'), (SELECT MAX(id) FROM bid));
SELECT setval(pg_get_serial_sequence('notification', 'id'), (SELECT MAX(id) FROM notification));

COMMIT;
