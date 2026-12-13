<?php
$dbname = 'portfolio_db';

if (PHP_OS_FAMILY === 'Darwin') {
    $servername = '127.0.0.1';
    $username = 'root';
    $password = 'root';
    $port = 8889;
} else {
    $servername = 'localhost';
    $username = 'root';
    $password = '';
    $port = 3306;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($servername, $username, $password, $dbname, $port);
$conn->set_charset('utf8mb4');

$conn->query("CREATE TABLE IF NOT EXISTS portfolio_profile (
    id INT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    title VARCHAR(180) NOT NULL,
    about TEXT NOT NULL,
    location VARCHAR(120) NOT NULL DEFAULT '',
    email VARCHAR(190) NOT NULL DEFAULT '',
    github_url VARCHAR(500) NOT NULL DEFAULT ''
)");
$conn->query("CREATE TABLE IF NOT EXISTS portfolio_works (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    image_url VARCHAR(500) NOT NULL DEFAULT '',
    project_url VARCHAR(500) NOT NULL DEFAULT ''
)");
$conn->query("CREATE TABLE IF NOT EXISTS portfolio_certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    issuer VARCHAR(160) NOT NULL DEFAULT '',
    year VARCHAR(20) NOT NULL DEFAULT '',
    image_url VARCHAR(500) NOT NULL DEFAULT '',
    certificate_url VARCHAR(500) NOT NULL DEFAULT ''
)");
$conn->query("CREATE TABLE IF NOT EXISTS portfolio_skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    category VARCHAR(120) NOT NULL DEFAULT ''
)");

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function portfolio_data(mysqli $conn): array
{
    $profile = [
        'name' => 'Your Name',
        'title' => 'Your title or introduction',
        'about' => 'Write a short introduction about yourself here.',
        'location' => '',
        'email' => '',
        'github_url' => '',
    ];

    $result = $conn->query('SELECT name, title, about, location, email, github_url FROM portfolio_profile WHERE id = 1');
    if ($row = $result->fetch_assoc()) {
        $profile = $row;
    }

    $works = $conn->query('SELECT id, title, description, image_url, project_url FROM portfolio_works ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
    $certificates = $conn->query('SELECT id, title, issuer, year, image_url, certificate_url FROM portfolio_certificates ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
    $skills = $conn->query('SELECT id, name, category FROM portfolio_skills ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);

    return compact('profile', 'works', 'certificates', 'skills');
}
