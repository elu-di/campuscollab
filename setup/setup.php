<?php
//Database server credentials 
$host = "localhost";
$username = "root";
$password = "";
$db_name = "campus_collab_db";

try {
    // 1. Connect to MySQL without specifying a database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to the database server successfully!<br>";

    // 2. Create the Database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    echo "Database '$db_name' created or already exists.<br>";

    // 3. Switch to the newly created database
    $pdo->exec("USE `$db_name`");

    // 4. Create users table
    $sql_users = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('Developer', 'AI Specialist', 'Project Visionary', 'UI/UX Designer') NOT NULL,
        skills TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_users);
    echo "Table 'users' created successfully.<br>";

    // 5. Create projects table
    $sql_projects = "CREATE TABLE IF NOT EXISTS projects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(100) NOT NULL,
        description TEXT NOT NULL,
        tags VARCHAR(100),
        status ENUM('Seeking Team', 'Project in Progress', 'Completed') DEFAULT 'Seeking Team',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql_projects);
    echo "Table 'projects' created successfully.<br>";

    // 6. Create collaborations table
    $sql_collaborations = "CREATE TABLE IF NOT EXISTS collaborations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        applicant_id INT NOT NULL,
        message TEXT NOT NULL,
        status ENUM('Pending', 'Accepted', 'Declined') DEFAULT 'Pending',
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
        FOREIGN KEY (applicant_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql_collaborations);
    echo "Table 'collaborations' created successfully.<br>";

    echo "<br> Setup complete! You can delete this file now for security.";

} catch (PDOException $e) {
    die("Error running setup: " . $e->getMessage());
}
?>