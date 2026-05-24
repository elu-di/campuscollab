CREATE DATABASE IF NOT EXISTS campus_collab;
USE campus_collab;

-- ========================================================
-- STEP 1: CORE USER & SKILLS SCHEMAS
-- ========================================================

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    university VARCHAR(100),
    bio TEXT,
    avatar VARCHAR(255) DEFAULT 'default_avatar.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Skills Table (Master list of skills)
CREATE TABLE IF NOT EXISTS skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL
);

-- User Skills (Mapping users to their skills)
CREATE TABLE IF NOT EXISTS user_skills (
    user_id INT,
    skill_id INT,
    level ENUM('Beginner', 'Intermediate', 'Expert') DEFAULT 'Intermediate',
    PRIMARY KEY (user_id, skill_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
);

-- ========================================================
-- STEP 2: PROJECTS & MATCHING DATA LAYOUTS
-- ========================================================

-- Projects Table (Now explicitly includes the presentation embed link asset)
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    status ENUM('Open', 'Closed', 'Completed') DEFAULT 'Open',
    embed_link VARCHAR(512) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Project Required Skills (Mapping projects to skills they need)
CREATE TABLE IF NOT EXISTS project_skills (
    project_id INT,
    skill_id INT,
    PRIMARY KEY (project_id, skill_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
);

-- Applications Table
CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT,
    applicant_id INT,
    message TEXT,
    status ENUM('Pending', 'Accepted', 'Rejected') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (applicant_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ========================================================
-- STEP 3: ADVISORY WATCHING & MILESTONE TIMELINE EXTENSIONS
-- ========================================================

-- Faculty Milestone Endorsement Timeline Table
CREATE TABLE IF NOT EXISTS project_milestones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    target_date DATE DEFAULT NULL,
    is_verified TINYINT(1) DEFAULT 0,
    verified_by INT DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

-- Advisor Watching Feedback Log Table
CREATE TABLE IF NOT EXISTS project_advisor_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    advisor_id INT NOT NULL,
    feedback_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (advisor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ========================================================
-- STEP 4: DATA SEEDING STRATEGY
-- ========================================================
INSERT IGNORE INTO skills (name) VALUES 
('Python'), ('Javascript'), ('React'), ('PHP'), ('MySQL'), 
('UI Design'), ('Graphic Design'), ('Copywriting'), ('Mobile Dev'), 
('AI/ML'), ('Data Science'), ('Project Management'), ('Unity'), ('3D Modeling');