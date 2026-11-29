<?php
require_once __DIR__ . '/connection/session.php';
require_once __DIR__ . '/connection/connect.php';
require_once __DIR__ . '/connection/rate_limit.php';
$registrationMessage = '';
$registrationCsrfToken = app_csrf_token();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    app_require_csrf_post();
    $usernameInput = $_POST['username'] ?? '';
    $firstNameInput = $_POST['firstname'] ?? '';
    $lastNameInput = $_POST['lastname'] ?? '';
    $emailInput = $_POST['email'] ?? '';
    $phoneInput = $_POST['phone'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $confirmPasswordInput = $_POST['cpassword'] ?? '';
    $addressInput = $_POST['address'] ?? '';

    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $firstName = is_string($firstNameInput) ? trim($firstNameInput) : '';
    $lastName = is_string($lastNameInput) ? trim($lastNameInput) : '';
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
    $phone = is_string($phoneInput) ? trim($phoneInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';
    $confirmPassword = is_string($confirmPasswordInput) ? $confirmPasswordInput : '';
    $address = is_string($addressInput) ? trim($addressInput) : '';

    if ($username === '' || $firstName === '' || $lastName === '' || $email === '' || $phone === '' || $password === '' || $confirmPassword === '') {
        $registrationMessage = 'All required fields must be completed.';
    } elseif (strlen($username) > 100 || strlen($firstName) > 100 || strlen($lastName) > 100 || strlen($email) > 190 || strlen($phone) > 20 || strlen($address) > 2000) {
        $registrationMessage = 'One or more fields exceed the allowed length.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $username)) {
        $registrationMessage = 'Username must be 3-100 characters and use letters, numbers, dots, underscores or hyphens.';
    } elseif ($password !== $confirmPassword) {
        $registrationMessage = 'Passwords do not match.';
    } elseif (strlen($password) < 12 || strlen($password) > 4096) {
        $registrationMessage = 'Password must contain at least 12 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $registrationMessage = 'Please enter a valid email address.';
    } elseif (!preg_match('/^[0-9+() .-]{7,20}$/', $phone)) {
        $registrationMessage = 'Please enter a valid phone number.';
    } else {
        app_require_auth_rate_limit($db, 'customer-registration', $username . "\0" . $email, 5, 900);
        $check = mysqli_prepare($db, 'SELECT username, email FROM users WHERE username = ? OR email = ? LIMIT 1');
        if ($check) {
            mysqli_stmt_bind_param($check, 'ss', $username, $email);
            if (!mysqli_stmt_execute($check)) {
                error_log('Customer registration lookup failed: ' . mysqli_stmt_error($check));
                mysqli_stmt_close($check);
                $registrationMessage = 'Registration could not be completed. Please try again.';
            } else {
                $result = mysqli_stmt_get_result($check);
                $existing = $result ? mysqli_fetch_assoc($result) : null;
                mysqli_stmt_close($check);
            }
            if ($registrationMessage !== '') {
                // Fail closed when the duplicate-account lookup cannot be completed.
            } elseif ($existing && strcasecmp((string) $existing['username'], $username) === 0) {
                $registrationMessage = 'That username is already in use.';
            } elseif ($existing && strcasecmp((string) $existing['email'], $email) === 0) {
                $registrationMessage = 'That email address is already in use.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $insert = mysqli_prepare($db, 'INSERT INTO users (username, f_name, l_name, email, phone, password, address) VALUES (?, ?, ?, ?, ?, ?, ?)');
                if ($insert) {
                    mysqli_stmt_bind_param($insert, 'sssssss', $username, $firstName, $lastName, $email, $phone, $passwordHash, $address);
                    if (mysqli_stmt_execute($insert)) {
                        mysqli_stmt_close($insert);
                        header('Location: login.php?registered=1');
                        exit;
                    }
                    $dbError = mysqli_stmt_errno($insert);
                    mysqli_stmt_close($insert);
                    if ($dbError === 1062) {
                        $registrationMessage = 'That username or email address is already in use.';
                    } else {
                        error_log('Customer registration insert failed with database error ' . $dbError);
                        $registrationMessage = 'Registration could not be completed. Please try again.';
                    }
                } else {
                    error_log('Customer registration insert preparation failed: ' . mysqli_error($db));
                    $registrationMessage = 'Registration could not be completed. Please try again.';
                }
            }
        } else {
            error_log('Customer registration lookup preparation failed: ' . mysqli_error($db));
            $registrationMessage = 'Registration could not be completed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<html lang="en">

<!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="icon" href="#">
    <title>Registration</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/font-awesome.min.css" rel="stylesheet">
    <link href="css/animsition.min.css" rel="stylesheet">
    <link href="css/animate.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<body>
    <!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<div style=" background-image: url('images/img/pimg.jpg');">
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
									echo  '<li class="nav-item"><a href="logout.php" class="nav-link active">Logout</a> </li>';
							}

						?>

                        </ul>
                    </div>
                </div>
            </nav>
        </header>
        <div class="page-wrapper">

            <div class="container">
                <ul>


                </ul>
            </div>
            <!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<section class="contact-page inner-page">
                <div class="container ">
                    <div class="row ">
                        <div class="col-md-12">
                            <div class="widget">
                                <div class="widget-body">
                                    <?php if ($registrationMessage !== ""): ?><div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($registrationMessage, ENT_QUOTES, "UTF-8"); ?></div><?php endif; ?>
                                    <!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<form action="" method="post">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($registrationCsrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                        <div class="row">
                                            <div class="form-group col-sm-12">
                                                <label for="exampleInputEmail1">User-Name</label>
                                                <input class="form-control" type="text" name="username" id="example-text-input">
                                            </div>
                                            <div class="form-group col-sm-6">
                                                <label for="exampleInputEmail1">First Name</label>
                                                <input class="form-control" type="text" name="firstname" id="example-text-input">
                                            </div>
                                            <div class="form-group col-sm-6">
                                                <label for="exampleInputEmail1">Last Name</label>
                                                <input class="form-control" type="text" name="lastname" id="example-text-input-2">
                                            </div>
                                            <div class="form-group col-sm-6">
                                                <label for="exampleInputEmail1">Email Address</label>
                                                <input type="text" class="form-control" name="email" id="exampleInputEmail1" aria-describedby="emailHelp">
                                            </div>
                                            <div class="form-group col-sm-6">
                                                <label for="exampleInputEmail1">Phone number</label>
                                                <input class="form-control" type="text" name="phone" id="example-tel-input-3">
                                            </div>
                                            <div class="form-group col-sm-6">
                                                <label for="exampleInputPassword1">Password</label>
                                                <input type="password" class="form-control" name="password" id="exampleInputPassword1">
                                            </div>
                                            <div class="form-group col-sm-6">
                                                <label for="exampleInputPassword1">Confirm password</label>
                                                <input type="password" class="form-control" name="cpassword" id="exampleInputPassword2">
                                            </div>
                                            <div class="form-group col-sm-12">
                                                <label for="exampleTextarea">Delivery Address</label>
                                                <textarea class="form-control" id="exampleTextarea" name="address" rows="3"></textarea>
                                            </div>

                                        </div>

                                        <div class="row">
                                            <div class="col-sm-4">
                                                <p> <input type="submit" value="Register" name="submit" class="btn theme-btn"> </p>
                                            </div>
                                        </div>
                                    </form>

                                </div>

                            </div>

                        </div>

                    </div>
                </div>
            </section>
            <!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
<?php include "include/footer.php" ?>

        </div>

        <script src="js/jquery.min.js"></script>
        <script src="js/tether.min.js"></script>
        <script src="js/bootstrap.min.js"></script>
        <script src="js/animsition.min.js"></script>
        <script src="js/bootstrap-slider.min.js"></script>
        <script src="js/jquery.isotope.min.js"></script>
        <script src="js/headroom.js"></script>
        <script src="js/foodpicky.min.js"></script>
</body>
<!-- Author: Matiur Rahaman | GitHub: https://github.com/matiur25580 -->
</html>