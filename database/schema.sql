-- Library Management System (Library V2) - database schema
-- Target: MySQL 5.7+ / MariaDB 10.3+   (engine InnoDB, charset utf8mb4)
-- Usage:  mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS library_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_v2;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_attempts, chatbot_history, digital_resources, announcements, feedback_messages,
  contact_messages, user_preferences, settings, favourites, notifications, book_requests,
  borrow_requests, reservations, issues, book_copies, books, categories,
  registration_requests, users, roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- users & access
CREATE TABLE roles (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(30) NOT NULL UNIQUE            -- admin | librarian | student | faculty
) ENGINE=InnoDB;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id       INT UNSIGNED NOT NULL,
  full_name     VARCHAR(120) NOT NULL,
  username      VARCHAR(60)  NOT NULL UNIQUE,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,         -- password_hash() / bcrypt
  department    VARCHAR(100) NULL,
  semester      VARCHAR(20)  NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE registration_requests (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(120) NOT NULL,
  username      VARCHAR(60)  NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  department    VARCHAR(100) NULL,
  semester      VARCHAR(20)  NULL,
  status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reviewed_by   INT UNSIGNED NULL,
  reviewed_at   DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_regreq_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- catalogue
CREATE TABLE categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE books (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id    INT UNSIGNED NULL,
  title          VARCHAR(255) NOT NULL,
  author         VARCHAR(255) NOT NULL,
  isbn           VARCHAR(20)  NULL,
  publisher      VARCHAR(150) NULL,
  published_year SMALLINT     NULL,
  edition        VARCHAR(50)  NULL,
  language       VARCHAR(50)  NOT NULL DEFAULT 'English',
  format         VARCHAR(20)  NOT NULL DEFAULT 'print',
  description    TEXT NULL,
  course_tag     VARCHAR(100) NULL,
  genre_tag      VARCHAR(100) NULL,
  times_issued   INT UNSIGNED NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_books_title (title),
  KEY idx_books_isbn (isbn),
  CONSTRAINT fk_books_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- One row per physical copy: inventory = COUNT of copies, availability = status
CREATE TABLE book_copies (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  book_id        INT UNSIGNED NOT NULL,
  accession_no   VARCHAR(40)  NOT NULL UNIQUE,
  shelf_location VARCHAR(60)  NULL,
  status         ENUM('available','issued','reserved','lost','damaged') NOT NULL DEFAULT 'available',
  CONSTRAINT fk_copies_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- circulation
CREATE TABLE issues (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  copy_id       INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NOT NULL,
  issued_by     INT UNSIGNED NULL,
  issue_date    DATE NOT NULL,
  due_date      DATE NOT NULL,
  return_date   DATE NULL,
  fine_amount   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  renewal_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status        ENUM('issued','returned') NOT NULL DEFAULT 'issued',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_issues_user_status (user_id, status),
  KEY idx_issues_due (due_date),
  CONSTRAINT fk_issues_copy   FOREIGN KEY (copy_id)   REFERENCES book_copies(id),
  CONSTRAINT fk_issues_user   FOREIGN KEY (user_id)   REFERENCES users(id),
  CONSTRAINT fk_issues_issuer FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reservations (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  book_id      INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  status       ENUM('pending','approved','fulfilled','cancelled') NOT NULL DEFAULT 'pending',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fulfilled_at DATETIME NULL,
  CONSTRAINT fk_res_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
  CONSTRAINT fk_res_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE borrow_requests (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  book_id      INT UNSIGNED NOT NULL,
  message      TEXT NULL,
  status       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at DATETIME NULL,
  processed_by INT UNSIGNED NULL,
  CONSTRAINT fk_br_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_br_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
  CONSTRAINT fk_br_proc FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE book_requests (          -- "please buy this book" suggestions from students
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  title      VARCHAR(255) NOT NULL,
  author     VARCHAR(255) NULL,
  reason     TEXT NULL,
  course     VARCHAR(100) NULL,
  status     VARCHAR(20) NOT NULL DEFAULT 'pending',
  admin_note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookreq_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE favourites (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  book_id    INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_fav (user_id, book_id),
  CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- communication
CREATE TABLE notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  title      VARCHAR(150) NOT NULL,
  message    TEXT NOT NULL,
  type       VARCHAR(30) NOT NULL DEFAULT 'info',
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE announcements (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(200) NOT NULL,
  message    TEXT NOT NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ann_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NULL,
  name        VARCHAR(120) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  subject     VARCHAR(200) NOT NULL,
  message     TEXT NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'new',     -- new | read | resolved
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  resolved_by INT UNSIGNED NULL,
  CONSTRAINT fk_cm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_cm_res  FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE feedback_messages (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NULL,
  name         VARCHAR(120) NULL,
  email        VARCHAR(150) NULL,
  category     VARCHAR(50) NOT NULL DEFAULT 'general',
  message      TEXT NOT NULL,
  is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
  status       VARCHAR(20) NOT NULL DEFAULT 'new',    -- new | resolved
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at  DATETIME NULL,
  resolved_by  INT UNSIGNED NULL,
  CONSTRAINT fk_fb_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_fb_res  FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE chatbot_history (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  mode_used    VARCHAR(20) NOT NULL,                  -- offline | online
  user_message TEXT NOT NULL,
  bot_reply    TEXT NOT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_chat_user (user_id),
  CONSTRAINT fk_chat_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE digital_resources (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(255) NOT NULL,
  description   TEXT NULL,
  course        VARCHAR(100) NULL,
  subject_name  VARCHAR(150) NULL,
  semester      VARCHAR(20)  NULL,
  resource_type VARCHAR(20)  NOT NULL DEFAULT 'pdf',  -- pdf | ppt | doc | audio | other
  file_path     VARCHAR(255) NOT NULL,
  file_size     VARCHAR(30)  NULL,
  uploaded_by   INT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_dr_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- configuration
CREATE TABLE settings (                -- single row, id = 1
  id                   TINYINT UNSIGNED PRIMARY KEY,
  fine_per_day         DECIMAL(8,2) NOT NULL DEFAULT 5.00,
  borrow_limit_student TINYINT UNSIGNED NOT NULL DEFAULT 3,
  borrow_limit_faculty TINYINT UNSIGNED NOT NULL DEFAULT 5,
  default_loan_days    TINYINT UNSIGNED NOT NULL DEFAULT 14
) ENGINE=InnoDB;

CREATE TABLE user_preferences (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             INT UNSIGNED NOT NULL UNIQUE,
  preferred_dashboard VARCHAR(30) NOT NULL DEFAULT 'default',
  theme_preference    VARCHAR(20) NOT NULL DEFAULT 'system',
  compact_mode        TINYINT(1)  NOT NULL DEFAULT 0,
  large_text          TINYINT(1)  NOT NULL DEFAULT 0,
  CONSTRAINT fk_pref_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Failed logins, used to throttle brute-force attempts (rows older than a day are purged automatically)
CREATE TABLE login_attempts (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username     VARCHAR(150) NOT NULL,
  ip           VARCHAR(45)  NOT NULL,
  attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_la_user_ip (username, ip, attempted_at),
  KEY idx_la_ip (ip, attempted_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- required reference data
INSERT INTO roles (name) VALUES ('admin'), ('librarian'), ('student'), ('faculty');
INSERT INTO settings (id, fine_per_day, borrow_limit_student, borrow_limit_faculty, default_loan_days)
VALUES (1, 5.00, 3, 5, 14);
