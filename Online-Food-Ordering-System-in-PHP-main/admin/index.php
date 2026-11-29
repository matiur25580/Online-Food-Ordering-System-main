<?php
require_once __DIR__ . '/../connection/session.php';
require_once __DIR__ . '/../connection/connect.php';
require_once __DIR__ . '/../connection/rate_limit.php';

$existingAdminId = $_SESSION['adm_id'] ?? null;
if ((is_int($existingAdminId) || (is_string($existingAdminId) && ctype_digit($existingAdminId))) && (int) $existingAdminId > 0) {
    header('Location: dashboard.php');
    exit;
}
if (isset($_SESSION['adm_id'])) {
    unset($_SESSION['adm_id'], $_SESSION['admin_csrf_token']);
    session_regenerate_id(true);
}

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($requestMethod, ['GET', 'HEAD', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    exit('Method not allowed.');
}

$loginMessage = '';
$csrfToken = app_csrf_token();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    app_require_csrf_post();
    $usernameInput = $_POST['username'] ?? null;
    $passwordInput = $_POST['password'] ?? null;
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if (!is_string($usernameInput) || !is_string($passwordInput) ||
        $username === '' || strlen($username) > 100 || $password === '' || strlen($password) > 4096) {
        $loginMessage = 'Invalid username or password.';
    } else {
        app_require_auth_rate_limit($db, 'admin-login', $username, 10, 900);
        $stmt = mysqli_prepare($db, 'SELECT adm_id, password FROM admin WHERE username = ? LIMIT 1');
        $row = null;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $username);
            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                $row = $result ? mysqli_fetch_assoc($result) : null;
            } else {
                error_log('Admin login query failed: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        } else {
            error_log('Admin login query preparation failed: ' . mysqli_error($db));
        }

        $valid = false;
        if ($row) {
            $stored = (string) $row['password'];
            $valid = password_verify($password, $stored);
            if (!$valid && preg_match('/^[a-f0-9]{32}$/i', $stored) && hash_equals(strtolower($stored), md5($password))) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                if ($newHash === false) {
                    error_log('Legacy admin password hashing failed.');
                } else {
                    $upgrade = mysqli_prepare($db, 'UPDATE admin SET password = ? WHERE adm_id = ? AND password = ?');
                    if ($upgrade) {
                        mysqli_stmt_bind_param($upgrade, 'sis', $newHash, $row['adm_id'], $stored);
                        $upgradeSucceeded = mysqli_stmt_execute($upgrade) && mysqli_stmt_affected_rows($upgrade) === 1;
                        mysqli_stmt_close($upgrade);
                        $valid = $upgradeSucceeded;
                        if ($upgradeSucceeded) {
                            $row['password'] = $newHash;
                        }
                        if (!$upgradeSucceeded) {
                            error_log('Legacy admin password upgrade failed or account password changed concurrently.');
                        }
                    } else {
                        error_log('Legacy admin password upgrade preparation failed: ' . mysqli_error($db));
                    }
                }
            }
        }

        if ($valid) {
            if (!session_regenerate_id(true)) {
                error_log('Admin session ID regeneration failed.');
                http_response_code(500);
                exit('Unable to establish a secure admin session. Please try again.');
            }
            unset($_SESSION['csrf_token'], $_SESSION['admin_csrf_token']);
            app_csrf_token();
            $_SESSION['adm_id'] = (int) $row['adm_id'];
            $_SESSION['admin_password_fingerprint'] = hash('sha256', (string) $row['password']);
            $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
            header('Location: dashboard.php');
            exit;
        }
        $loginMessage = 'Invalid username or password.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/meyer-reset/2.0/reset.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:400,500,700">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.3.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <main class="container">
        <div class="info"><h1>Admin Panel</h1></div>
    </main>
    <main class="form">
        <div class="thumbnail"><img src="images/manager.png" alt="Admin panel"></div>
        <?php if ($loginMessage !== ''): ?>
            <p role="alert" style="color:red;"><?php echo htmlspecialchars($loginMessage, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form class="login-form" action="index.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="text" name="username" placeholder="Username" maxlength="100" autocomplete="username" required>
            <input type="password" name="password" placeholder="Password" maxlength="4096" autocomplete="current-password" required>
            <button type="submit">Login</button>
        </form>
    </main>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js"></script>
    <script src="js/index.js"></script>
</body>
</html>
