<?php
require_once __DIR__ . '/connection/session.php';
require_once __DIR__ . '/connection/connect.php';
require_once __DIR__ . '/connection/rate_limit.php';
$loginMessage = '';
$success = (($_GET['registered'] ?? '') === '1')
    ? 'Your account was created successfully. Please log in.'
    : ((($_GET['account'] ?? '') === 'unavailable') ? 'Your account is unavailable. Please contact support.' : '');
$loginCsrfToken = app_csrf_token();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    app_require_csrf_post();
    $usernameInput = $_POST['username'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';
    if ($username === '' || $password === '' || strlen($username) > 100 || strlen($password) > 4096) {
        if ($loginMessage === '') {
            $loginMessage = 'Invalid username or password.';
        }
    } else {
        app_require_auth_rate_limit($db, 'customer-login', $username, 10, 900);
        $stmt = mysqli_prepare($db, 'SELECT u_id, password, status FROM users WHERE username = ? LIMIT 1');
        $row = null;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $username);
            if (!mysqli_stmt_execute($stmt)) {
                error_log('Customer login query execution failed: ' . mysqli_stmt_error($stmt));
                mysqli_stmt_close($stmt);
                http_response_code(500);
                $loginMessage = 'Login is temporarily unavailable. Please try again.';
            } else {
                $result = mysqli_stmt_get_result($stmt);
                if ($result === false) {
                    error_log('Customer login result retrieval failed: ' . mysqli_stmt_error($stmt));
                    mysqli_stmt_close($stmt);
                    http_response_code(500);
                    $loginMessage = 'Login is temporarily unavailable. Please try again.';
                } else {
                    $row = mysqli_fetch_assoc($result);
                    mysqli_stmt_close($stmt);
                }
            }
        } else {
            error_log('Customer login query preparation failed: ' . mysqli_error($db));
            http_response_code(500);
            $loginMessage = 'Login is temporarily unavailable. Please try again.';
        }
        $valid = false;
        if ($loginMessage === '' && $row && (int) ($row['status'] ?? 0) === 1) {
            $stored = (string) $row['password'];
            $valid = password_verify($password, $stored);
            // Temporary compatibility path: upgrade legacy MD5 hashes after a successful login.
            if (!$valid && preg_match('/^[a-f0-9]{32}$/i', $stored) && hash_equals(strtolower($stored), md5($password))) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                if (!is_string($newHash) || $newHash === '') {
                    error_log('Legacy customer password hashing failed.');
                    $valid = false;
                } else {
                    // Compare the old hash as well, so a concurrent password change cannot be overwritten.
                    $upgrade = mysqli_prepare($db, 'UPDATE users SET password = ? WHERE u_id = ? AND password = ?');
                    if ($upgrade) {
                        mysqli_stmt_bind_param($upgrade, 'sis', $newHash, $row['u_id'], $stored);
                        $upgradeSucceeded = mysqli_stmt_execute($upgrade) && mysqli_stmt_affected_rows($upgrade) === 1;
                        mysqli_stmt_close($upgrade);
                        $valid = $upgradeSucceeded;
                        if (!$upgradeSucceeded) {
                            error_log('Legacy customer password upgrade failed or account password changed concurrently.');
                        }
                    } else {
                        error_log('Legacy customer password upgrade preparation failed: ' . mysqli_error($db));
                        $valid = false;
                    }
                }
            }
        }
        if ($valid) {
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            app_csrf_token();
            $_SESSION['user_id'] = (int) $row['u_id'];
            header('Location: index.php');
            exit;
        }
        if ($loginMessage === '') {
            $loginMessage = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Login || Code Camp BD</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/meyer-reset/2.0/reset.min.css">

    <link rel='stylesheet prefetch' href='https://fonts.googleapis.com/css?family=Roboto:400,100,300,500,700,900|RobotoDraft:400,100,300,500,700,900'>
    <link rel='stylesheet prefetch' href='https://maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css'>

    <link rel="stylesheet" href="css/login.css">

    <style type="text/css">
    #buttn {
        color: #fff;
        background-color: #5c4ac7;
    }
    </style>

    <!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/font-awesome.min.css" rel="stylesheet">
    <link href="css/animsition.min.css" rel="stylesheet">
    <link href="css/animate.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">

</head>
<!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<body>
    <header id="header" class="header-scroll top-header headrom">
        <nav class="navbar navbar-dark">
            <div class="container">
                <button class="navbar-toggler hidden-lg-up" type="button" data-toggle="collapse" data-target="#mainNavbarCollapse">&#9776;</button>
                <a class="navbar-brand" href="index.php"> <img class="img-rounded" src="images/logo.png" alt="" width="18%"> </a>
                <div class="collapse navbar-toggleable-md  float-lg-right" id="mainNavbarCollapse">
                    <ul class="nav navbar-nav">
                        <li class="nav-item"> <a class="nav-link active" href="index.php">Home <span class="sr-only">(current)</span></a> </li>
                        <li class="nav-item"> <a class="nav-link active" href="restaurants.php">Restaurants <span class="sr-only"></span></a> </li>

                        <?php
						if(empty($_SESSION["user_id"]))
							{
								echo '<li class="nav-item"><a href="login.php" class="nav-link active">Login</a> </li>
							  <li class="nav-item"><a href="registration.php" class="nav-link active">Register</a> </li>';
							}
						else
							{
									
									
										echo  '<li class="nav-item"><a href="your_orders.php" class="nav-link active">My Orders</a> </li>';
                                                echo  '<li class="nav-item"><a href="profile.php" class="nav-link active">My Profile</a> </li>';
									echo  '<li class="nav-item"><a href="logout.php" class="nav-link active">Logout</a> </li>';
							}

						?>
                        <!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
</ul>
                </div>
            </div>
        </nav>
    </header>
    <div style=" background-image: url('images/img/pimg.jpg');">

        

        <!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<div class="pen-title"></div>

                <div class="module form-module">
                    <div class="toggle">

                    </div>
                    <div class="form">
                        <h2>Login to your account</h2>
                        <span style="color:red;"><?php echo htmlspecialchars($loginMessage, ENT_QUOTES, "UTF-8"); ?></span>
                        <span style="color:green;"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span>
                        <form action="" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($loginCsrfToken, ENT_QUOTES, "UTF-8"); ?>">
                            <input type="text" placeholder="Username" name="username" />
                            <input type="password" placeholder="Password" name="password" />
                            <input type="submit" id="buttn" name="submit" value="Login" />
                        </form>
                    </div>

                    <div class="cta">Not registered?<a href="registration.php" style="color:#5c4ac7;"> Create an account</a></div>
                </div>
                <script src='https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js'></script>


                <!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<div class="container-fluid pt-3">
                    <p></p>
                </div>



                <?php include "include/footer.php" ?>

                <!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
</body>

</html>