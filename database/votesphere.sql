CREATE DATABASE IF NOT EXISTS votesphere CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE votesphere;

CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','candidate','voter') NOT NULL DEFAULT 'voter',
 bio TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS elections (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 description TEXT NULL,
 starts_at DATETIME NOT NULL,
 ends_at DATETIME NOT NULL,
 status ENUM('draft','open','closed') NOT NULL DEFAULT 'draft',
 results_published TINYINT(1) NOT NULL DEFAULT 0,
 created_by INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_election_creator FOREIGN KEY (created_by) REFERENCES users(id),
 INDEX idx_election_status (status, starts_at, ends_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS candidates (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 election_id INT UNSIGNED NOT NULL,
 user_id INT UNSIGNED NOT NULL,
 manifesto TEXT NULL,
 approved TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_candidate_election FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE,
 CONSTRAINT fk_candidate_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 UNIQUE KEY unique_candidate_election (election_id,user_id),
 INDEX idx_candidate_approval (election_id,approved)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS votes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 election_id INT UNSIGNED NOT NULL,
 candidate_id INT UNSIGNED NOT NULL,
 voter_id INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_vote_election FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE,
 CONSTRAINT fk_vote_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
 CONSTRAINT fk_vote_voter FOREIGN KEY (voter_id) REFERENCES users(id) ON DELETE CASCADE,
 UNIQUE KEY one_vote_per_election (election_id,voter_id),
 INDEX idx_vote_candidate (candidate_id)
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS election_events (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 candidate_id INT UNSIGNED NULL,
 candidate_name VARCHAR(120) NOT NULL,
 title VARCHAR(180) NOT NULL,
 start_time VARCHAR(20) NOT NULL,
 end_time VARCHAR(20) NOT NULL,
 start_val FLOAT NOT NULL,
 finish_val FLOAT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
