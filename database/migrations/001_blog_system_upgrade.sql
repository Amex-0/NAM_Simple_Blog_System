ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role ENUM('admin', 'author', 'reader') NOT NULL DEFAULT 'reader';

ALTER TABLE users
    MODIFY COLUMN role ENUM('admin', 'author', 'reader') NOT NULL DEFAULT 'reader';

ALTER TABLE users
    ADD COLUMN bio TEXT NULL,
    ADD COLUMN profile_image VARCHAR(255) NULL,
    ADD COLUMN website VARCHAR(255) NULL;

ALTER TABLE posts
    ADD COLUMN status ENUM('draft', 'published') NOT NULL DEFAULT 'published',
    ADD COLUMN category VARCHAR(100) NULL,
    ADD COLUMN tags VARCHAR(255) NULL,
    ADD COLUMN featured_image VARCHAR(255) NULL,
    ADD COLUMN slug VARCHAR(255) NULL,
    ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    parent_id INT NULL,
    content TEXT NOT NULL,
    status ENUM('visible', 'hidden', 'pinned') NOT NULL DEFAULT 'visible',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_comments_post_id (post_id),
    INDEX idx_comments_parent_id (parent_id)
);

CREATE TABLE IF NOT EXISTS post_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_post_like (post_id, user_id)
);

CREATE TABLE IF NOT EXISTS bookmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_bookmark (post_id, user_id)
);

CREATE TABLE IF NOT EXISTS site_settings (
    id TINYINT PRIMARY KEY,
    site_title VARCHAR(255) NOT NULL DEFAULT 'NAM Blog',
    site_tagline VARCHAR(255) NOT NULL DEFAULT 'Simple blog',
    theme_color VARCHAR(32) NOT NULL DEFAULT '#35639a',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO site_settings (id, site_title, site_tagline, theme_color)
VALUES (1, 'NAM Blog', 'Simple blog', '#35639a')
ON DUPLICATE KEY UPDATE id = id;

CREATE TABLE IF NOT EXISTS author_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_author_requests_user_id (user_id),
    INDEX idx_author_requests_status (status),
    INDEX idx_author_requests_created_at (created_at)
);

CREATE TABLE IF NOT EXISTS post_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NULL,
    visitor_hash VARCHAR(64) NOT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_post_views_post_id (post_id),
    INDEX idx_post_views_viewed_at (viewed_at),
    INDEX idx_post_views_visitor_hash (visitor_hash)
);