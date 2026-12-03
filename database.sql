CREATE DATABASE IF NOT EXISTS evoting_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE evoting_db;

CREATE TABLE IF NOT EXISTS admins (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS candidates (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nomor_urut INT NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  kelas VARCHAR(30) NOT NULL,
  foto VARCHAR(255) NOT NULL DEFAULT '',
  visi TEXT NOT NULL,
  misi TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS voters (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  kelas VARCHAR(30) NOT NULL,
  token VARCHAR(50) NOT NULL UNIQUE,
  rfid_uid VARCHAR(100) UNIQUE DEFAULT NULL,
  status_memilih TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS voter_registration_requests (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  kelas VARCHAR(30) NOT NULL,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  voter_id INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  handled_at DATETIME DEFAULT NULL,
  CONSTRAINT fk_registration_voter FOREIGN KEY (voter_id) REFERENCES voters(id) ON DELETE SET NULL,
  INDEX idx_registration_status (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS votes (
  id INT PRIMARY KEY AUTO_INCREMENT,
  voter_id INT NOT NULL UNIQUE,
  candidate_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_votes_voter FOREIGN KEY (voter_id) REFERENCES voters(id) ON DELETE RESTRICT,
  CONSTRAINT fk_votes_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  id INT PRIMARY KEY AUTO_INCREMENT,
  status_pemilihan ENUM('dibuka','ditutup') NOT NULL DEFAULT 'ditutup'
) ENGINE=InnoDB;

INSERT IGNORE INTO admins (username, password) VALUES
('admin', '$2y$10$wgpk61ohwTouL7OQ3rDPDedh7S2xfrf6995jukpAqOouwrxFZ/f8W');

INSERT INTO settings (status_pemilihan)
SELECT 'ditutup' WHERE NOT EXISTS (SELECT 1 FROM settings);

INSERT IGNORE INTO candidates (nomor_urut, nama, kelas, foto, visi, misi) VALUES
(1, 'Alya Putri', 'XI IPA 1', '', 'Mewujudkan OSIS yang aktif, kreatif, dan menjadi wadah aspirasi siswa.', 'Mengadakan kegiatan yang inklusif, meningkatkan komunikasi siswa dan sekolah, dan mengembangkan program kepedulian lingkungan.'),
(2, 'Raka Pratama', 'XI IPS 2', '', 'Membangun sekolah yang kolaboratif, berprestasi, dan nyaman bagi seluruh siswa.', 'Mendorong klub minat dan bakat, membuka kanal aspirasi rutin, dan menyelenggarakan kegiatan olahraga dan seni.'),
(3, 'Nadia Safitri', 'XII IPA 2', '', 'Menjadikan organisasi siswa yang transparan, responsif, dan berdampak positif.', 'Mempublikasikan program dan evaluasinya, mengadakan kegiatan literasi, dan memperkuat kolaborasi antarkelas.');

INSERT IGNORE INTO voters (nama, kelas, token, rfid_uid) VALUES
('Andi Saputra', 'X IPA 1', 'EV001A', '04A1B2C3'),
('Bunga Lestari', 'X IPA 2', 'EV002B', NULL),
('Citra Maharani', 'X IPS 1', 'EV003C', '04D4E5F6'),
('Dimas Akbar', 'XI IPA 1', 'EV004D', NULL),
('Eka Ramadhan', 'XI IPS 2', 'EV005E', NULL);
