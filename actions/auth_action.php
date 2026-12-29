<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    
    // Validar CSRF
    verify_csrf_token($_POST['csrf_token'] ?? '');

    if ($action === 'register') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $name = trim($_POST['name'] ?? '');

        if (empty($username) || empty($email) || empty($password) || empty($name)) {
            header('Location: ../public/register.php?error=missing_fields');
            exit();
        }

        if ($password !== $confirm_password) {
            header('Location: ../public/register.php?error=passwords_dont_match');
            exit();
        }

        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, name) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hashed_password, $name]);
            
            header('Location: ../public/login.php?registered=1');
            exit();
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                header('Location: ../public/register.php?error=user_exists');
                exit();
            }
            die('Error al registrar el usuario: ' . $e->getMessage());
        }
    } 
    
    elseif ($action === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Inicializar sesión con los datos requeridos
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['family_id'] = $user['family_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['membership_status'] = $user['membership_status'];
            $_SESSION['vote_weight'] = $user['vote_weight'];
            $_SESSION['avatar_icon'] = $user['avatar_icon'];
            
            header('Location: ../public/dashboard.php');
            exit();
        } else {
            header('Location: ../public/login.php?error=1');
            exit();
        }
    }
}
