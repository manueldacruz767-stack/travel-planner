-- Itinerary items for day-by-day planning
CREATE TABLE IF NOT EXISTS itinerary_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    travel_id INT NOT NULL,
    day_number INT NOT NULL,
    date DATE DEFAULT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    location VARCHAR(255) DEFAULT NULL,
    category ENUM('sightseeing','food','transport','accommodation','activity','other') DEFAULT 'activity',
    budget DECIMAL(10,2) DEFAULT 0,
    start_time TIME DEFAULT NULL,
    end_time TIME DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (travel_id) REFERENCES travels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Expense tracking
CREATE TABLE IF NOT EXISTS travel_expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    travel_id INT NOT NULL,
    category ENUM('flight','accommodation','food','transport','activities','shopping','insurance','visa','other') NOT NULL DEFAULT 'other',
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT NULL,
    paid BOOLEAN DEFAULT FALSE,
    date DATE DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (travel_id) REFERENCES travels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Travel photos
CREATE TABLE IF NOT EXISTS travel_photos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    travel_id INT NOT NULL,
    caption VARCHAR(500) DEFAULT NULL,
    url VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (travel_id) REFERENCES travels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
