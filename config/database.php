<?php
/**
 * Harmoniq - Database Configuration (MySQLi)
 * 
 * Establishes connection to MySQL database.
 * This file is included by all pages that need database access.
 */

// Database credentials
$host = 'localhost';
$dbname = 'harmoniq';
$username = 'root';
$password = '';

// Create MySQLi connection
$conn = mysqli_connect($host, $username, $password, $dbname);

// Check if connection failed
if (!$conn) {
    die("Database connection failed. Please try again later.");
}

// Set UTF-8 character encoding (supports special characters)
mysqli_set_charset($conn, "utf8mb4");
?>