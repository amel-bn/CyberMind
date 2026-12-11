-- CyberMind 2027 - database schema

DROP DATABASE IF EXISTS conference;
CREATE DATABASE conference CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE conference;

-- 1. The conference (exactly one row)
CREATE TABLE conference_info (
  id                 TINYINT UNSIGNED NOT NULL DEFAULT 1 PRIMARY KEY,
  titre              VARCHAR(150) NOT NULL,
  theme              VARCHAR(150) NOT NULL,
  slogan             VARCHAR(200),
  description_courte TEXT,
  description        TEXT,
  objectifs          TEXT,
  public_cible       TEXT,
  date_debut         DATETIME NOT NULL,
  date_fin           DATETIME NOT NULL,
  lieu_nom           VARCHAR(150) NOT NULL,
  salle_principale   VARCHAR(100),
  adresse            VARCHAR(255) NOT NULL,
  latitude           DECIMAL(9,6),
  longitude          DECIMAL(9,6),
  capacite           INT UNSIGNED NOT NULL DEFAULT 100,
  email_contact      VARCHAR(150),
  lien_linkedin      VARCHAR(255),
  lien_facebook      VARCHAR(255),
  lien_instagram     VARCHAR(255),
  CONSTRAINT une_seule_ligne CHECK (id = 1)
) ENGINE=InnoDB;

-- 2. Topics (6 cards)
CREATE TABLE themes (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  ordre       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  titre       VARCHAR(150) NOT NULL,
  description VARCHAR(255),
  mots_cles   VARCHAR(255)
) ENGINE=InnoDB;

-- 3. Organizer accounts (login only, never shown publicly)
CREATE TABLE organisateurs (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  nom                VARCHAR(100) NOT NULL,
  email              VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe       VARCHAR(255) NOT NULL,
  date_creation      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  derniere_connexion DATETIME NULL
) ENGINE=InnoDB;

