<?php
require_once 'includes/db.php';
require_once 'includes/session.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("
        SELECT id, password 
        FROM users 
        WHERE email = ? AND is_active = 1 AND is_admin = 0
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        header('Location: pages/profile.php');
        exit;
    } else {
        $error = 'Invalid login credentials';
    }
}
?>

<h2>User Login</h2>

<?php if ($error): ?>
<p><?= $error ?></p>
<?php endif; ?>

<form method="post">
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Login</button>
</form>
