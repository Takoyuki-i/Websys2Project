<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';
start_admin_session();

if (isset($_SESSION['admin_id'])) {
    header('Location: adminDashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf()) {
        $error = 'Please refresh and try again.';
    } else {
        $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $stmt = $conn->prepare('SELECT id, username, passwordHash FROM usertable WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->bind_result($id, $storedUsername, $passwordHash);

        $accountFound = $stmt->fetch();
        $hashInfo = $accountFound && is_string($passwordHash) ? password_get_info($passwordHash) : [];
        $passwordMatchesHash = $accountFound && is_string($passwordHash) && password_verify($password, $passwordHash);
        $passwordMatchesPlainText = $accountFound
            && $password !== ''
            && is_string($passwordHash)
            && empty($hashInfo['algo'])
            && hash_equals($passwordHash, $password);
        $stmt->close();

        if ($passwordMatchesHash || $passwordMatchesPlainText) {
            if ($passwordMatchesPlainText) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $update = $conn->prepare('UPDATE usertable SET passwordHash = ? WHERE id = ?');
                $update->bind_param('si', $newHash, $id);
                $update->execute();
                $update->close();
            }

            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $id;
            $_SESSION['admin_username'] = $storedUsername;
            unset($_SESSION['csrf_token']);
            header('Location: adminDashboard.php');
            exit;
        }

        $error = 'Incorrect username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
<main class="login-box">
    <a href="../index.php">← Back to portfolio</a>
    <h1>Admin Login</h1>
    <p>Sign in to manage your portfolio.</p>
    <?php if ($error !== ''): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" autocomplete="username" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Login</button>
    </form>
</main>
</body>
</html>
