CREATE DATABASE IF NOT EXISTS ai_quiz_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ai_quiz_app;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_plain VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_states (
  username VARCHAR(50) PRIMARY KEY,
  state_json LONGTEXT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO users (id, username, password_plain) VALUES
  (1, 'Arda', 'Arda81'),
  (2, 'Irem', 'Irem23')
ON DUPLICATE KEY UPDATE password_plain = VALUES(password_plain);

INSERT IGNORE INTO user_states (username, state_json) VALUES
  ('Arda', '{}'),
  ('Irem', '{}');