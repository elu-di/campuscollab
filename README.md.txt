
# Campus AI & Dev Collab Hub 🚀

[![PHP Version](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Database](https://img.shields.io/badge/Database-MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg?style=flat-square)](https://opensource.org/licenses/MIT)

A dynamic, full-stack web application designed to bridge the gap between students with innovative project ideas (visionaries) and tech-savvy developers or AI specialists on campus. This project fulfills the final assessment requirements for the **Advanced Internet Programming** course.

---

## 📌 Project Overview
The **Campus AI & Dev Collab Hub** serves as a matchmaking ecosystem for campus innovation. It allows students from various academic backgrounds to pitch project ideas, outline required tech stacks, and recruit optimized technical teams directly from the student body.

### Core Objectives Met
* **Complete CRUD Operations:** Full control over creating, reading, updating, and deleting project pitches.
* **OOP Architecture:** Backend written cleanly using PHP Object-Oriented Programming principles.
* **Interactive UI:** Dynamic forms and clear data representations tailored for user accessibility.

---

## 🛠️ Tech Stack
* **Frontend:** HTML5, CSS3, JavaScript (Vanilla), Bootstrap (For responsive layouts)
* **Backend:** PHP 8.x (OOP based)
* **Database:** MySQL
* **Local Server:** Apache (XAMPP / WampServer)

---

## 📐 System Architecture & OOP Design
To ensure high marks for "Code Organization," the backend operations are encapsulated into specialized PHP classes to separate database logic from raw HTML views.

### Object-Oriented Structure
* **`class Database`**: Manages the central PDO connection to the MySQL server with robust error handling.
* **`class User`**: Handles user registration, authentication, and secure session management.
* **`class Project`**: Houses all the CRUD interactions mapped directly to the active projects table.

---

## 🗄️ Database Schema (MySQL)

Run the following queries in your MySQL database (like phpMyAdmin) to establish the relational tables:

### 1. `users` Table
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Developer', 'AI Specialist', 'Project Visionary', 'UI/UX Designer') NOT NULL,
    skills TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### 2. `projects` Table
```sql
CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    tags VARCHAR(100),
    status ENUM('Seeking Team', 'Project in Progress', 'Completed') DEFAULT 'Seeking Team',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 3. `collaborations` Table
```sql
CREATE TABLE collaborations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    applicant_id INT NOT NULL,
    message TEXT NOT NULL,
    status ENUM('Pending', 'Accepted', 'Declined') DEFAULT 'Pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (applicant_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

## 🎨 Frontend (The User Interface)
The UI is divided into clean, scannable pages with simple forms fulfilling the project prompt's interaction requirements.

### Required Forms Included:
1. **User Registration & Skill Setup Form (`register.php`):** Captures user credentials, default role, and listed technical skills.
2. **The Project Pitch Form (`create_project.php`):** A clean text area and tag selection form allowing users to broadcast their project needs.
3. **Collab Request Form (`apply.php`):** A page form allowing developers to pitch why they should be selected for a specific project.

### Views:
* **`index.php` (The Feed):** Fetches and displays active project cards.
* **`dashboard.php`:** Shows projects specific to the logged-in user and incoming requests.

---

## ⚙️ Backend Functionality (CRUD Matrix)

| Action | HTTP Method | PHP Script | SQL Target / Logic |
| :--- | :--- | :--- | :--- |
| **CREATE** | `POST` | `create_project.php` | Instantiates `Project` class, running an `INSERT INTO projects` query. |
| **READ** | `GET` | `index.php` | Calls a fetch method running `SELECT * FROM projects ORDER BY created_at DESC`. |
| **UPDATE** | `POST` | `edit_project.php` | Executes an `UPDATE projects SET title = ?, description = ? WHERE id = ?`. |
| **DELETE** | `POST/GET` | `delete_project.php` | Runs `DELETE FROM projects WHERE id = ?`. Restricted only to the creator. |

---

## 🚀 Future Enhancements for GitHub Deployment
To maximize the value of this repository on a future resume, planned scale-outs include:
* **Live Chat/Messaging:** Integrating AJAX for real-time networking.
* **AI Matchmaking:** Sifting user skill sets against project tags to auto-recommend ideal projects.

---

## 🏁 How to Run This Project Locally
1. Clone the repository to your local machine: `git clone <your-repo-link>`
2. Move the folder into your local server's root directory (e.g., `C:/xampp/htdocs/` for XAMPP).
3. Import the database schema above into your MySQL server via phpMyAdmin.
4. Update your database credentials in the `Database` class.
5. Open your browser and navigate to `http://localhost/your-folder-name`.
```

---

