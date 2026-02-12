<?php
require_once 'includes/session.php';
?>

<h2>Register</h2>

<?php if (isset($_SESSION['error'])): ?>
<p><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
<?php endif; ?>

<form method="post" action="handlers/registration-handler.php">
    <input type="text" name="full_name" placeholder="Full Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Register</button>
</form>
