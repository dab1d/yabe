-----------------------------------------
-- Demo data, loaded after populate.sql by the DatabaseSeeder outside the tests
-- (the tests rely on the 12 auctions of populate.sql alone).
-----------------------------------------

SET search_path TO lbaw26162;

BEGIN;

-- the bid triggers below number their notifications from this sequence
SELECT setval(pg_get_serial_sequence('notification', 'id'), (SELECT MAX(id) FROM notification));

-- Demo auctions 13-50: realistic listings that stay active for weeks after the database is loaded,
-- some with a reserve or Buy Now price and a few bids (auctions without photos show their initial)
-- extra credit so the members can back the bids on the demo auctions below
INSERT INTO transaction (id, amount, transaction_date, id_user) OVERRIDING SYSTEM VALUE VALUES
(10, 3000.00, CURRENT_DATE - 5, 3),
(11, 3000.00, CURRENT_DATE - 4, 4),
(12, 3000.00, CURRENT_DATE - 3, 5),
(13, 3000.00, CURRENT_DATE - 5, 6),
(14, 3000.00, CURRENT_DATE - 4, 7),
(15, 3000.00, CURRENT_DATE - 3, 8),
(16, 3000.00, CURRENT_DATE - 5, 9);
INSERT INTO deposit (id_transaction) VALUES (10), (11), (12), (13), (14), (15), (16);

