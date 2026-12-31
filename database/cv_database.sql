-- =====================================================
-- Schema (MySQL 8+) based on the ER diagram
-- =====================================================
CREATE DATABASE cv_social_db;
USE cv_social_db;

-- ---------- users ----------
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    role       ENUM('admin', 'member') NOT NULL,
    username   VARCHAR(50) NOT NULL,
    email      VARCHAR(254) NOT NULL,
    phone      VARCHAR(24) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATE,
    bio VARCHAR(500) NULL,
    avatar MEDIUMTEXT NULL,
    expertise TEXT NULL,
    presence ENUM('available','away','busy') NOT NULL DEFAULT 'available',
    is_banned TINYINT(1) NOT NULL DEFAULT 0,
    github_username VARCHAR(39) NULL,
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_username (username)
);

-- ---------- friendships ----------
CREATE TABLE friendships (
    relation_id INT AUTO_INCREMENT PRIMARY KEY,
    user_Id_1   INT NOT NULL,
    user_Id_2   INT NOT NULL,
    status      ENUM('pending', 'accepted', 'blocked') NOT NULL,
    FOREIGN KEY (user_Id_1) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user_Id_2) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------- posts ----------
CREATE TABLE posts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(200),
    body       TEXT,
    user_id    INT NOT NULL,
    status     ENUM('draft', 'published', 'archived') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    cv_id INT NULL,
    downloads INT NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------- templates ----------
CREATE TABLE templates (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100),
    description VARCHAR(255)
);

-- ---------- styles ----------
CREATE TABLE styles (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100),
    description VARCHAR(255)
);

-- ---------- template_styles (junction table) ----------
CREATE TABLE template_styles (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    temp_id  INT,
    style_id INT,
    FOREIGN KEY (temp_id)  REFERENCES templates(id) ON DELETE CASCADE,
    FOREIGN KEY (style_id) REFERENCES styles(id)    ON DELETE CASCADE
);

-- ---------- CVs ----------
CREATE TABLE CVs (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    name               VARCHAR(100),
    status             ENUM('draft', 'completed', 'shared'),
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by_user_Id INT,
    temp_id            INT,
    content MEDIUMTEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by_user_Id) REFERENCES users(id)     ON DELETE CASCADE,
    FOREIGN KEY (temp_id)            REFERENCES templates(id) ON DELETE SET NULL
);

ALTER TABLE posts
    ADD UNIQUE KEY uq_posts_cv_id (cv_id),
    ADD CONSTRAINT fk_posts_cv FOREIGN KEY (cv_id) REFERENCES CVs(id) ON DELETE CASCADE;

CREATE TABLE post_reactions (
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    type ENUM('like','dislike') NOT NULL,
    PRIMARY KEY (post_id, user_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    body VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE cv_shares (
    cv_id INT NOT NULL,
    user_id INT NOT NULL,
    PRIMARY KEY (cv_id, user_id),
    FOREIGN KEY (cv_id) REFERENCES CVs(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    target_type ENUM('user','post','comment') NOT NULL,
    target_id INT NOT NULL,
    reason VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    recipient_id INT NOT NULL,
    body VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- Sample data
-- =====================================================

-- users
INSERT INTO users (id, name, role, username, email, phone, password_hash, created_at) VALUES
(1, 'Amar Hodžić',    'admin',     'amar_h',   'amar.h@example.com', '+38761000001', '$2y$10$kHfQ14j1t8zw7Ng9IWutyOrzK9CRWWymRQO2KOmaqlpgjDu/z/dHW', '2026-01-10'),
(2, 'Lejla Begić',    'member'   , 'lejla_b',  'lejla.b@example.com', '+38761000002', '$2y$10$kHfQ14j1t8zw7Ng9IWutyOrzK9CRWWymRQO2KOmaqlpgjDu/z/dHW', '2026-02-14'),
(3, 'Emir Kovač',     'member',    'emir_k',   'emir.k@example.com', '+38761000003', '$2y$10$kHfQ14j1t8zw7Ng9IWutyOrzK9CRWWymRQO2KOmaqlpgjDu/z/dHW', '2026-03-03'),
(4, 'Sara Delić',     'member',    'sara_d',   'sara.d@example.com', '+38761000004', '$2y$10$kHfQ14j1t8zw7Ng9IWutyOrzK9CRWWymRQO2KOmaqlpgjDu/z/dHW', '2026-04-21'),
(5, 'Tarik Mehić',    'member',    'tarik_m',  'tarik.m@example.com', '+38761000005', '$2y$10$kHfQ14j1t8zw7Ng9IWutyOrzK9CRWWymRQO2KOmaqlpgjDu/z/dHW', '2026-05-30');

-- friendships
INSERT INTO friendships (relation_id, user_Id_1, user_Id_2, status) VALUES
(1, 1, 2, 'accepted'),
(2, 1, 3, 'accepted'),
(3, 2, 4, 'pending'),
(4, 3, 5, 'accepted'),
(5, 4, 5, 'blocked');

-- posts
INSERT INTO posts (id, title, body, user_id, status, created_at) VALUES
(1, 'Welcome to the platform', 'Excited to start building my CV here!',           1, 'published', '2026-06-01 09:15:00'),
(2, 'Tips for a great CV',     'Keep it to one page and highlight achievements.', 2, 'published', '2026-06-05 14:30:00'),
(3, 'My job hunt journey',     'Draft notes about my job search so far...',       3, 'draft',     '2026-07-12 18:45:00'),
(4, 'Choosing a template',     'I tried three templates and here is what I found.', 4, 'published', '2026-08-20 11:00:00'),
(5, 'Old announcement',        'This post is no longer relevant.',                5, 'archived',  '2026-09-02 08:20:00');

-- templates
INSERT INTO templates (id, name, description) VALUES
(1, 'Classic',   'Traditional single-column CV layout'),
(2, 'Modern',    'Two-column layout with a sidebar'),
(3, 'Creative',  'Colorful design for creative professionals');

-- styles
INSERT INTO styles (id, name, description) VALUES
(1, 'Serif Font',     'Uses a classic serif typeface'),
(2, 'Dark Theme',     'Dark background with light text'),
(3, 'Minimalist',     'Lots of whitespace and simple lines'),
(4, 'Colorful Icons', 'Adds colored icons next to sections');

-- template_styles
INSERT INTO template_styles (id, temp_id, style_id) VALUES
(1, 1, 1),
(2, 1, 3),
(3, 2, 2),
(4, 2, 3),
(5, 3, 4),
(6, 3, 2);

-- CVs
INSERT INTO CVs (id, name, status, created_at, created_by_user_Id, temp_id) VALUES
(1, 'Amar - Software Engineer CV',  'completed', '2026-06-10 10:00:00', 1, 2),
(2, 'Lejla - Marketing CV',         'shared',    '2026-06-18 13:25:00', 2, 3),
(3, 'Emir - Graduate CV',           'draft',     '2026-07-25 16:40:00', 3, 1),
(4, 'Sara - Designer Portfolio CV', 'completed', '2026-08-30 09:05:00', 4, 3),
(5, 'Tarik - General CV',           'draft',     '2026-09-15 19:10:00', 5, NULL);