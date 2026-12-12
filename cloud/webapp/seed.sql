-- Tradewind Logistics - demo data for VM-CLOUD-WEB (test T8, D044)
-- Fictitious company and fictitious shipments. The "users" table holds FAKE values only.
DROP TABLE IF EXISTS shipments;
DROP TABLE IF EXISTS users;
CREATE TABLE shipments(
  id INTEGER PRIMARY KEY,
  ref TEXT, origin TEXT, destination TEXT,
  status TEXT, eta TEXT, weight_kg REAL);
INSERT INTO shipments(ref,origin,destination,status,eta,weight_kg) VALUES
 ('TW-1001','Tanger Med','Casablanca','Livré','2026-12-08',12.5),
 ('TW-1002','Casablanca','Tanger','En transit','2026-12-12',3.2),
 ('TW-1003','Agadir','Marrakech','Au hub','2026-12-13',48.0),
 ('TW-1004','Rabat','Fès','En préparation','2026-12-15',7.8),
 ('TW-1005','Casablanca','Oujda','En transit','2026-12-14',22.1),
 ('TW-1006','Valence (Espagne)','Tanger Med','Au hub','2026-12-14',540.0),
 ('TW-1007','Tanger Med','Lisbonne (Portugal)','En transit','2026-12-13',860.5),
 ('TW-1008','Anvers (Belgique)','Casablanca','En préparation','2026-12-18',1210.0),
 ('TW-1009','Marrakech','Paris (France)','En transit','2026-12-15',4.6),
 ('TW-1010','Oujda','Rabat','Livré','2026-12-10',9.9),
 ('TW-1011','Fès','Agadir','En préparation','2026-12-16',15.3),
 ('TW-1012','Tanger Med','Madrid (Espagne)','Au hub','2026-12-17',312.0);
CREATE TABLE users(id INTEGER PRIMARY KEY, login TEXT, secret TEXT);
INSERT INTO users(login,secret) VALUES
 ('admin','FAKE-flag-for-T8'),
 ('ops','FAKE-not-a-real-secret');
