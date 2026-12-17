-- =====================================================================
-- DELPHI дельфінарій: структура бази даних + початкові дані
-- Для MySQL 5.7+ / MariaDB 10.3+ (phpMyAdmin)
--
-- Як імпортувати: спочатку створіть порожню базу (наприклад `delphi`,
-- кодування utf8mb4_unicode_ci), відкрийте її в phpMyAdmin,
-- вкладка «Імпорт» -> оберіть цей файл -> «Вперед».
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW  IF EXISTS v_bookings;
DROP VIEW  IF EXISTS v_session_load;
DROP TABLE IF EXISTS inquiries;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS show_times;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS gallery;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS programs;
DROP TABLE IF EXISTS admins;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. Програми (шоу, плавання, свята): сторінки «Програми» та «Ціни»
-- ---------------------------------------------------------------------
CREATE TABLE programs (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug         VARCHAR(40)  NOT NULL,                 -- show / swim / party
  title        VARCHAR(120) NOT NULL,
  description  VARCHAR(500) NOT NULL,
  price_from   DECIMAL(8,2) NULL,                     -- NULL = ціни немає (запис / за запитом)
  price_note   VARCHAR(60)  NOT NULL DEFAULT '',      -- «від 250 грн», «попередній запис», «за запитом»
  bookable     TINYINT(1)   NOT NULL DEFAULT 0,       -- 1 = можна купити квиток онлайн
  sort_order   INT          NOT NULL DEFAULT 0,
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_programs_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Сеанси шоу (12:00, 15:00, 18:00): афіша і вибір часу у формі
-- ---------------------------------------------------------------------
CREATE TABLE show_times (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  program_id  INT UNSIGNED NOT NULL,
  show_time   TIME         NOT NULL,
  capacity    SMALLINT UNSIGNED NOT NULL DEFAULT 100, -- кількість місць на сеанс (змініть під свій зал)
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_show_time (program_id, show_time),
  CONSTRAINT fk_times_program FOREIGN KEY (program_id) REFERENCES programs(id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Заявки на квитки: те, що зараз вводиться у формі на сайті
--    (дата, час, кількість 1–8, ім'я, пошта) + статус «Очікує підтвердження»
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  show_time_id INT UNSIGNED NOT NULL,
  visit_date  DATE         NOT NULL,
  qty         TINYINT UNSIGNED NOT NULL,
  unit_price  DECIMAL(8,2) NOT NULL DEFAULT 250.00,   -- ціна на момент заявки
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  status      ENUM('new','confirmed','cancelled') NOT NULL DEFAULT 'new',
                                                      -- new = очікує підтвердження
  admin_note  VARCHAR(500) NULL,                      -- ваші нотатки
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bookings_date (visit_date, show_time_id),
  KEY idx_bookings_status (status),
  CONSTRAINT fk_bookings_time FOREIGN KEY (show_time_id) REFERENCES show_times(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_bookings_qty CHECK (qty BETWEEN 1 AND 8)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Запити на плавання, свята і групи (сторінка «Контакти»)
-- ---------------------------------------------------------------------
CREATE TABLE inquiries (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  program_id  INT UNSIGNED NULL,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  phone       VARCHAR(30)  NULL,
  wish_date   DATE         NULL,
  guests      SMALLINT UNSIGNED NULL,
  message     TEXT         NULL,
  status      ENUM('new','in_work','done') NOT NULL DEFAULT 'new',
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_inq_status (status),
  CONSTRAINT fk_inq_program FOREIGN KEY (program_id) REFERENCES programs(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Відгуки: публікуються тільки після вашого схвалення
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  author_name VARCHAR(100) NOT NULL,
  rating      TINYINT UNSIGNED NOT NULL DEFAULT 5,
  body        TEXT         NOT NULL,
  status      ENUM('pending','published','hidden') NOT NULL DEFAULT 'pending',
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reviews_status (status),
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Галерея (фото / відео)
-- ---------------------------------------------------------------------
CREATE TABLE gallery (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kind        ENUM('photo','video') NOT NULL,
  file_path   VARCHAR(255) NOT NULL,                  -- images/gallery.jpg або посилання на відео
  title       VARCHAR(150) NOT NULL DEFAULT '',
  is_published TINYINT(1)  NOT NULL DEFAULT 1,
  sort_order  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. Налаштування сайту (контакти, графік): міняються в phpMyAdmin без правки HTML
-- ---------------------------------------------------------------------
CREATE TABLE settings (
  `key`   VARCHAR(50)  NOT NULL,
  `value` VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Адміністратори (для власної адмін-панелі на PHP, якщо буде потрібна)
--    Пароль зберігається тільки як хеш (password_hash), ніколи відкритим текстом
-- ---------------------------------------------------------------------
CREATE TABLE admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  login         VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- ПОЧАТКОВІ ДАНІ (взято з вашого сайту)
-- =====================================================================
INSERT INTO programs (id, slug, title, description, price_from, price_note, bookable, sort_order) VALUES
 (1, 'show',  'Шоу з дельфінами',       'Яскрава програма для дітей і дорослих.',        250.00, 'від 250 грн',      1, 1),
 (2, 'swim',  'Плавання з дельфінами',  'Незабутня зустріч у супроводі тренера.',        NULL,   'попередній запис', 0, 2),
 (3, 'party', 'Дитячі свята і групи',   'Особливі моменти для великих компаній.',       NULL,   'за запитом',       0, 3);

INSERT INTO show_times (program_id, show_time, capacity) VALUES
 (1, '12:00:00', 100),
 (1, '15:00:00', 100),
 (1, '18:00:00', 100);

INSERT INTO gallery (kind, file_path, title, sort_order) VALUES
 ('photo', 'images/gallery.jpg', 'Фото дельфіна', 1);

INSERT INTO settings (`key`, `value`) VALUES
 ('email',      'delphi.info@gmail.com'),
 ('phone',      ''),
 ('address',    ''),
 ('work_hours', ''),
 ('ticket_price', '250');

-- =====================================================================
-- ЗРУЧНІ ПЕРЕГЛЯДИ (вкладка «Структура» -> відкрийте як звичайну таблицю)
-- =====================================================================

-- Усі заявки з назвою сеансу, часом і сумою
CREATE VIEW v_bookings AS
SELECT b.id,
       b.created_at                         AS received,
       b.visit_date,
       TIME_FORMAT(t.show_time, '%H:%i')    AS show_time,
       b.name, b.email, b.qty,
       b.qty * b.unit_price                 AS total_uah,
       CASE b.status
         WHEN 'new'       THEN 'Очікує підтвердження'
         WHEN 'confirmed' THEN 'Підтверджено'
         WHEN 'cancelled' THEN 'Скасовано'
       END                                  AS status_ua,
       b.status, b.admin_note
FROM bookings b
JOIN show_times t ON t.id = b.show_time_id
ORDER BY b.created_at DESC;

-- Завантаженість сеансів: скільки місць зайнято і скільки лишилось
CREATE VIEW v_session_load AS
SELECT b.visit_date,
       TIME_FORMAT(t.show_time, '%H:%i')               AS show_time,
       t.capacity,
       SUM(b.qty)                                      AS taken,
       t.capacity - SUM(b.qty)                         AS left_seats
FROM bookings b
JOIN show_times t ON t.id = b.show_time_id
WHERE b.status <> 'cancelled'
GROUP BY b.visit_date, t.id;

-- =====================================================================
-- ПРИКЛАД ЗАЯВКИ (можна видалити): перевірити, що все працює
-- =====================================================================
INSERT INTO bookings (show_time_id, visit_date, qty, name, email)
VALUES (2, CURDATE(), 3, 'Тестовий відвідувач', 'test@example.com');
