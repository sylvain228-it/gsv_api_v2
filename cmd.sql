-- INSERT INTO users (name, phone, email, adresse, role, status, password, synced, last_sync_time, created_at, updated_at) VALUES
-- ('Kossi Agbeko', '22890000001', 'kossi.agbeko@example.com', 'Lomé', 'admin', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Akouvi Ama', '22890000002', 'akouvi.ama@example.com', 'Adidogomé', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Kodjo Mensah', '22890000003', 'kodjo.mensah@example.com', 'Agoè', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Adjowa Esi', '22890000004', 'adjowa.esi@example.com', 'Bè', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Yawovi Dossou', '22890000005', 'yawovi.dossou@example.com', 'Tokoin', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Mawuli Komi', '22890000006', 'mawuli.komi@example.com', 'Akodesséwa', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Elom Tchalla', '22890000007', 'elom.tchalla@example.com', 'Kpalimé', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Essi Ayaba', '22890000008', 'essi.ayaba@example.com', 'Aného', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Senyo Dzifa', '22890000009', 'senyo.dzifa@example.com', 'Atakpamé', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Amavi Kafui', '22890000010', 'amavi.kafui@example.com', 'Dapaong', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- INSERT INTO supplyers (name, phone, email, adresse, synced, last_sync_time, created_at, updated_at) VALUES
-- ('ETS Adonai', '22891000001', 'contact@adonai.tg', 'Lomé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('ETS Mawuli', '22891000002', 'info@mawuli.tg', 'Kpalimé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('ETS Adjowa', '22891000003', 'service@adjowa.tg', 'Atakpamé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('ETS Agbéko', '22891000004', 'vente@agbeko.tg', 'Sokodé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('ETS Akouvi', '22891000005', 'contact@akouvi.tg', 'Dapaong', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('ETS Kodjo', '22891000006', 'contact@kodjo.tg', 'Tsévié', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('ETS Mensah', '22891000007', 'contact@mensah.tg', 'Kara', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('ETS Essi', '22891000008', 'contact@essi.tg', 'Mango', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('ETS Komi', '22891000009', 'contact@komi.tg', 'Lomé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('ETS Dzifa', '22891000010', 'contact@dzifa.tg', 'Tabligbo', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- INSERT INTO clients (name, user_id, phone, email, adresse, type, synced, last_sync_time, created_at, updated_at) VALUES
-- ('Kokou Adom', 1, '22892000001', 'kokou.adom@example.com', 'Lomé', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Ama Dzidzor', 2, '22892000002', 'ama.dzidzor@example.com', 'Adidogomé', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Sena Komlan', 3, '22892000003', 'sena.komlan@example.com', 'Agoè', 'grossiste', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Akouvi Mawuse', 4, '22892000004', 'akouvi.mawuse@example.com', 'Kpalimé', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Yawovi Teko', 5, '22892000005', 'yawovi.teko@example.com', 'Sokodé', 'grossiste', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Komi Atsu', 6, '22892000006', 'komi.atsu@example.com', 'Tsévié', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Esi Afua', 7, '22892000007', 'esi.afua@example.com', 'Atakpamé', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Elom Kossi', 8, '22892000008', 'elom.kossi@example.com', 'Dapaong', 'grossiste', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Ayaba Mawuli', 9, '22892000009', 'ayaba.mawuli@example.com', 'Mango', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Dzifa Senyo', 10, '22892000010', 'dzifa.senyo@example.com', 'Aného', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- INSERT INTO familles (name, description, synced, last_sync_time, created_at, updated_at) VALUES
-- ('Plomberie', 'Articles de plomberie', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Électricité', 'Matériels et accessoires électriques', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Outillage', 'Outils divers', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Construction', 'Matériaux de construction', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Peinture', 'Produits de peinture et décoration', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Quincaillerie', 'Produits de quincaillerie', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Soudure', 'Accessoires de soudure', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Carrelage', 'Produits de carrelage', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Sanitaire', 'Produits sanitaires', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- ('Jardinage', 'Articles pour jardinage', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- INSERT INTO categories (famille_id, name, user_id, description, synced, last_sync_time, created_at, updated_at) VALUES
-- (1, 'Tuyaux PVC', 1, 'Tuyaux et raccords', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (1, 'Robinetterie', 2, 'Robinets et accessoires', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (2, 'Câbles électriques', 3, 'Différents types de câbles', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (2, 'Appareillages', 4, 'Prises, interrupteurs et disjoncteurs', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (3, 'Outils manuels', 5, 'Tournevis, marteaux, clés', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (3, 'Outils électriques', 6, 'Perceuses, meuleuses', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (4, 'Matériaux lourds', 7, 'Ciment, fer à béton, sable', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (5, 'Peinture acrylique', 8, 'Peintures intérieures et extérieures', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (6, 'Quincaillerie générale', 9, 'Clous, vis, boulons', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (8, 'Carreaux sol et mur', 10, 'Différentes tailles de carreaux', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- INSERT INTO produits 
-- (famille_id, category_id, supplyer_id, user_id, name, description, cover, price, stock, seuil, barcode, synced, last_sync_time, created_at, updated_at) 
-- VALUES
-- (1, 1, 1, 1, 'Pompe à eau', 'Pompe électrique 220V', 'pompe.jpg', 15000, 50, 5, 'PRD0001', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (1, 1, 2, 1, 'Câble électrique 2.5mm', 'Bobine 100m cuivre pur', 'cable2.5.jpg', 25000, 100, 10, 'PRD0002', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (2, 3, 1, 2, 'Ampoule LED 12W', 'Blanc chaud E27', 'ampoule12w.jpg', 1200, 200, 20, 'PRD0003', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (2, 3, 2, 2, 'Prise murale double', 'Prise encastrable avec terre', 'prise.jpg', 1800, 150, 15, 'PRD0004', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (3, 2, 1, 3, 'Interrupteur simple', 'Modèle encastré blanc', 'interrupteur.jpg', 1000, 180, 10, 'PRD0005', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (3, 2, 2, 3, 'Disjoncteur 20A', 'Protection électrique monophasé', 'disjoncteur.jpg', 3500, 120, 10, 'PRD0006', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (1, 4, 3, 1, 'Clé à molette', 'Outil universel 8 pouces', 'cle.jpg', 2500, 80, 5, 'PRD0007', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (1, 4, 3, 2, 'Tournevis plat', 'Tournevis isolé 150mm', 'tournevis.jpg', 800, 100, 10, 'PRD0008', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (4, 5, 4, 2, 'Tuyau PVC 32mm', 'Tube 4 mètres pression', 'pvc32.jpg', 3500, 60, 6, 'PRD0009', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (4, 5, 4, 3, 'Tuyau PVC 50mm', 'Tube 4 mètres pression', 'pvc50.jpg', 6000, 40, 5, 'PRD0010', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (4, 5, 4, 1, 'Coude PVC 32mm', 'Raccord pour tuyauterie', 'coude32.jpg', 1200, 90, 10, 'PRD0011', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (4, 5, 5, 1, 'Coude PVC 50mm', 'Raccord coudé', 'coude50.jpg', 1800, 70, 8, 'PRD0012', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (5, 6, 2, 3, 'Peinture blanche 10L', 'Peinture acrylique intérieure', 'peinture.jpg', 18000, 25, 5, 'PRD0013', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (5, 6, 2, 2, 'Peinture bleue 10L', 'Peinture acrylique extérieure', 'peinturebleu.jpg', 19000, 20, 5, 'PRD0014', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (6, 7, 3, 1, 'Ciment 50kg', 'Sac ciment CPJ 35', 'ciment.jpg', 5200, 300, 20, 'PRD0015', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (6, 7, 3, 2, 'Clous 5cm', 'Boîte de 1kg clous acier', 'clous.jpg', 1500, 150, 15, 'PRD0016', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (7, 8, 4, 2, 'Fer à béton 8mm', 'Barre 6 mètres', 'fer8.jpg', 2500, 400, 30, 'PRD0017', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (7, 8, 4, 3, 'Fer à béton 12mm', 'Barre 6 mètres', 'fer12.jpg', 4800, 350, 25, 'PRD0018', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (8, 9, 5, 1, 'Carreau 40x40', 'Boîte de 12 carreaux', 'carreau40.jpg', 8000, 50, 5, 'PRD0019', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
-- (8, 9, 5, 1, 'Carreau 60x60', 'Boîte de 8 carreaux', 'carreau60.jpg', 12000, 40, 5, 'PRD0020', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);


-- Pour chaque table, ajoute la colonne 'saved_code' dans l'INSERT

INSERT INTO users (name, phone, email, adresse, role, status, password, synced, last_sync_time, created_at, updated_at, saved_code) VALUES
('Kossi Agbeko', '22890000001', 'kossi.agbeko@example.com', 'Lomé', 'admin', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Akouvi Ama', '22890000002', 'akouvi.ama@example.com', 'Adidogomé', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Kodjo Mensah', '22890000003', 'kodjo.mensah@example.com', 'Agoè', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Adjowa Esi', '22890000004', 'adjowa.esi@example.com', 'Bè', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Yawovi Dossou', '22890000005', 'yawovi.dossou@example.com', 'Tokoin', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Mawuli Komi', '22890000006', 'mawuli.komi@example.com', 'Akodesséwa', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Elom Tchalla', '22890000007', 'elom.tchalla@example.com', 'Kpalimé', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Essi Ayaba', '22890000008', 'essi.ayaba@example.com', 'Aného', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Senyo Dzifa', '22890000009', 'senyo.dzifa@example.com', 'Atakpamé', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Amavi Kafui', '22890000010', 'amavi.kafui@example.com', 'Dapaong', 'staff', 'active', '$2a$10$iYp.WhRchjauDYan/OjuJuUmubheu55rpPaCbIxW5rFhLBVuDF9Nm', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111);

INSERT INTO supplyers (name, phone, email, adresse, synced, last_sync_time, created_at, updated_at, saved_code) VALUES
('ETS Adonai', '22891000001', 'contact@adonai.tg', 'Lomé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('ETS Mawuli', '22891000002', 'info@mawuli.tg', 'Kpalimé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('ETS Adjowa', '22891000003', 'service@adjowa.tg', 'Atakpamé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('ETS Agbéko', '22891000004', 'vente@agbeko.tg', 'Sokodé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('ETS Akouvi', '22891000005', 'contact@akouvi.tg', 'Dapaong', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('ETS Kodjo', '22891000006', 'contact@kodjo.tg', 'Tsévié', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('ETS Mensah', '22891000007', 'contact@mensah.tg', 'Kara', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('ETS Essi', '22891000008', 'contact@essi.tg', 'Mango', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('ETS Komi', '22891000009', 'contact@komi.tg', 'Lomé', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('ETS Dzifa', '22891000010', 'contact@dzifa.tg', 'Tabligbo', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111);

INSERT INTO clients (name, user_id, phone, email, adresse, type, synced, last_sync_time, created_at, updated_at, saved_code) VALUES
('Kokou Adom', 1, '22892000001', 'kokou.adom@example.com', 'Lomé', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Ama Dzidzor', 2, '22892000002', 'ama.dzidzor@example.com', 'Adidogomé', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Sena Komlan', 3, '22892000003', 'sena.komlan@example.com', 'Agoè', 'grossiste', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Akouvi Mawuse', 4, '22892000004', 'akouvi.mawuse@example.com', 'Kpalimé', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Yawovi Teko', 5, '22892000005', 'yawovi.teko@example.com', 'Sokodé', 'grossiste', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Komi Atsu', 6, '22892000006', 'komi.atsu@example.com', 'Tsévié', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Esi Afua', 7, '22892000007', 'esi.afua@example.com', 'Atakpamé', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Elom Kossi', 8, '22892000008', 'elom.kossi@example.com', 'Dapaong', 'grossiste', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Ayaba Mawuli', 9, '22892000009', 'ayaba.mawuli@example.com', 'Mango', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Dzifa Senyo', 10, '22892000010', 'dzifa.senyo@example.com', 'Aného', 'detail', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111);

INSERT INTO familles (name, description, synced, last_sync_time, created_at, updated_at, saved_code) VALUES
('Plomberie', 'Articles de plomberie', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Électricité', 'Matériels et accessoires électriques', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Outillage', 'Outils divers', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Construction', 'Matériaux de construction', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Peinture', 'Produits de peinture et décoration', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Quincaillerie', 'Produits de quincaillerie', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Soudure', 'Accessoires de soudure', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Carrelage', 'Produits de carrelage', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Sanitaire', 'Produits sanitaires', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
('Jardinage', 'Articles pour jardinage', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111);

INSERT INTO categories (famille_id, name, user_id, description, synced, last_sync_time, created_at, updated_at, saved_code) VALUES
(1, 'Tuyaux PVC', 1, 'Tuyaux et raccords', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(1, 'Robinetterie', 2, 'Robinets et accessoires', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(2, 'Câbles électriques', 3, 'Différents types de câbles', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(2, 'Appareillages', 4, 'Prises, interrupteurs et disjoncteurs', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(3, 'Outils manuels', 5, 'Tournevis, marteaux, clés', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(3, 'Outils électriques', 6, 'Perceuses, meuleuses', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(4, 'Matériaux lourds', 7, 'Ciment, fer à béton, sable', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(5, 'Peinture acrylique', 8, 'Peintures intérieures et extérieures', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(6, 'Quincaillerie générale', 9, 'Clous, vis, boulons', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(8, 'Carreaux sol et mur', 10, 'Différentes tailles de carreaux', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111);

INSERT INTO produits 
(famille_id, category_id, supplyer_id, user_id, name, description, cover, price, stock, seuil, barcode, synced, last_sync_time, created_at, updated_at, saved_code) 
VALUES
(1, 1, 1, 1, 'Pompe à eau', 'Pompe électrique 220V', 'pompe.jpg', 15000, 50, 5, 'PRD0001', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(1, 1, 2, 1, 'Câble électrique 2.5mm', 'Bobine 100m cuivre pur', 'cable2.5.jpg', 25000, 100, 10, 'PRD0002', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(2, 3, 1, 2, 'Ampoule LED 12W', 'Blanc chaud E27', 'ampoule12w.jpg', 1200, 200, 20, 'PRD0003', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(2, 3, 2, 2, 'Prise murale double', 'Prise encastrable avec terre', 'prise.jpg', 1800, 150, 15, 'PRD0004', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(3, 2, 1, 3, 'Interrupteur simple', 'Modèle encastré blanc', 'interrupteur.jpg', 1000, 180, 10, 'PRD0005', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(3, 2, 2, 3, 'Disjoncteur 20A', 'Protection électrique monophasé', 'disjoncteur.jpg', 3500, 120, 10, 'PRD0006', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(1, 4, 3, 1, 'Clé à molette', 'Outil universel 8 pouces', 'cle.jpg', 2500, 80, 5, 'PRD0007', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(1, 4, 3, 2, 'Tournevis plat', 'Tournevis isolé 150mm', 'tournevis.jpg', 800, 100, 10, 'PRD0008', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(4, 5, 4, 2, 'Tuyau PVC 32mm', 'Tube 4 mètres pression', 'pvc32.jpg', 3500, 60, 6, 'PRD0009', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(4, 5, 4, 3, 'Tuyau PVC 50mm', 'Tube 4 mètres pression', 'pvc50.jpg', 6000, 40, 5, 'PRD0010', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(4, 5, 4, 1, 'Coude PVC 32mm', 'Raccord pour tuyauterie', 'coude32.jpg', 1200, 90, 10, 'PRD0011', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(4, 5, 5, 1, 'Coude PVC 50mm', 'Raccord coudé', 'coude50.jpg', 1800, 70, 8, 'PRD0012', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(5, 6, 2, 3, 'Peinture blanche 10L', 'Peinture acrylique intérieure', 'peinture.jpg', 18000, 25, 5, 'PRD0013', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(5, 6, 2, 2, 'Peinture bleue 10L', 'Peinture acrylique extérieure', 'peinturebleu.jpg', 19000, 20, 5, 'PRD0014', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(6, 7, 3, 1, 'Ciment 50kg', 'Sac ciment CPJ 35', 'ciment.jpg', 5200, 300, 20, 'PRD0015', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(6, 7, 3, 2, 'Clous 5cm', 'Boîte de 1kg clous acier', 'clous.jpg', 1500, 150, 15, 'PRD0016', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(7, 8, 4, 2, 'Fer à béton 8mm', 'Barre 6 mètres', 'fer8.jpg', 2500, 400, 30, 'PRD0017', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(7, 8, 4, 3, 'Fer à béton 12mm', 'Barre 6 mètres', 'fer12.jpg', 4800, 350, 25, 'PRD0018', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(8, 9, 5, 1, 'Carreau 40x40', 'Boîte de 12 carreaux', 'carreau40.jpg', 8000, 50, 5, 'PRD0019', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111),
(8, 9, 5, 1, 'Carreau 60x60', 'Boîte de 8 carreaux', 'carreau60.jpg', 12000, 40, 5, 'PRD0020', 1,CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, FLOOR(RAND() * (9999-1111+1)) + 1111);





-- #
UPDATE categories SET saved_code = UUID();

UPDATE mouvements m
JOIN produits p ON m.produit_id = p.id
SET m.unit_price = p.price
WHERE m.type = 'out';