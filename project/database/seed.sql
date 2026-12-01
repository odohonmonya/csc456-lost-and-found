-- Author: Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026, American University of Nigeria
-- Synthetic seed data (no real people). All demo accounts use the password:  Demo@2026!
-- Run after schema.sql:  mysql -u root -p aun_lost_found < database/seed.sql
USE aun_lost_found;

INSERT INTO users (id, full_name, email, phone, password_hash, role) VALUES
 (1, 'Campus Security Desk', 'demo.admin@aun.edu.ng',   '08000000001', '$2y$10$vJtd10UHd5BxkWeUfaHQ2.KaLY0w.sc/xeJESMoNl1TFn1IO5pxnq', 'admin'),
 (2, 'Amina Bello',          'demo.amina@aun.edu.ng',   '08000000002', '$2y$10$vJtd10UHd5BxkWeUfaHQ2.KaLY0w.sc/xeJESMoNl1TFn1IO5pxnq', 'member'),
 (3, 'Tunde Okafor',         'demo.tunde@aun.edu.ng',   '08000000003', '$2y$10$vJtd10UHd5BxkWeUfaHQ2.KaLY0w.sc/xeJESMoNl1TFn1IO5pxnq', 'member'),
 (4, 'Grace Musa',           'demo.grace@aun.edu.ng',   '08000000004', '$2y$10$vJtd10UHd5BxkWeUfaHQ2.KaLY0w.sc/xeJESMoNl1TFn1IO5pxnq', 'member'),
 (5, 'Ibrahim Yusuf',        'demo.ibrahim@aun.edu.ng', '08000000005', '$2y$10$vJtd10UHd5BxkWeUfaHQ2.KaLY0w.sc/xeJESMoNl1TFn1IO5pxnq', 'member');

INSERT INTO categories (id, name, slug) VALUES
 (1, 'Electronics', 'electronics'), (2, 'ID & cards', 'id-cards'), (3, 'Keys', 'keys'),
 (4, 'Bags', 'bags'), (5, 'Books & stationery', 'books'), (6, 'Clothing', 'clothing'),
 (7, 'Jewelry & accessories', 'accessories'), (8, 'Other', 'other');

INSERT INTO campus_zones (id, name, slug, description) VALUES
 (1, 'Academic core',       'academic-core',     'Library, lecture halls and school buildings'),
 (2, 'Residential',         'residential',       'Student hostels'),
 (3, 'Sports & recreation', 'sports-recreation', 'Sports complex and pitches'),
 (4, 'Admin & services',    'admin-services',    'Cafeteria, offices and service points');

INSERT INTO locations (id, zone_id, name, slug) VALUES
 (1, 1, 'Main Library',          'main-library'),
 (2, 1, 'SITC Building',         'sitc-building'),
 (3, 1, 'Lecture Hall Complex',  'lecture-halls'),
 (4, 4, 'Cafeteria',             'cafeteria'),
 (5, 4, 'Student Affairs Office','student-affairs'),
 (6, 2, 'Male Hostel Block A',   'male-hostel-a'),
 (7, 2, 'Female Hostel Block B', 'female-hostel-b'),
 (8, 3, 'Sports Complex',        'sports-complex'),
 (9, 3, 'Football Pitch',        'football-pitch');

INSERT INTO items (id, reporter_id, report_type, title, public_description, private_details, category_id, location_id, event_date, status, resolved_at, created_at) VALUES
 (1, 2, 'found', 'Black laptop charger', 'Black laptop charger left on a reading table on the second floor.', '65W HP brick, sticker with initials under the brick', 1, 1, '2026-09-28', 'open', NULL, '2026-09-28 14:10:00'),
 (2, 4, 'found', 'AUN student ID card', 'Student ID card found near the cafeteria entrance.', 'Name and ID number printed; photo shows a student wearing glasses', 2, 4, '2026-10-01', 'under_review', NULL, '2026-10-01 12:40:00'),
 (3, 2, 'found', 'Blue Samsung phone in clear case', 'Blue Samsung phone in a clear case, found in a lab after the evening session.', 'Lock-screen photo of a beach; crack on the top-left corner', 1, 2, '2026-09-20', 'resolved', '2026-09-22 10:05:00', '2026-09-20 19:30:00'),
 (4, 3, 'lost',  'Three keys on a red lanyard', 'Lost three keys on a red lanyard somewhere around the hostel.', 'One key has a small number tag', 3, 6, '2026-10-03', 'open', NULL, '2026-10-03 21:00:00'),
 (5, 5, 'found', 'Grey backpack with laptop sleeve', 'Grey backpack left in a lecture hall after a morning class.', 'Contains course notes and a calculator with a scratched name', 4, 3, '2026-10-05', 'open', NULL, '2026-10-05 11:20:00'),
 (6, 4, 'found', 'Calculus textbook', 'Calculus textbook, 8th edition, left at a study carrel.', 'Owner name written on the inside cover', 5, 1, '2026-10-02', 'open', NULL, '2026-10-02 16:45:00'),
 (7, 2, 'found', 'Navy AUN hoodie', 'Navy AUN hoodie, size M, left on the bleachers.', 'Small ink stain on the left cuff', 6, 8, '2026-09-30', 'open', NULL, '2026-09-30 18:05:00'),
 (8, 4, 'lost',  'Silver wristwatch', 'Lost a silver wristwatch during an evening match.', 'Engraving on the back of the watch face', 7, 9, '2026-09-27', 'open', NULL, '2026-09-27 20:15:00'),
 (9, 2, 'found', 'Single car key', 'Single car key with a black rubber head handed in at the front desk.', 'Toyota key, remote button worn', 3, 5, '2026-09-15', 'resolved', '2026-09-17 09:30:00', '2026-09-15 08:50:00'),
 (10, 5, 'found', 'White wireless earbuds case', 'White wireless earbuds charging case found in the common room.', 'Case lid has a tiny star sticker inside', 1, 7, '2026-10-06', 'under_review', NULL, '2026-10-06 22:10:00'),
 (11, 3, 'found', 'Glasses in a brown case', 'Prescription glasses in a brown hard case, found under a table.', 'Optician label inside the case', 7, 4, '2026-10-04', 'open', NULL, '2026-10-04 13:25:00'),
 (12, 5, 'lost',  'Green wallet', 'Lost a green wallet between lecture halls.', 'Contains a bank card and a library card', 2, 3, '2026-10-07', 'withdrawn', NULL, '2026-10-07 10:00:00');

