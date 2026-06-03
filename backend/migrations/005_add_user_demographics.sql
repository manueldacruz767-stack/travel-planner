-- Migration: 005_add_user_demographics.sql
-- Adds birth_date and gender columns for demographic analytics

ALTER TABLE users
ADD COLUMN birth_date DATE DEFAULT NULL AFTER avatar,
ADD COLUMN gender ENUM('male', 'female', 'other', 'prefer_not_to_say') DEFAULT NULL AFTER birth_date;

-- Note: run `console migrate` to apply this migration
