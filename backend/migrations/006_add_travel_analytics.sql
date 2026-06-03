-- Migration: 006_add_travel_analytics.sql
-- Adds nationality to users, reason/rating/review to travels

ALTER TABLE users
ADD COLUMN nationality VARCHAR(100) DEFAULT NULL AFTER gender;

ALTER TABLE travels
ADD COLUMN country VARCHAR(2) DEFAULT NULL AFTER destination,
ADD COLUMN reason ENUM('lazer', 'trabalho', 'estudo', 'familia', 'saude', 'aventura', 'cultura', 'romance', 'outro') DEFAULT NULL AFTER currency,
ADD COLUMN rating TINYINT(1) DEFAULT NULL COMMENT '1-5' AFTER status,
ADD COLUMN review TEXT DEFAULT NULL AFTER rating,
ADD COLUMN highlights VARCHAR(500) DEFAULT NULL AFTER review,
ADD COLUMN companion ENUM('sozinho', 'casal', 'familia', 'amigos', 'grupo') DEFAULT NULL AFTER highlights;

CREATE TABLE IF NOT EXISTS travel_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    travel_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT(1) NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review TEXT,
    highlights VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (travel_id) REFERENCES travels(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_reviews_travel (travel_id),
    INDEX idx_reviews_user (user_id)
) ENGINE=InnoDB;

-- Run: console migrate
