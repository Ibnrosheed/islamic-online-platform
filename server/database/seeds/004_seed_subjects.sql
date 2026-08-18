-- ============================================================
-- Seed 004: Subjects (Islamic Academic Curriculum)
-- Project  : Islamic Online Learning Platform
-- Safe to re-run: INSERT IGNORE
-- ============================================================
USE `islamic_learning_platform`;

INSERT IGNORE INTO `subjects` (`name`, `slug`, `description`, `status`, `sort_order`) VALUES
('Qur\'an',          'quran',          'Study of the Holy Qur\'an including recitation, memorisation and tafsir.', 'ACTIVE', 1),
('Tajweed',          'tajweed',        'Rules and science of proper Qur\'anic recitation.', 'ACTIVE', 2),
('Hadith',           'hadith',         'Study of the sayings, actions and approvals of the Prophet Muhammad ﷺ.', 'ACTIVE', 3),
('Fiqh',             'fiqh',           'Islamic jurisprudence: understanding and applying Shari\'ah rulings.', 'ACTIVE', 4),
('Aqeedah',          'aqeedah',        'Islamic theology and creed — foundational beliefs of Islam.', 'ACTIVE', 5),
('Seerah',           'seerah',         'Biography and life of the Prophet Muhammad ﷺ.', 'ACTIVE', 6),
('Islamic Studies',  'islamic-studies','General Islamic education covering history, ethics and civilization.', 'ACTIVE', 7),
('Arabic Language',  'arabic',         'Classical and Modern Standard Arabic language and grammar.', 'ACTIVE', 8);

SELECT * FROM `subjects`;
