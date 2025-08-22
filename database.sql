CREATE DATABASE incidencias_db;
USE incidencias_db;

-- Tabla usuarios
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('reporter', 'validator') NOT NULL
);

-- Tabla provincias
CREATE TABLE provinces (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

-- Tabla municipios
CREATE TABLE municipalities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    province_id INT NOT NULL,
    FOREIGN KEY (province_id) REFERENCES provinces(id)
);

-- Tabla barrios
CREATE TABLE neighborhoods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    municipality_id INT NOT NULL,
    FOREIGN KEY (municipality_id) REFERENCES municipalities(id)
);

-- Tabla tipos de incidencias
CREATE TABLE incident_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL
);

-- Tabla incidencias
CREATE TABLE incidents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    title VARCHAR(255) NOT NULL,
    types JSON NOT NULL,
    description TEXT NOT NULL,
    province_id INT NOT NULL,
    municipality_id INT NOT NULL,
    neighborhood_id INT,
    lat DECIMAL(10,8) NOT NULL,
    lng DECIMAL(11,8) NOT NULL,
    deaths INT DEFAULT 0,
    injured INT DEFAULT 0,
    loss DECIMAL(15,2) DEFAULT 0.00,
    social_link VARCHAR(255),
    photo VARCHAR(255),
    status ENUM('pending', 'approved') DEFAULT 'pending',
    user_id INT NOT NULL,
    FOREIGN KEY (province_id) REFERENCES provinces(id),
    FOREIGN KEY (municipality_id) REFERENCES municipalities(id),
    FOREIGN KEY (neighborhood_id) REFERENCES neighborhoods(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabla comentarios
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (incident_id) REFERENCES incidents(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabla correcciones
CREATE TABLE corrections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_id INT NOT NULL,
    user_id INT NOT NULL,
    deaths INT,
    injured INT,
    province_id INT,
    municipality_id INT,
    loss DECIMAL(15,2),
    lat DECIMAL(10,8),
    lng DECIMAL(11,8),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    FOREIGN KEY (incident_id) REFERENCES incidents(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Datos iniciales
INSERT INTO provinces (name) VALUES ('Santo Domingo'), ('Santiago');
INSERT INTO municipalities (name, province_id) VALUES ('Distrito Nacional', 1), ('Santiago de los Caballeros', 2);
INSERT INTO neighborhoods (name, municipality_id) VALUES ('Gazcue', 1), ('Los Jardines', 2);
INSERT INTO incident_types (name) VALUES ('accidente'), ('pelea'), ('robo'), ('desastre');

-- Usuario validador (pass: admin123)
INSERT INTO users (email, password, role) VALUES ('admin@val.com', '$2y$10$MH0SpDHrk.En2zrNaSi8Iu4UJGsn5dvpl.VLtEOWkUQ1pg987dqbe', 'validator');