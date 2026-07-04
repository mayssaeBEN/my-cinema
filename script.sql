
-- Création de la base

CREATE DATABASE IF NOT EXISTS my_cinema;
USE my_cinema;


-- Table : movies

CREATE TABLE movies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  duration INT NOT NULL,
  release_year INT NOT NULL,
  genre VARCHAR(100),
  director VARCHAR(100),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);


-- Table : rooms

CREATE TABLE rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  capacity INT NOT NULL,
  type VARCHAR(50),
  active BOOLEAN DEFAULT TRUE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);



-- Table : screenings

CREATE TABLE screenings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  movie_id INT NOT NULL,
  room_id INT NOT NULL,
  start_time DATETIME NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT fk_screening_movie
    FOREIGN KEY (movie_id)
    REFERENCES movies(id)
    ON DELETE RESTRICT,

  CONSTRAINT fk_screening_room
    FOREIGN KEY (room_id)
    REFERENCES rooms(id)
    ON DELETE RESTRICT
);


-- Données de test (optionnel mais recommandé)


INSERT INTO movies (title, description, duration, release_year, genre)
VALUES
('7 Day', 'Drama movie', 95, 2023, 'Drama'),
('Where', 'Mystery movie', 110, 2022, 'Mystery'),
('Ensemble', 'Drama movie', 105, 2021, 'Drama');

INSERT INTO rooms (name, capacity, type)
VALUES
('Salle Rose', 120, 'Premium'),
('Salle Beige', 80, 'Standard');


-- Index utilisé pour accélérer la recherche de chevauchement de séances par salle
CREATE INDEX idx_screenings_room_start ON screenings (room_id, start_time);

-- =====================================================
-- NOTE:
-- Le soft delete des salles s'appuie sur la colonne
-- `active` définie ci-dessus : une salle encore liée à
-- des séances est désactivée (active = 0) plutôt que
-- supprimée, afin de préserver l'historique des séances.
-- =====================================================
