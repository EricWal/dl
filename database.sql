-- Create the database
CREATE DATABASE IF NOT EXISTS cards_db;
USE cards_db;

-- Create the cards table
CREATE TABLE IF NOT EXISTS cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    card_id INT UNIQUE NOT NULL,
    date DATE NOT NULL,
    obtainable BOOLEAN NOT NULL DEFAULT TRUE
);

-- Add an index on card_id for faster lookups
CREATE INDEX idx_card_id ON cards(card_id);

-- Create the playmats table
CREATE TABLE IF NOT EXISTS playmats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    playmat_id INT UNIQUE NOT NULL,
    playmat_name VARCHAR(255) NOT NULL,
    playmat_type ENUM('animated','static') NOT NULL,
    image_url TEXT NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    playmat_date DATE DEFAULT NULL,
    playmat_name_customized TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1
);

CREATE INDEX idx_playmat_id ON playmats(playmat_id);
CREATE INDEX idx_playmat_type ON playmats(playmat_type);

-- Frames table (only used for animated playmats)
CREATE TABLE IF NOT EXISTS playmat_frames (
    id INT AUTO_INCREMENT PRIMARY KEY,
    playmat_id INT NOT NULL,
    frame_order INT NOT NULL,                 -- 0, 1, 2, 3...
    image_url TEXT NOT NULL,
    
    UNIQUE KEY unique_frame (playmat_id, frame_order),
    FOREIGN KEY (playmat_id) REFERENCES playmats(playmat_id) ON DELETE CASCADE
);