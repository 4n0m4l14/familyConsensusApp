CREATE DATABASE IF NOT EXISTS family_app;
USE family_app;
SET NAMES utf8mb4;

CREATE TABLE families (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    family_id INT NULL, 
    name VARCHAR(50) NOT NULL,
    icon VARCHAR(50) DEFAULT '📌',
    color VARCHAR(20) DEFAULT 'bg-gray-200', 
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL, 
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    avatar_icon VARCHAR(50) DEFAULT '👤', 
    family_id INT NULL,
    role ENUM('ADMIN', 'USER') DEFAULT 'USER',
    vote_weight INT DEFAULT 1,
    membership_status ENUM('PENDING', 'APPROVED', 'REJECTED', 'INACTIVE') DEFAULT 'PENDING',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE SET NULL
);

CREATE TABLE badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description VARCHAR(255) NOT NULL,
    icon VARCHAR(50) DEFAULT '🏆',
    requirement_code VARCHAR(50) NOT NULL, 
    level INT DEFAULT 1,                   
    required_count INT DEFAULT 1,          
    UNIQUE KEY (requirement_code, level)   
);

CREATE TABLE user_badges (
    user_id INT NOT NULL,
    badge_id INT NOT NULL,
    awarded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, badge_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE
);

CREATE TABLE decisions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    family_id INT NOT NULL,
    creator_id INT NULL,
    category_id INT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('DEBATING', 'VOTING', 'APPROVED', 'REJECTED', 'COMPLETED', 'EXPIRED') DEFAULT 'DEBATING',
    friction_level ENUM('LOW', 'HIGH') NOT NULL,
    deadline DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    estimated_cost DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE arguments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    decision_id INT NOT NULL,
    creator_id INT NOT NULL,
    parent_id INT NULL,
    type ENUM('PRO', 'CON', 'ALT', 'INFO') NOT NULL,
    content VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (decision_id) REFERENCES decisions(id) ON DELETE CASCADE,
    FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES arguments(id) ON DELETE CASCADE
);

CREATE TABLE reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    argument_id INT NOT NULL,
    user_id INT NOT NULL,
    reaction_type ENUM('LIKE', 'LOVE', 'LAUGH', 'DISAGREE') NOT NULL,
    UNIQUE KEY (argument_id, user_id), 
    FOREIGN KEY (argument_id) REFERENCES arguments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE final_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    decision_id INT NOT NULL,
    user_id INT NOT NULL,
    selected_alternative_id INT NOT NULL,
    weight INT DEFAULT 1,
    UNIQUE KEY (decision_id, user_id),
    FOREIGN KEY (decision_id) REFERENCES decisions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (selected_alternative_id) REFERENCES arguments(id) ON DELETE RESTRICT
);

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE delegations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    delegate_id INT NOT NULL,
    category_id INT NULL, 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (user_id, category_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (delegate_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE push_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    endpoint TEXT NOT NULL,
    p256dh VARCHAR(255) NOT NULL,
    auth VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Seed de Categorías Globales (Disponibles para todas las familias)
INSERT INTO categories (family_id, name, icon, color) VALUES 
(NULL, 'Comida', '🍕', 'bg-orange-100'), 
(NULL, 'Viajes', '✈️', 'bg-blue-100'),
(NULL, 'Finanzas', '💰', 'bg-emerald-100'),
(NULL, 'Hogar', '🏠', 'bg-emerald-100'),
(NULL, 'Ocio', '🍿', 'bg-purple-100');