INSERT INTO claims (id, item_id, claimant_id, ownership_evidence, status, decided_by, decision_note, decided_at, created_at) VALUES
 (1, 2,  3, 'It is my ID card. The ID number ends in 0451 and my photo on it shows me wearing glasses.', 'pending', NULL, NULL, NULL, '2026-10-02 09:15:00'),
 (2, 3,  3, 'My phone. Lock screen is a beach photo from Lagos and the top-left corner is cracked.', 'approved', 1, 'Evidence matched private details; owner unlocked the phone at the desk.', '2026-09-22 10:05:00', '2026-09-21 08:30:00'),
 (3, 3,  4, 'I lost a blue phone around SITC that week, I think it is mine.', 'rejected', 1, 'Another claim for this item was approved.', '2026-09-22 10:05:00', '2026-09-21 12:00:00'),
 (4, 9,  5, 'Toyota Corolla key, the unlock button is worn and the key has a black rubber head.', 'approved', 1, 'Key opened the claimant''s car in the staff car park.', '2026-09-17 09:30:00', '2026-09-16 15:00:00'),
 (5, 10, 4, 'These are my earbuds. There is a small gold star sticker inside the lid of the case.', 'pending', NULL, NULL, NULL, '2026-10-07 07:45:00');

UPDATE items SET resolved_claim_id = 2 WHERE id = 3;
UPDATE items SET resolved_claim_id = 4 WHERE id = 9;

INSERT INTO status_history (item_id, claim_id, entity, from_status, to_status, changed_by, note, changed_at) VALUES
 (1, NULL, 'item', NULL, 'open', 2, 'Found item reported', '2026-09-28 14:10:00'),
 (2, NULL, 'item', NULL, 'open', 4, 'Found item reported', '2026-10-01 12:40:00'),
 (2, 1, 'claim', NULL, 'pending', 3, 'Claim submitted', '2026-10-02 09:15:00'),
 (2, NULL, 'item', 'open', 'under_review', 3, 'Claim received', '2026-10-02 09:15:00'),
 (3, NULL, 'item', NULL, 'open', 2, 'Found item reported', '2026-09-20 19:30:00'),
 (3, 2, 'claim', NULL, 'pending', 3, 'Claim submitted', '2026-09-21 08:30:00'),
 (3, NULL, 'item', 'open', 'under_review', 3, 'Claim received', '2026-09-21 08:30:00'),
 (3, 3, 'claim', NULL, 'pending', 4, 'Claim submitted', '2026-09-21 12:00:00'),
 (3, 2, 'claim', 'pending', 'approved', 1, 'Claim approved', '2026-09-22 10:05:00'),
 (3, 3, 'claim', 'pending', 'rejected', 1, 'Another claim for this item was approved.', '2026-09-22 10:05:00'),
 (3, NULL, 'item', 'under_review', 'resolved', 1, 'Returned to owner', '2026-09-22 10:05:00'),
 (4, NULL, 'item', NULL, 'open', 3, 'Lost item reported', '2026-10-03 21:00:00'),
 (5, NULL, 'item', NULL, 'open', 5, 'Found item reported', '2026-10-05 11:20:00'),
 (6, NULL, 'item', NULL, 'open', 4, 'Found item reported', '2026-10-02 16:45:00'),
 (7, NULL, 'item', NULL, 'open', 2, 'Found item reported', '2026-09-30 18:05:00'),
 (8, NULL, 'item', NULL, 'open', 4, 'Lost item reported', '2026-09-27 20:15:00'),
 (9, NULL, 'item', NULL, 'open', 2, 'Found item reported', '2026-09-15 08:50:00'),
 (9, 4, 'claim', NULL, 'pending', 5, 'Claim submitted', '2026-09-16 15:00:00'),
 (9, NULL, 'item', 'open', 'under_review', 5, 'Claim received', '2026-09-16 15:00:00'),
 (9, 4, 'claim', 'pending', 'approved', 1, 'Claim approved', '2026-09-17 09:30:00'),
 (9, NULL, 'item', 'under_review', 'resolved', 1, 'Returned to owner', '2026-09-17 09:30:00'),
 (10, NULL, 'item', NULL, 'open', 5, 'Found item reported', '2026-10-06 22:10:00'),
 (10, 5, 'claim', NULL, 'pending', 4, 'Claim submitted', '2026-10-07 07:45:00'),
 (10, NULL, 'item', 'open', 'under_review', 4, 'Claim received', '2026-10-07 07:45:00'),
 (11, NULL, 'item', NULL, 'open', 3, 'Found item reported', '2026-10-04 13:25:00'),
 (12, NULL, 'item', NULL, 'open', 5, 'Lost item reported', '2026-10-07 10:00:00'),
 (12, NULL, 'item', 'open', 'withdrawn', 5, 'Withdrawn by reporter', '2026-10-08 09:00:00');