INSERT INTO auction (id, title, description, start_date, end_date, start_price, min_increment, reserve_price, buy_now_price, status, id_owner) OVERRIDING SYSTEM VALUE VALUES
(13, 'Omega Seamaster 1960s Automatic', 'Vintage gold-plated Seamaster, 34 mm, on a brown leather strap. Serviced in 2025, keeps good time.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '30 days', 1800, 50, 2200, 3200, 'active', 3),
(14, 'Casio G-Shock White', 'Solar, radio-controlled G-Shock in white. Worn a handful of times, no scratches on the crystal.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '18 days', 45, 5, NULL, 85, 'active', 8),
(15, 'Ray-Ban Wayfarer Classic', 'Black frame, G-15 green lenses, size 50. Bought in Lisbon last summer.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '20 days', 60, 5, NULL, NULL, 'active', 6),
(16, 'Fossil Leather Messenger Bag', 'Dark brown leather, fits a 15-inch laptop. Natural patina on the flap.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '25 days', 70, 5, NULL, 140, 'active', 9),
(17, 'Tissot PRX Powermatic 80', 'Steel bracelet, silver dial, 80-hour power reserve. Bought new in 2024, all links.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '35 days', 380, 20, 450, NULL, 'active', 4),
(18, 'MacBook Air M2 13-inch', '8 GB RAM, 256 GB SSD, midnight colour. Battery health 92 %, 180 cycles.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '28 days', 650, 25, 750, 950, 'active', 5),
(19, 'Nintendo Switch OLED', 'White Joy-Cons, works perfectly. Includes Zelda: Tears of the Kingdom.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '21 days', 220, 10, NULL, 320, 'active', 7),
(20, 'Logitech MX Master 3S', 'Graphite, silent clicks, paired with one laptop only.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '17 days', 50, 5, NULL, NULL, 'active', 9),
(21, 'PlayStation 5 Disc Edition', 'Bought in 2023, always on a ventilated shelf. Two DualSense controllers.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '26 days', 300, 15, 360, NULL, 'active', 3),
(22, 'Dell UltraSharp 27 4K Monitor', 'U2723QE, USB-C with 90 W charging. No dead pixels.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '33 days', 280, 10, NULL, 450, 'active', 6),
(23, 'Keychron K2 Mechanical Keyboard', 'Brown switches, aluminium frame, RGB backlight. Mac and Windows keycaps.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '19 days', 55, 5, NULL, NULL, 'active', 8),
(24, 'Art Deco Brass Table Lamp', '1930s French lamp with a domed brass shade. Rewired with a new switch.', CURRENT_TIMESTAMP - INTERVAL '4 days', CURRENT_TIMESTAMP + INTERVAL '30 days', 90, 5, 120, NULL, 'active', 4),
(25, 'Portuguese Azulejo Tile Set', 'Twelve hand-painted blue and white tiles from a house in Porto, about 1900.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '40 days', 150, 10, NULL, 300, 'active', 7),
(26, 'Mid-Century Oak Sideboard', 'Danish-style sideboard, two sliding doors and three drawers. Light scratches.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '24 days', 220, 10, 300, NULL, 'active', 5),
(27, 'Vintage Brass Telescope', 'Decorative brass telescope on a brass stand, extends to 90 cm.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '22 days', 65, 5, NULL, NULL, 'active', 9),
(28, 'Persian Wool Rug 200x140', 'Hand-knotted rug, deep red with navy borders. Professionally cleaned.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '45 days', 260, 10, 350, 600, 'active', 6),
(29, 'Polar RC3 GPS Running Watch', 'Running watch with built-in GPS and heart rate. Black and red, used for one marathon season.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '20 days', 140, 10, NULL, 220, 'active', 3),
(30, 'Kettlebell Set 8/12/16 kg', 'Cast iron kettlebells with a vinyl base, light rust on the handles.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '16 days', 45, 5, NULL, NULL, 'active', 7),
(31, 'Blue Hardtail Mountain Bike', 'Aluminium hardtail, size M, 26-inch wheels, front suspension and disc brakes. New tyres.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '29 days', 260, 10, 300, 450, 'active', 4),
(32, 'Yoga Mat and Block Set', 'Liforme-style 4 mm mat with alignment lines, two cork blocks and a strap.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '23 days', 30, 5, NULL, 70, 'active', 8),
(33, 'Brompton Folding Bike', 'M6L, racing green, 2021. Folds in 20 seconds, perfect for the metro.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '38 days', 900, 25, 1100, 1500, 'active', 5),
(34, 'Concept2 RowErg', 'Model D with PM5 monitor, about 400 km on it. Splits in two for storage.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '31 days', 600, 20, 750, NULL, 'active', 9),
(35, 'Yamaha FG800 Acoustic Guitar', 'Solid spruce top, natural finish. New strings, action set low.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '19 days', 110, 5, NULL, 190, 'active', 6),
(36, 'Pink Floyd - The Dark Side of the Moon LP', 'UK 1973 pressing with both posters and stickers. Plays with light surface noise.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '27 days', 80, 5, 120, NULL, 'draft', 3),
(37, 'Roland FP-30X Digital Piano', '88 weighted keys, Bluetooth MIDI and audio. Black, home use only.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '36 days', 420, 15, 500, 650, 'active', 7),
(38, 'Audio-Technica AT-LP60X Turntable', 'Fully automatic belt-drive turntable with built-in preamp.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '21 days', 75, 5, NULL, NULL, 'active', 8),
(39, 'Fender Rumble 40 Bass Amp', '40 W bass combo, 10-inch speaker, headphone output.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '25 days', 130, 10, NULL, 210, 'active', 4),
(40, 'Beatles Abbey Road Remaster LP', '2019 50th anniversary 180 g remaster, opened but played twice.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '17 days', 25, 5, NULL, 45, 'active', 9),
(41, 'Nike Air Force 1 ''07 White', 'Size 43, worn three times, cleaned. Original box.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '18 days', 50, 5, NULL, 90, 'active', 5),
(42, 'The North Face Nuptse Jacket', '700-fill down puffer, black, size M. Warm and packable.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '30 days', 120, 10, 150, 240, 'active', 7),
(43, 'Dr. Martens 1460 Boots', 'Dark brown smooth leather, size 41, already broken in.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '22 days', 60, 5, NULL, NULL, 'active', 3),
(44, 'Burberry Wool Scarf', 'Classic check cashmere-wool scarf, camel. Gift, never worn.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '34 days', 140, 10, 180, 280, 'active', 8),
(45, 'Patagonia Better Sweater Fleece', 'Men''s size L, grey heather. Light pilling on the cuffs.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '20 days', 40, 5, NULL, 85, 'active', 6),
(46, 'Levi''s 501 Original Jeans', 'W32 L32, medium stonewash, worn a few times.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '16 days', 20, 5, NULL, NULL, 'active', 9),
(47, 'Dyson V11 Cordless Vacuum', 'Two batteries, all original heads. Filter washed and replaced.', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP + INTERVAL '32 days', 230, 10, 280, 400, 'active', 4),
(48, 'De''Longhi Magnifica S Espresso Machine', 'Bean-to-cup, descaled monthly. Makes a great espresso.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '26 days', 160, 10, NULL, 290, 'active', 5),
(49, 'Philips Airfryer XXL', '7.3 litres, digital display, used for a year. Basket like new.', CURRENT_TIMESTAMP - INTERVAL '1 days', CURRENT_TIMESTAMP + INTERVAL '24 days', 90, 5, NULL, NULL, 'active', 3),
(50, 'Smeg 50s Style Kettle', 'Pastel blue, 1.7 litres, limescale-free.', CURRENT_TIMESTAMP - INTERVAL '2 days', CURRENT_TIMESTAMP + INTERVAL '19 days', 50, 5, NULL, 95, 'draft', 6);

INSERT INTO item (id, name, description, condition, id_auction, id_category) OVERRIDING SYSTEM VALUE VALUES
(13, 'Omega Seamaster', 'Service card and spare strap.', 'used', 13, 1),
(14, 'G-Shock', 'Box and manual included.', 'used', 14, 1),
(15, 'Ray-Ban RB2140', 'Case and cleaning cloth.', 'used', 15, 1),
(16, 'Messenger bag', 'Adjustable shoulder strap.', 'used', 16, 1),
(17, 'Tissot PRX', 'Box, papers and warranty until 2026.', 'used', 17, 1),
(18, 'MacBook Air M2', 'Original 30 W charger and box.', 'used', 18, 2),
(19, 'Switch OLED', 'Dock, charger and one game cartridge.', 'used', 19, 2),
(20, 'MX Master 3S', 'USB-C cable and Bolt receiver.', 'used', 20, 2),
(21, 'PlayStation 5', 'Original box, HDMI and power cables.', 'used', 21, 2),
(22, 'Dell U2723QE', 'Stand, USB-C and DisplayPort cables.', 'used', 22, 2),
(23, 'Keychron K2', 'Keycap puller and spare keycaps.', 'refurbished', 23, 2),
(24, 'Brass lamp', 'Shade 25 cm wide.', 'used', 24, 3),
(25, 'Azulejo tiles', 'Each 14 x 14 cm, cleaned.', 'used', 25, 3),
(26, 'Oak sideboard', '160 x 45 x 75 cm. Pick-up in Porto.', 'used', 26, 3),
(27, 'Brass telescope', 'Stand and lens cap.', 'used', 27, 3),
(28, 'Persian rug', '200 x 140 cm.', 'used', 28, 3),
(29, 'Polar RC3 GPS', 'Charging cable.', 'used', 29, 4),
(30, 'Kettlebells', 'Three kettlebells.', 'used', 30, 4),
(31, 'Hardtail mountain bike', 'Pedals and bottle cage included.', 'used', 31, 4),
(32, 'Yoga set', 'Carry bag.', 'new', 32, 4),
(33, 'Brompton M6L', 'Front bag and rear rack.', 'used', 33, 4),
(34, 'Concept2 RowErg', 'Phone holder.', 'used', 34, 4),
(35, 'Yamaha FG800', 'Soft case and capo.', 'used', 35, 5),
(36, 'Dark Side of the Moon', 'Vinyl graded VG+, sleeve VG.', 'used', 36, 5),
(37, 'Roland FP-30X', 'Sustain pedal and music rest.', 'used', 37, 5),
(38, 'AT-LP60X', 'Dust cover and RCA cable.', 'refurbished', 38, 5),
(39, 'Rumble 40', 'Power cable.', 'used', 39, 5),
(40, 'Abbey Road', 'Inner sleeve and download card.', 'new', 40, 5),
(41, 'Air Force 1', 'Box and spare laces.', 'used', 41, 6),
(42, 'Nuptse jacket', 'Stows into its own pocket.', 'used', 42, 6),
(43, 'Dr. Martens 1460', 'Original laces.', 'used', 43, 6),
(44, 'Burberry scarf', 'Gift box and receipt copy.', 'new', 44, 6),
(45, 'Better Sweater', 'Full-zip fleece.', 'used', 45, 6),
(46, 'Levi''s 501', 'Button fly.', 'used', 46, 6),
(47, 'Dyson V11', 'Wall dock and charger.', 'refurbished', 47, 7),
(48, 'Magnifica S', 'Milk frother and water filter.', 'used', 48, 7),
(49, 'Airfryer XXL', 'Recipe booklet.', 'used', 49, 7),
(50, 'Smeg kettle', 'Base and box.', 'used', 50, 7);

INSERT INTO bid (id, amount, bid_date, id_auction, id_bidder) OVERRIDING SYSTEM VALUE VALUES
(11, 1800, CURRENT_TIMESTAMP - INTERVAL '8 hours', 13, 4),
(12, 45, CURRENT_TIMESTAMP - INTERVAL '15 hours', 14, 4),
(13, 50, CURRENT_TIMESTAMP - INTERVAL '8 hours', 14, 5),
(14, 60, CURRENT_TIMESTAMP - INTERVAL '22 hours', 15, 5),
(15, 65, CURRENT_TIMESTAMP - INTERVAL '15 hours', 15, 7),
(16, 75, CURRENT_TIMESTAMP - INTERVAL '8 hours', 15, 8),
(17, 70, CURRENT_TIMESTAMP - INTERVAL '8 hours', 16, 6),
(18, 650, CURRENT_TIMESTAMP - INTERVAL '22 hours', 18, 8),
(19, 675, CURRENT_TIMESTAMP - INTERVAL '15 hours', 18, 9),
(20, 725, CURRENT_TIMESTAMP - INTERVAL '8 hours', 18, 3),
(21, 50, CURRENT_TIMESTAMP - INTERVAL '15 hours', 20, 8),
(22, 55, CURRENT_TIMESTAMP - INTERVAL '8 hours', 20, 3),
(23, 300, CURRENT_TIMESTAMP - INTERVAL '22 hours', 21, 4),
(24, 315, CURRENT_TIMESTAMP - INTERVAL '15 hours', 21, 5),
(25, 345, CURRENT_TIMESTAMP - INTERVAL '8 hours', 21, 6),
(26, 55, CURRENT_TIMESTAMP - INTERVAL '15 hours', 23, 4),
(27, 60, CURRENT_TIMESTAMP - INTERVAL '8 hours', 23, 5),
(28, 90, CURRENT_TIMESTAMP - INTERVAL '22 hours', 24, 6),
(29, 95, CURRENT_TIMESTAMP - INTERVAL '15 hours', 24, 7),
(30, 105, CURRENT_TIMESTAMP - INTERVAL '8 hours', 24, 8),
(31, 150, CURRENT_TIMESTAMP - INTERVAL '8 hours', 25, 6),
(32, 260, CURRENT_TIMESTAMP - INTERVAL '8 hours', 28, 8),
(33, 140, CURRENT_TIMESTAMP - INTERVAL '15 hours', 29, 9),
(34, 150, CURRENT_TIMESTAMP - INTERVAL '8 hours', 29, 4),
(35, 45, CURRENT_TIMESTAMP - INTERVAL '22 hours', 30, 3),
(36, 50, CURRENT_TIMESTAMP - INTERVAL '15 hours', 30, 4),
(37, 60, CURRENT_TIMESTAMP - INTERVAL '8 hours', 30, 5),
(38, 260, CURRENT_TIMESTAMP - INTERVAL '8 hours', 31, 5),
(39, 600, CURRENT_TIMESTAMP - INTERVAL '8 hours', 34, 5),
(40, 110, CURRENT_TIMESTAMP - INTERVAL '15 hours', 35, 7),
(41, 115, CURRENT_TIMESTAMP - INTERVAL '8 hours', 35, 8),
(42, 75, CURRENT_TIMESTAMP - INTERVAL '15 hours', 38, 7),
(43, 80, CURRENT_TIMESTAMP - INTERVAL '8 hours', 38, 9),
(44, 130, CURRENT_TIMESTAMP - INTERVAL '22 hours', 39, 9),
(45, 140, CURRENT_TIMESTAMP - INTERVAL '15 hours', 39, 3),
(46, 160, CURRENT_TIMESTAMP - INTERVAL '8 hours', 39, 5);

-- photos for 20 of the demo items; the others show their initial
INSERT INTO image (path, id_item) VALUES
('uploads/items/seamaster_1.jpg', 13),
('uploads/items/gshock_1.jpg', 14),
('uploads/items/wayfarer_1.jpg', 15),
('uploads/items/messenger_1.jpg', 16),
('uploads/items/prx_1.jpg', 17),
('uploads/items/macbook_1.jpg', 18),
('uploads/items/switch_1.jpg', 19),
('uploads/items/mxmaster_1.jpg', 20),
('uploads/items/lamp_1.jpg', 24),
('uploads/items/azulejo_1.jpg', 25),
('uploads/items/telescope_1.jpg', 27),
('uploads/items/rug_1.jpg', 28),
('uploads/items/forerunner_1.jpg', 29),
('uploads/items/kettlebells_1.jpg', 30),
('uploads/items/rockrider_1.jpg', 31),
('uploads/items/af1_1.jpg', 41),
('uploads/items/docs_1.jpg', 43),
('uploads/items/dyson_1.jpg', 47),
('uploads/items/espresso_1.jpg', 48),
('uploads/items/airfryer_1.jpg', 49);

SELECT setval(pg_get_serial_sequence('transaction', 'id'), (SELECT MAX(id) FROM transaction));
SELECT setval(pg_get_serial_sequence('auction', 'id'), (SELECT MAX(id) FROM auction));
SELECT setval(pg_get_serial_sequence('item', 'id'), (SELECT MAX(id) FROM item));
SELECT setval(pg_get_serial_sequence('bid', 'id'), (SELECT MAX(id) FROM bid));
SELECT setval(pg_get_serial_sequence('notification', 'id'), (SELECT MAX(id) FROM notification));

COMMIT;
