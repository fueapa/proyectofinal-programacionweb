<?php
// Habilitar depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ob_start();
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        if (empty($email) || empty($password)) {
            throw new Exception('Correo y contraseña son obligatorios.');
        }

        $stmt = $pdo->prepare("SELECT id, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            ob_clean();
            header('Location: ' . ($user['role'] === 'validator' ? 'super.php' : 'register_incident.php'));
            exit;
        } else {
            throw new Exception('Correo o contraseña incorrectos.');
        }
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Incidencias RD</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .login-container { max-width: 400px; margin: 100px auto; }
        .btn-login { background-color: #3498db; color: white; }
    </style>
</head>
<body>
    <div class="container login-container">
        <h1 class="text-center mb-4"><i class="fas fa-sign-in-alt"></i> Iniciar Sesión</h1>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-envelope"></i> Correo Electrónico</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-lock"></i> Contraseña</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-login"><i class="fas fa-sign-in-alt"></i> Iniciar Sesión</button>
            <a href="register.php" class="btn btn-secondary"><i class="fas fa-user-plus"></i> Registrarse</a>
        </form>
    </div>
</body>
</html>