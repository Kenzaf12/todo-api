-- Create database
CREATE DATABASE IF NOT EXISTS todo_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE todo_api;

-- Create todos table
CREATE TABLE IF NOT EXISTS todos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    completed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data
INSERT INTO todos (title, description, completed) VALUES
('Apprendre PHP', 'Créer une API REST complète', 1),
('Étudier MySQL', 'Comprendre les bases de données relationnelles', 1),
('Projet GitHub', 'Pusher mes projets sur GitHub', 0),
('Forum entreprises', 'Préparer mon CV et mes projets', 0),
('Stage BTS', 'Continuer mon stage au Ministère de la Santé', 0);

-- Create index for better performance
CREATE INDEX idx_completed ON todos(completed);
CREATE INDEX idx_created_at ON todos(created_at);