-- 4. Organizing team shown on the site (no passwords here)
CREATE TABLE equipe (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nom         VARCHAR(100) NOT NULL,
  role        VARCHAR(100) NOT NULL,
  institution VARCHAR(150),
  photo       VARCHAR(255),
  ordre       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  afficher    TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- 5. Speakers
CREATE TABLE intervenants (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(100) NOT NULL,
  fonction   VARCHAR(200),
  biographie TEXT,
  sujet      VARCHAR(255),
  photo      VARCHAR(255),
  ordre      TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- 6. Days of the program (tab + theme of each day)
CREATE TABLE jours (
  jour       DATE PRIMARY KEY,
  theme_jour VARCHAR(200) NOT NULL
) ENGINE=InnoDB;

-- 7. Sessions
CREATE TABLE programme (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  jour           DATE NOT NULL,
  heure_debut    TIME NOT NULL,
  heure_fin      TIME NULL,
  titre          VARCHAR(255) NOT NULL,
  salle          VARCHAR(100),
  type_session   ENUM('break','ceremony','keynote','talk','workshop','panel') NOT NULL,
  intervenant_id INT NULL,
  note           VARCHAR(150) NULL,
  FOREIGN KEY (jour) REFERENCES jours(jour) ON UPDATE CASCADE,
  FOREIGN KEY (intervenant_id) REFERENCES intervenants(id) ON DELETE SET NULL,
  INDEX idx_jour_heure (jour, heure_debut)
) ENGINE=InnoDB;

-- 8. Registrations
CREATE TABLE inscriptions (
  id                   INT AUTO_INCREMENT PRIMARY KEY,
  nom                  VARCHAR(100) NOT NULL,
  prenom               VARCHAR(100) NOT NULL,
  email                VARCHAR(150) NOT NULL UNIQUE,
  telephone            VARCHAR(30),
  organisation         VARCHAR(150),
  categorie            ENUM('student','professional','academic') NOT NULL,
  certificat_path      VARCHAR(255) NULL,
  conditions_acceptees TINYINT(1) NOT NULL DEFAULT 0,
  statut               ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
  date_inscription     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_statut (statut),
  INDEX idx_date (date_inscription)
) ENGINE=InnoDB;

-- 9. Sessions chosen by each registrant
CREATE TABLE inscription_sessions (
  inscription_id INT NOT NULL,
  session_id     INT NOT NULL,
  PRIMARY KEY (inscription_id, session_id),
  FOREIGN KEY (inscription_id) REFERENCES inscriptions(id) ON DELETE CASCADE,
  FOREIGN KEY (session_id)     REFERENCES programme(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Contact messages
CREATE TABLE messages_contact (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  sujet      VARCHAR(200) NOT NULL,
  message    TEXT NOT NULL,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  lu         TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ================= SAMPLE DATA (from the homepage) =================

INSERT INTO conference_info
 (id, titre, theme, slogan, description_courte, description, objectifs, public_cible,
  date_debut, date_fin, lieu_nom, salle_principale, adresse, latitude, longitude,
  capacite, email_contact, lien_linkedin)
VALUES
 (1, 'CyberMind 2027', 'Robotics & Deep Learning',
  'Towards Intelligent and Autonomous Systems.',
  'Explore the latest advances in robotics and deep learning with researchers, engineers and innovators building intelligent, autonomous machines that perceive, learn and act in the real world.',
  'CyberMind 2027 brings together researchers, engineers, students and innovators to explore how robotics and deep learning are shaping intelligent, autonomous systems. Discover new ideas, share research and discuss the challenges and opportunities of the machines of tomorrow.',
  'Share the latest research in robotics and deep learning. Connect researchers, engineers and students. Discuss the challenges of building intelligent and autonomous machines.',
  'Researchers, academics, engineers, students and innovators in robotics and artificial intelligence.',
  '2027-05-20 09:30:00', '2027-05-23 17:00:00',
  'Zénith', 'Salle Ahmed Bey', 'Zénith, Constantine, Algeria',
  36.365000, 6.614700, 300, 'info@cybermind2027.org', NULL);

INSERT INTO themes (ordre, titre, description, mots_cles) VALUES
 (1,'Deep Learning Foundations','Neural networks, model architectures and the training methods behind modern AI.','Neural networks,Transformers,Optimization'),
 (2,'Perception & Computer Vision','How robots see, understand and map the world around them.','Object detection,3D vision,Sensor fusion'),
 (3,'Reinforcement Learning & Control','Robots that learn by trial and error and plan precise motion.','Reinforcement learning,Motion planning,Robot control'),
 (4,'Autonomous Systems','Self-driving vehicles, drones and machines that navigate on their own.','Autonomous vehicles,Drones,Navigation & SLAM'),
 (5,'Generative AI & Foundation Models','Large models that understand language, images and actions.','Language models,Vision-language,Robot learning'),
 (6,'Human-Robot Interaction & Ethics','Safe, trustworthy robots that work alongside people.','Collaborative robots,Safety & trust,Responsible AI');

INSERT INTO intervenants (nom, fonction, sujet, photo, ordre) VALUES
 ('Prof. Fei-Fei Li','AI Researcher · TEC University','Spatial Intelligence and the Future of Generative AI','images/FF.png',1),
 ('Prof. Marc Raibert','Robotics Pioneer · Founder of Boston Dynamics','Dynamic Robotics and the Future of Autonomous Machines','images/Boston.jfif',2),
 ('Prof. Cynthia Breazeal','MIT Professor · Social Robotics Researcher','Human-Robot Interaction and the Rise of Social Robots','images/CB.png',3),
 ('Andrej Karpathy','AI Researcher · Former Tesla AI Director','Neural Networks, Large Language Models and the Future of Generative AI','images/AK.jpg',4),
 ('Prof. Daniela Rus','MIT Professor · Director of CSAIL','Autonomous Robotics and the Future of Intelligent Systems','images/DR.jpg',5);

INSERT INTO equipe (nom, role, institution, ordre) VALUES
 ('Benahmed Yasmine Ayat Errahmene', 'General Chair', 'University of Constantine', 1),
 ('Benchiheb Amel', 'Public Relations & Partnerships', 'University of Constantine', 2),
 ('Hadile Hajez', 'Logistics and Partnerships', 'University of Constantine', 3);
INSERT INTO jours (jour, theme_jour) VALUES

 ('2027-05-20','Deep Learning Foundations & Generative AI'),
 ('2027-05-21','Perception & Computer Vision'),
 ('2027-05-22','Reinforcement Learning & Autonomous Systems'),
 ('2027-05-23','Social Robotics, Research & Future Directions');

INSERT INTO programme (jour, heure_debut, titre, salle, type_session, intervenant_id, note) VALUES
 -- Day 1
 ('2027-05-20','08:30','Registration and welcome coffee','Conference foyer','break',NULL,NULL),
 ('2027-05-20','09:30','Opening ceremony','Salle Ahmed Bey','ceremony',NULL,NULL),
 ('2027-05-20','10:30','Keynote: Neural Networks and the Future of Generative AI','Salle Ahmed Bey','keynote',4,NULL),
 ('2027-05-20','12:30','Lunch break',NULL,'break',NULL,NULL),
 ('2027-05-20','14:00','Deep Learning Foundations: From Neural Networks to Intelligent Models','Research Hall','talk',NULL,NULL),
 ('2027-05-20','16:00','Workshop: Building and Training Deep Learning Models','Workshop room','workshop',NULL,NULL),
 -- Day 2
 ('2027-05-21','09:00','Keynote: Spatial Intelligence and the Future of Generative AI','Salle Ahmed Bey','keynote',1,NULL),
 ('2027-05-21','10:45','Computer Vision: Teaching Machines to See and Understand','Research Hall','talk',NULL,NULL),
 ('2027-05-21','12:30','Lunch break',NULL,'break',NULL,NULL),
 ('2027-05-21','14:00','Workshop: Image Recognition and Object Detection','Workshop room','workshop',NULL,NULL),
 ('2027-05-21','16:00','Panel: Computer Vision in Robotics and Autonomous Systems','Salle Ahmed Bey','panel',NULL,NULL),
 -- Day 3
 ('2027-05-22','09:00','Keynote: Dynamic Robotics and the Future of Autonomous Machines','Salle Ahmed Bey','keynote',2,NULL),
 ('2027-05-22','10:45','Reinforcement Learning and Intelligent Robot Control','Research Hall','talk',NULL,NULL),
 ('2027-05-22','12:30','Lunch break',NULL,'break',NULL,NULL),
 ('2027-05-22','14:00','Workshop: Robot Learning and Autonomous Navigation','Robotics Lab','workshop',NULL,NULL),
 ('2027-05-22','16:00','Panel: The Challenges of Building Autonomous Robots','Salle Ahmed Bey','panel',NULL,NULL),
 -- Day 4
 ('2027-05-23','09:00','Keynote: Human-Robot Interaction and the Rise of Social Robots','Salle Ahmed Bey','keynote',3,NULL),
 ('2027-05-23','10:45','Social Robotics and Human-Centered Intelligent Systems','Research Hall','talk',NULL,NULL),
 ('2027-05-23','12:30','Lunch break',NULL,'break',NULL,NULL),
 ('2027-05-23','14:00','Student and Academic Research Presentations','Salle Ahmed Bey','talk',NULL,NULL),
 ('2027-05-23','15:00','Panel: The Future of Robotics and Artificial Intelligence','Salle Ahmed Bey','panel',NULL,'All invited speakers'),
 ('2027-05-23','16:00','Awards, recognition and closing ceremony','Salle Ahmed Bey','ceremony',NULL,NULL);

--  registrations to test the dashboard later
INSERT INTO inscriptions (nom, prenom, email, telephone, organisation, categorie, conditions_acceptees, statut) VALUES
 ('Boumakik','Basmala','basmala@example.com','0555000001','University of Constantine','academic',1,'confirmed'),
 ('Haddad','Akram','akram@example.com','0555000002','Tech Corp','professional',1,'pending'),
 ('Mansouri','Lina','lina@example.com','0555000003','University of Constantine','student',1,'rejected');
