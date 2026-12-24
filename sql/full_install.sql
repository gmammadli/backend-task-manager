-- WARNING: This script deletes existing tables.
-- Run it only on an empty database.

DROP TABLE IF EXISTS `task_tag`;
DROP TABLE IF EXISTS `task`;
DROP TABLE IF EXISTS `priority`;
DROP TABLE IF EXISTS `category`;
DROP TABLE IF EXISTS `status`;
DROP TABLE IF EXISTS `tag`;

CREATE TABLE `priority` (
  `idPriority` int NOT NULL AUTO_INCREMENT,
  `labelPriority` varchar(20) NOT NULL,
  PRIMARY KEY (`idPriority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `priority` VALUES
(1, 'High'),
(2, 'Medium'),
(3, 'Low');

CREATE TABLE `category` (
  `idCategory` int NOT NULL AUTO_INCREMENT,
  `labelCategory` varchar(50) NOT NULL,
  PRIMARY KEY (`idCategory`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `category` VALUES
(1, 'Work'),
(2, 'Personal'),
(3, 'Health & Fitness'),
(4, 'Education'),
(5, 'Shopping'),
(6, 'Finance'),
(7, 'Other');

CREATE TABLE `status` (
  `idStatus` int NOT NULL AUTO_INCREMENT,
  `labelStatus` varchar(30) NOT NULL,
  PRIMARY KEY (`idStatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `status` VALUES
(1, 'Not Started'),
(2, 'In Progress'),
(3, 'Completed'),
(4, 'On Hold'),
(5, 'Cancelled');

CREATE TABLE `task` (
  `idTask` int NOT NULL AUTO_INCREMENT,
  `titleTask` varchar(100) NOT NULL,
  `descriptionTask` varchar(255),
  `dueDateTask` date,
  `createdAtTask` date NOT NULL,
  `idPriority` int NOT NULL,
  `idCategory` int NOT NULL,
  `idStatus` int NOT NULL,
  PRIMARY KEY (`idTask`),
  KEY `idPriority` (`idPriority`),
  KEY `idCategory` (`idCategory`),
  KEY `idStatus` (`idStatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `task` VALUES
(1, 'Prepare for math exam', 'Study chapters 5 to 8', '2025-04-10', '2025-03-20', 1, 4, 2),
(2, 'Finish DB project report', 'Write and submit final report', '2025-04-15', '2025-03-22', 1, 4, 2),
(3, 'Review lecture notes', 'Go through all slides from semester', '2025-04-08', '2025-03-23', 2, 4, 1),
(4, 'Submit assignment', 'Upload homework to Moodle', '2025-04-05', '2025-03-24', 1, 4, 3),
(5, 'Group project meeting', 'Meet team to discuss project tasks', '2025-04-03', '2025-03-25', 2, 1, 1);

CREATE TABLE `tag` (
  `idTag` int NOT NULL AUTO_INCREMENT,
  `labelTag` varchar(30) NOT NULL,
  PRIMARY KEY (`idTag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tag` VALUES
(1, 'urgent'),
(2, 'exam'),
(3, 'project'),
(4, 'study'),
(5, 'homework'),
(6, 'group'),
(7, 'deadline');

CREATE TABLE `task_tag` (
  `idTask` int NOT NULL,
  `idTag` int NOT NULL,
  KEY `idTask` (`idTask`),
  KEY `idTag` (`idTag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `task_tag` VALUES
(1, 2),(1, 1),
(2, 3),(2, 7),
(3, 4),(3, 2),
(4, 5),(4, 7),
(5, 6),(5, 3);
-- Новые поля задачи
ALTER TABLE task
  MODIFY createdAtTask DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN updatedAtTask DATETIME NULL AFTER createdAtTask,
  ADD COLUMN completionTask TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER updatedAtTask,
  ADD COLUMN isArchived TINYINT(1) NOT NULL DEFAULT 0 AFTER completionTask;

-- Внешние ключи (целостность данных)
ALTER TABLE task
  ADD CONSTRAINT fk_task_priority FOREIGN KEY (idPriority) REFERENCES priority(idPriority),
  ADD CONSTRAINT fk_task_category FOREIGN KEY (idCategory) REFERENCES category(idCategory),
  ADD CONSTRAINT fk_task_status   FOREIGN KEY (idStatus)   REFERENCES status(idStatus);

-- Связь many-to-many: первичный ключ + внешние ключи + каскадное удаление
ALTER TABLE task_tag
  DROP INDEX idTask,
  DROP INDEX idTag,
  ADD PRIMARY KEY (idTask, idTag),
  ADD CONSTRAINT fk_tt_task FOREIGN KEY (idTask) REFERENCES task(idTask) ON DELETE CASCADE,
  ADD CONSTRAINT fk_tt_tag  FOREIGN KEY (idTag)  REFERENCES tag(idTag)  ON DELETE CASCADE;

-- Название статуса как в задании
UPDATE status SET labelStatus = 'Pending' WHERE idStatus = 1;

-- Актуальные даты и прогресс для демо
UPDATE task SET createdAtTask = NOW() - INTERVAL 10 DAY, updatedAtTask = NOW() - INTERVAL 2 DAY,
  dueDateTask = CURDATE() + INTERVAL 5 DAY,  completionTask = 50  WHERE idTask = 1;
UPDATE task SET createdAtTask = NOW() - INTERVAL 8 DAY,  updatedAtTask = NOW() - INTERVAL 1 DAY,
  dueDateTask = CURDATE() + INTERVAL 10 DAY, completionTask = 30  WHERE idTask = 2;
UPDATE task SET createdAtTask = NOW() - INTERVAL 7 DAY,  updatedAtTask = NOW() - INTERVAL 7 DAY,
  dueDateTask = CURDATE() - INTERVAL 2 DAY,  completionTask = 0   WHERE idTask = 3;
UPDATE task SET createdAtTask = NOW() - INTERVAL 15 DAY, updatedAtTask = NOW() - INTERVAL 3 DAY,
  dueDateTask = CURDATE() - INTERVAL 5 DAY,  completionTask = 100 WHERE idTask = 4;
UPDATE task SET createdAtTask = NOW() - INTERVAL 3 DAY,  updatedAtTask = NOW() - INTERVAL 3 DAY,
  dueDateTask = CURDATE() + INTERVAL 2 DAY,  completionTask = 0   WHERE idTask = 5;
INSERT INTO task (titleTask, descriptionTask, dueDateTask, createdAtTask, updatedAtTask, completionTask, isArchived, idPriority, idCategory, idStatus) VALUES
('Buy groceries',        'Milk, eggs, bread',        CURDATE() + INTERVAL 1 DAY,  NOW() - INTERVAL 3 DAY,  NOW() - INTERVAL 3 DAY,  0,   0, 3, 5, 1),
('Gym workout',          'Leg day',                  CURDATE() + INTERVAL 2 DAY,  NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 1 DAY,  60,  0, 2, 3, 2),
('Pay electricity bill', 'Online payment',           CURDATE() - INTERVAL 1 DAY,  NOW() - INTERVAL 9 DAY,  NOW() - INTERVAL 9 DAY,  0,   0, 1, 6, 1),
('Plan weekend trip',    'Choose hotel and tickets', CURDATE() + INTERVAL 14 DAY, NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 5 DAY,  10,  0, 3, 2, 4),
('Client presentation',  'Prepare slides',           CURDATE() + INTERVAL 4 DAY,  NOW() - INTERVAL 25 DAY, NOW() - INTERVAL 2 DAY,  70,  0, 1, 1, 2),
('Read chapter 3',       'Networks course',          CURDATE() - INTERVAL 30 DAY, NOW() - INTERVAL 45 DAY, NOW() - INTERVAL 33 DAY, 100, 0, 2, 4, 3),
('Update CV',            'Add latest project',       CURDATE() - INTERVAL 50 DAY, NOW() - INTERVAL 60 DAY, NOW() - INTERVAL 52 DAY, 100, 0, 2, 1, 3),
('Dentist appointment',  'Check-up',                 CURDATE() - INTERVAL 18 DAY, NOW() - INTERVAL 28 DAY, NOW() - INTERVAL 20 DAY, 100, 0, 1, 3, 3),
('Clean the apartment',  'Weekend cleaning',         CURDATE() + INTERVAL 6 DAY,  NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY,  0,   0, 3, 2, 1);

INSERT IGNORE INTO task_tag (idTask, idTag)
SELECT t.idTask, g.idTag FROM (
    SELECT 'Pay electricity bill' AS ti, 'urgent'   AS tg UNION ALL
    SELECT 'Pay electricity bill',       'deadline'         UNION ALL
    SELECT 'Client presentation',        'project'          UNION ALL
    SELECT 'Client presentation',        'deadline'         UNION ALL
    SELECT 'Read chapter 3',             'study'            UNION ALL
    SELECT 'Update CV',                  'project'          UNION ALL
    SELECT 'Dentist appointment',        'urgent'           UNION ALL
    SELECT 'Gym workout',                'study'
) p
JOIN task t ON t.titleTask = p.ti
JOIN tag  g ON g.labelTag  = p.tg;

-- Completion date and time for statistics
ALTER TABLE task ADD COLUMN completedAtTask DATETIME NULL AFTER updatedAtTask;

UPDATE task SET completedAtTask = COALESCE(updatedAtTask, createdAtTask)
WHERE idStatus = 3 AND completedAtTask IS NULL;