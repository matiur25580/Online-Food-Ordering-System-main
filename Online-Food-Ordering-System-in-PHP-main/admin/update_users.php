<?php require_once __DIR__ . '/auth_guard.php'; ?>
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
                <?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../connection/connect.php';
$userId = filter_input(INPUT_GET, 'user_upd', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$userId) { http_response_code(400); exit('Invalid user identifier.'); }
$error = '';
$success = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_require_csrf_post();
    $username = trim((string) ($_POST['uname'] ?? ''));
    $firstName = trim((string) ($_POST['fname'] ?? ''));
    $lastName = trim((string) ($_POST['lname'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $newPassword = (string) ($_POST['password'] ?? '');
    if ($username === '' || $firstName === '' || $lastName === '' || $email === '' || $phone === '') $error = 'All fields except password are required.';
    elseif (mb_strlen($username) > 100 || mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100) $error = 'Name fields must not exceed 100 characters.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $error = 'Please enter a valid email address.';
    elseif (!preg_match('/^[0-9+() .-]{7,20}$/', $phone)) $error = 'Please enter a valid phone number.';
    elseif ($newPassword !== '' && strlen($newPassword) < 12) $error = 'A new password must contain at least 12 characters. Leave it blank to keep the current password.';
    else {
        $update = false;
        if ($newPassword === '') {
            $update = mysqli_prepare($db, 'UPDATE users SET username = ?, f_name = ?, l_name = ?, email = ?, phone = ? WHERE u_id = ?');
            if ($update) mysqli_stmt_bind_param($update, 'sssssi', $username, $firstName, $lastName, $email, $phone, $userId);
        } else {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = mysqli_prepare($db, 'UPDATE users SET username = ?, f_name = ?, l_name = ?, email = ?, phone = ?, password = ? WHERE u_id = ?');
            if ($update) mysqli_stmt_bind_param($update, 'ssssssi', $username, $firstName, $lastName, $email, $phone, $passwordHash, $userId);
        }
        if ($update && mysqli_stmt_execute($update)) $success = 'User updated successfully.';
        else { error_log('Admin user update failed: ' . mysqli_error($db)); $error = 'Unable to update this user. Please try again.'; }
        if ($update) mysqli_stmt_close($update);
    }
}
$select = mysqli_prepare($db, 'SELECT username, f_name, l_name, email, phone FROM users WHERE u_id = ? LIMIT 1');
if (!$select) { error_log('Unable to prepare admin user lookup: ' . mysqli_error($db)); http_response_code(500); exit('Unable to load this user.'); }
mysqli_stmt_bind_param($select, 'i', $userId);
mysqli_stmt_execute($select);
$result = mysqli_stmt_get_result($select);
$newrow = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($select);
if (!$newrow) { http_response_code(404); exit('User not found.'); }
?>
                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                <head>
                    <meta charset="utf-8">
                    <meta http-equiv="X-UA-Compatible" content="IE=edge">
                    <meta name="viewport" content="width=device-width, initial-scale=1">
                    <meta name="description" content="">
                    <meta name="author" content="">
                    <link rel="icon" type="image/png" sizes="16x16" href="images/favicon.png">
                    <title>Update Users</title>
                    <link href="css/lib/bootstrap/bootstrap.min.css" rel="stylesheet">
                    <link href="css/helper.css" rel="stylesheet">
                    <link href="css/style.css" rel="stylesheet">
                </head>
                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                <body class="fix-header">
                    <div class="preloader">
                        <svg class="circular" viewBox="25 25 50 50">
                            <circle class="path" cx="50" cy="50" r="20" fill="none" stroke-width="2" stroke-miterlimit="10" />
                        </svg>
                    </div>
                    <div id="main-wrapper">

                        <div class="header">
                            <nav class="navbar top-navbar navbar-expand-md navbar-light">
                                <div class="navbar-header">
                                    <a class="navbar-brand" href="dashboard.php">

                                        <span><img src="images/icn.png" alt="homepage" class="dark-logo" /></span>
                                    </a>
                                </div>
                                <div class="navbar-collapse">

                                    <ul class="navbar-nav mr-auto mt-md-0">

                                    </ul>

                                    <ul class="navbar-nav my-lg-0">

                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->


                                        <li class="nav-item dropdown">

                                            <div class="dropdown-menu dropdown-menu-right mailbox animated zoomIn">
                                                <ul>
                                                    <li>
                                                        <div class="drop-title">Notifications</div>
                                                    </li>

                                                    <li>
                                                        <a class="nav-link text-center" href="javascript:void(0);"> <strong>Check all notifications</strong> <i class="fa fa-angle-right"></i> </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </li>

                                        <li class="nav-item dropdown">
                                            <a class="nav-link dropdown-toggle text-muted  " href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><img src="images/bookingSystem/user-icn.png" alt="user" class="profile-pic" /></a>
                                            <div class="dropdown-menu dropdown-menu-right animated zoomIn">
                                                <ul class="dropdown-user">
                                                    <li><a href="logout.php"><i class="fa fa-power-off"></i> Logout</a></li>
                                                </ul>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </nav>
                        </div>
                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                        <div class="left-sidebar">

                            <div class="scroll-sidebar">

                                <nav class="sidebar-nav">
                                    <ul id="sidebarnav">
                                        <li class="nav-devider"></li>
                                        <li class="nav-label">Home</li>
                                        <li> <a href="dashboard.php"><i class="fa fa-tachometer"></i><span>Dashboard</span></a></li>
                                        <li class="nav-label">Log</li>
                                        <li> <a href="all_users.php"> <span><i class="fa fa-user f-s-20 "></i></span><span>Users</span></a></li>
                                        <li> <a class="has-arrow  " href="#" aria-expanded="false"><i class="fa fa-archive f-s-20 color-warning"></i><span class="hide-menu">Restaurant</span></a>
                                            <ul aria-expanded="false" class="collapse">
                                                <li><a href="all_restaurant.php">All Restaurants</a></li>
                                                <li><a href="add_category.php">Add Category</a></li>
                                                <li><a href="add_restaurant.php">Add Restaurant</a></li>

                                            </ul>
                                        </li>
                                        <li> <a class="has-arrow  " href="#" aria-expanded="false"><i class="fa fa-cutlery" aria-hidden="true"></i><span class="hide-menu">Menu</span></a>
                                            <ul aria-expanded="false" class="collapse">
                                                <li><a href="all_menu.php">All Menues</a></li>
                                                <li><a href="add_menu.php">Add Menu</a></li>

                                                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                            </ul>
                                        </li>
                                        <li> <a href="all_orders.php"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span>Orders</span></a></li>


                                    </ul>
                                </nav>

                            </div>

                        </div>

                        <div class="page-wrapper" style="height:1200px;">
                            <div style="padding-top: 10px;">
                                <marquee onMouseOver="this.stop()" onMouseOut="this.start()"> <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a> is the sole owner of this script. It is not suitable for personal use. And releasing it in demo version. Besides, it is being provided for free only from <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a>. For any of your problems contact us on <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a> facebook group / page or message <a href="https://www.facebook.com/dev.mhrony">MH RONY</a> on facebook. Thanks for staying with <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a>.</marquee>
                            </div>

                            <div class="row page-titles">
                                <div class="col-md-5 align-self-center">
                                    <h3 class="text-primary">Dashboard</h3>
                                </div>

                            </div>
                            <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->


                            <div class="container-fluid">

                                <div class="row">



                                    <div class="container-fluid">



                                        <?php  
									        echo $error;
									        echo $success; 
											
											
											
											?>

                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->



                                        <div class="col-lg-12">
                                            <div class="card card-outline-primary">
                                                <div class="card-header">
                                                    <h4 class="m-b-0 text-white">Update Users</h4>
                                                </div>
                                                <div class="card-body">
                                                    
                                                    <form action='' method='post'>
                                                        <?php echo admin_csrf_input(); ?>
                                                        <div class="form-body">

                                                            <hr>
                                                            <div class="row p-t-20">
                                                                <div class="col-md-6">
                                                                    <div class="form-group">
                                                                        <label class="control-label">Username</label>
                                                                        <input type="text" name="uname" class="form-control" value="<?php echo htmlspecialchars((string) ($newrow['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="username">
                                                                    </div>
                                                                </div>

                                                                <div class="col-md-6">
                                                                    <div class="form-group has-danger">
                                                                        <label class="control-label">First-Name</label>
                                                                        <input type="text" name="fname" class="form-control form-control-danger" value="<?php echo htmlspecialchars((string) ($newrow['f_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="jon">
                                                                    </div>
                                                                </div>

                                                            </div>
                                                            <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                                            <div class="row p-t-20">
                                                                <div class="col-md-6">
                                                                    <div class="form-group">
                                                                        <label class="control-label">Last-Name </label>
                                                                        <input type="text" name="lname" class="form-control" placeholder="doe" value="<?php echo htmlspecialchars((string) ($newrow['l_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                                                    </div>
                                                                </div>

                                                                <div class="col-md-6">
                                                                    <div class="form-group has-danger">
                                                                        <label class="control-label">Email</label>
                                                                        <input type="text" name="email" class="form-control form-control-danger" value="<?php echo htmlspecialchars((string) ($newrow['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="example@gmail.com">
                                                                    </div>
                                                                </div>

                                                            </div>
                                                            <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <div class="form-group">
                                                                        <label class="control-label">Password</label>
                                                                        <input type="password" name="password" class="form-control form-control-danger" value="" autocomplete="new-password" placeholder="Leave blank to keep current password">
                                                                    </div>
                                                                </div>

                                                                <div class="col-md-6">
                                                                    <div class="form-group">
                                                                        <label class="control-label">Phone</label>
                                                                        <input type="text" name="phone" class="form-control form-control-danger" value="<?php echo htmlspecialchars((string) ($newrow['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="phone">
                                                                    </div>
                                                                </div>
                                                            </div>


                                                            <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->


                                                        </div>
                                                </div>
                                                <div class="form-actions">
                                                    <input type="submit" name="submit" class="btn btn-primary" value="Save">
                                                    <a href="all_users.php" class="btn btn-inverse">Cancel</a>
                                                </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->





                                    <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->






                                </div>

                            </div>
                            <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                            <?php include "include/footer.php" ?>

                        </div>

                    </div>

                    <script src="js/lib/jquery/jquery.min.js"></script>
                    <script src="js/lib/bootstrap/js/popper.min.js"></script>
                    <script src="js/lib/bootstrap/js/bootstrap.min.js"></script>
                    <script src="js/jquery.slimscroll.js"></script>
                    <script src="js/sidebarmenu.js"></script>
                    <script src="js/lib/sticky-kit-master/dist/sticky-kit.min.js"></script>
                    <script src="js/custom.min.js"></script>

                </body>

                </html>
                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->