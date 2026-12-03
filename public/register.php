<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/twig.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $captchaAnswer = filter_input(INPUT_POST, 'captcha', FILTER_VALIDATE_INT);

    if ($captchaAnswer === false || $captchaAnswer === null || $captchaAnswer !== ($_SESSION['captcha_answer'] ?? null)) {
        $errors[] = 'Incorrect CAPTCHA answer. Please try again.';
    }
    if (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    }
    if (!$email) {
        $errors[] = 'Please enter a valid email.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {
            $errors[] = 'Username or email is already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$username, $email, $hash]);

            unset($_SESSION['captcha_answer']);
            header('Location: login.php');
            exit;
        }
    }
}

// Generate a fresh math CAPTCHA question
$num1 = random_int(1, 9);
$num2 = random_int(1, 9);
$_SESSION['captcha_answer'] = $num1 + $num2;

echo $twig->render('register.html.twig', [
    'errors' => $errors,
    'captcha_question' => "What is {$num1} + {$num2}?",
]);
