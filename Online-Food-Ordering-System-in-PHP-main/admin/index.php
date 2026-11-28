<?php
require_once __DIR__ . '/../connection/session.php';
require_once __DIR__ . '/../connection/connect.php';
$adminLoginMessage = '';
$success = '';
$adminLoginCsrfToken = app_csrf_token();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    app_require_csrf_post();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($username === '' || $password === '' || strlen($username) > 100 || strlen($password) > 4096) {
        $adminLoginMessage = 'Invalid username or password.';
    } else {
        $stmt = mysqli_prepare($db, 'SELECT adm_id, password FROM admin WHERE username = ? LIMIT 1');
        $row = null;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);
        } else {
            error_log('Admin login query preparation failed: ' . mysqli_error($db));
        }
        $valid = false;
        if ($row) {
            $stored = (string) $row['password'];
            $valid = password_verify($password, $stored);
            // Temporary compatibility path: upgrade legacy MD5 hashes after a successful login.
            if (!$valid && preg_match('/^[a-f0-9]{32}$/i', $stored) && hash_equals(strtolower($stored), md5($password))) {
                $valid = true;
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upgrade = mysqli_prepare($db, 'UPDATE admin SET password = ? WHERE adm_id = ?');
                if ($upgrade) {
                    mysqli_stmt_bind_param($upgrade, 'si', $newHash, $row['adm_id']);
                    mysqli_stmt_execute($upgrade);
                    mysqli_stmt_close($upgrade);
                } else {
                    error_log('Legacy admin password upgrade preparation failed: ' . mysqli_error($db));
                }
            }
        }
        if ($valid) {
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            app_csrf_token();
            $_SESSION['adm_id'] = (int) $row['adm_id'];
            header('Location: dashboard.php');
            exit;
        }
        $adminLoginMessage = 'Invalid username or password.';
    }
}
?>
                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->
                <!DOCTYPE html>
                <html lang="en">
                
                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                <head>
                    <meta charset="UTF-8">
                    <title>Admin Login</title>

                    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/meyer-reset/2.0/reset.min.css">

                    <link rel='stylesheet prefetch' href='https://fonts.googleapis.com/css?family=Roboto:400,100,300,500,700,900'>
                    <link rel='stylesheet prefetch' href='https://fonts.googleapis.com/css?family=Montserrat:400,700'>
                    <link rel='stylesheet prefetch' href='https://maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css'>

                    <link rel="stylesheet" href="css/login.css">


                </head>

                <body>

                    <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                    <div class="container">
                        <div class="info">
                            <h1>Admin Panel </h1>
                        </div>
                    </div>
                    <div class="form">
                        <div class="thumbnail"><img src="images/manager.png" /></div>
                        <span style="color:red;"><?php echo htmlspecialchars($adminLoginMessage, ENT_QUOTES, "UTF-8"); ?></span>
                        <span style="color:green;"><?php echo $success; ?></span>
                        <form class="login-form" action="index.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($adminLoginCsrfToken, ENT_QUOTES, "UTF-8"); ?>">
                            <input type="text" placeholder="Username" name="username" />
                            <input type="password" placeholder="Password" name="password" />
                            <input type="submit" name="submit" value="Login" />

                        </form>
                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                    </div>
                    <script src='http://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js'></script>
                    <script src='js/index.js'></script>
                </body>

                </html>
                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->