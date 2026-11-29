<?php require_once __DIR__ . '/auth_guard.php'; ?>
                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->
                <!DOCTYPE html>
                <html lang="en">
                <?php
require_once __DIR__ . '/../connection/connect.php';
error_reporting(0);
// auth_guard.php initializes the hardened admin session.




if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    admin_require_csrf_post();
    $categoryId = filter_input(INPUT_POST, 'c_name', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $title = trim((string) ($_POST['res_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $url = trim((string) ($_POST['url'] ?? ''));
    $opening = trim((string) ($_POST['o_hr'] ?? ''));
    $closing = trim((string) ($_POST['c_hr'] ?? ''));
    $days = trim((string) ($_POST['o_days'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $parsedUrl = filter_var($url, FILTER_VALIDATE_URL) ? parse_url($url) : false;
    $urlScheme = is_array($parsedUrl) ? strtolower((string) ($parsedUrl['scheme'] ?? '')) : '';
    if (!$categoryId || $title === '' || mb_strlen($title) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 222 ||
        $phone === '' || mb_strlen($phone) > 30 || strlen($url) > 222 ||
        !in_array($urlScheme, ['http', 'https'], true) ||
        $opening === '' || $closing === '' || $days === '' || $address === '' || mb_strlen($address) > 500) {
        $error = '<div class="alert alert-danger">Enter valid restaurant details.</div>';
    } else {
        $image = admin_store_image($_FILES['file'] ?? [], __DIR__ . '/Res_img');
        if ($image === null) {
            $error = '<div class="alert alert-danger">Upload a valid JPG, PNG or GIF image up to 1 MB.</div>';
        } else {
            $stmt = mysqli_prepare($db, 'INSERT INTO restaurant (c_id, title, email, phone, url, o_hr, c_hr, o_days, address, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            if (!$stmt) {
                @unlink(__DIR__ . '/Res_img/' . $image);
                error_log('Restaurant insert prepare failed: ' . mysqli_error($db));
                $error = '<div class="alert alert-danger">Unable to save the restaurant. Please try again.</div>';
            } else {
                mysqli_stmt_bind_param($stmt, 'isssssssss', $categoryId, $title, $email, $phone, $url, $opening, $closing, $days, $address, $image);
                if (mysqli_stmt_execute($stmt)) {
                    $success = '<div class="alert alert-success">New restaurant added successfully.</div>';
                } else {
                    $errorNumber = mysqli_stmt_errno($stmt);
                    @unlink(__DIR__ . '/Res_img/' . $image);
                    error_log('Restaurant insert failed with database error ' . $errorNumber);
                    $error = $errorNumber === 1452
                        ? '<div class="alert alert-danger">The selected category no longer exists. Refresh the page and choose an available category.</div>'
                        : '<div class="alert alert-danger">Unable to save the restaurant. Please try again.</div>';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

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
                    <title>Add Restaurant</title>
                    <link href="css/lib/bootstrap/bootstrap.min.css" rel="stylesheet">
                    <link href="css/helper.css" rel="stylesheet">
                    <link href="css/style.css" rel="stylesheet">
                </head>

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


                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->


                                    </ul>

                                    <ul class="navbar-nav my-lg-0">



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

                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->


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

                        <div class="left-sidebar">
                            <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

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
                                                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                            </ul>
                                        </li>
                                        <li> <a class="has-arrow  " href="#" aria-expanded="false"><i class="fa fa-cutlery" aria-hidden="true"></i><span class="hide-menu">Menu</span></a>
                                            <ul aria-expanded="false" class="collapse">
                                                <li><a href="all_menu.php">All Menues</a></li>
                                                <li><a href="add_menu.php">Add Menu</a></li>


                                            </ul>
                                        </li>
                                        <li> <a href="all_orders.php"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span>Orders</span></a></li>

                                    </ul>
                                </nav>

                            </div>
                            <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                        </div>

                        <div class="page-wrapper">
                            <div style="padding-top: 10px;">
                                <marquee onMouseOver="this.stop()" onMouseOut="this.start()"> <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a> is the sole owner of this script. It is not suitable for personal use. And releasing it in demo version. Besides, it is being provided for free only from <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a>. For any of your problems contact us on <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a> facebook group / page or message <a href="https://www.facebook.com/dev.mhrony">MH RONY</a> on facebook. Thanks for staying with <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a>.</marquee>
                            </div>

                            <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->


                            <div class="container-fluid">



                                <?php  echo $error;
									        echo $success; ?>

                                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->



                                <div class="col-lg-12">
                                    <div class="card card-outline-primary">
                                        <div class="card-header">
                                            <h4 class="m-b-0 text-white">Add Restaurant</h4>
                                        </div>
                                        <div class="card-body">
                                            <form action='' method='post' enctype="multipart/form-data">
                                        <?php echo admin_csrf_input(); ?>
                                                <div class="form-body">

                                                    <hr>
                                                    <div class="row p-t-20">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label class="control-label">Restaurant Name</label>
                                                                <input type="text" name="res_name" class="form-control">
                                                            </div>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <div class="form-group has-danger">
                                                                <label class="control-label">Bussiness E-mail</label>
                                                                <input type="text" name="email" class="form-control form-control-danger">
                                                            </div>
                                                        </div>
                                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                                    </div>

                                                    <div class="row p-t-20">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label class="control-label">Phone </label>
                                                                <input type="text" name="phone" class="form-control">
                                                            </div>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <div class="form-group has-danger">
                                                                <label class="control-label">Website URL</label>
                                                                <input type="text" name="url" class="form-control form-control-danger">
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
                                                                <label class="control-label">Open Hours</label>
                                                                <select name="o_hr" class="form-control custom-select" data-placeholder="Choose a Category">
                                                                    <option>--Select your Hours--</option>
                                                                    <option value="6am">6am</option>
                                                                    <option value="7am">7am</option>
                                                                    <option value="8am">8am</option>
                                                                    <option value="9am">9am</option>
                                                                    <option value="10am">10am</option>
                                                                    <option value="11am">11am</option>
                                                                    <option value="12pm">12pm</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label class="control-label">Close Hours</label>
                                                                <select name="c_hr" class="form-control custom-select" data-placeholder="Choose a Category">
                                                                    <option>--Select your Hours--</option>
                                                                    <option value="3pm">3pm</option>
                                                                    <option value="4pm">4pm</option>
                                                                    <option value="5pm">5pm</option>
                                                                    <option value="6pm">6pm</option>
                                                                    <option value="7pm">7pm</option>
                                                                    <option value="8pm">8pm</option>
                                                                    <option value="9pm">9pm</option>
                                                                    <option value="10pm">10pm</option>
                                                                    <option value="11pm">11pm</option>
                                                                    <option value="12am">12am</option>
                                                                    <option value="1am">1am</option>
                                                                    <option value="2am">2am</option>
                                                                    <option value="3am">3am</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label class="control-label">Open Days</label>
                                                                <select name="o_days" class="form-control custom-select" data-placeholder="Choose a Category" tabindex="1">
                                                                    <option>--Select your Days--</option>
                                                                    <option value="Mon-Tue">Mon-Tue</option>
                                                                    <option value="Mon-Wed">Mon-Wed</option>
                                                                    <option value="Mon-Thu">Mon-Thu</option>
                                                                    <option value="Mon-Fri">Mon-Fri</option>
                                                                    <option value="Mon-Sat">Mon-Sat</option>
                                                                    <option value="24hr-x7">24hr-x7</option>
                                                                </select>
                                                            </div>
                                                        </div>


                                                        <div class="col-md-6">
                                                            <div class="form-group has-danger">
                                                                <label class="control-label">Image</label>
                                                                <input type="file" name="file" id="lastName" class="form-control form-control-danger" placeholder="12n">
                                                            </div>
                                                        </div>


                                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->


                                                        <div class="col-md-12">
                                                            <div class="form-group">
                                                                <label class="control-label">Select Category</label>
                                                                <select name="c_name" class="form-control custom-select" data-placeholder="Choose a Category" tabindex="1">
                                                                    <option>--Select Category--</option>
                                                                    <?php $ssql ="select * from res_category";
													$res=mysqli_query($db, $ssql); 
													while($row=mysqli_fetch_array($res))  
													{
                                                       echo '<option value="' . (int) $row['c_id'] . '">' . htmlspecialchars((string) $row['c_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</option>';
													}  
                                                 
													?>
                                                                </select>
                                                            </div>
                                                        </div>



                                                    </div>

                                                    <h3 class="box-title m-t-40">Restaurant Address</h3>
                                                    <hr>
                                                    <div class="row">
                                                        <div class="col-md-12 ">
                                                            <div class="form-group">

                                                                <textarea name="address" type="text" style="height:100px;" class="form-control"></textarea>
                                                            </div>
                                                        </div>
                                                    </div>


                                                </div>
                                        </div>
                                        <div class="form-actions">
                                            <input type="submit" name="submit" class="btn btn-primary" value="Save">
                                            <a href="add_restaurant.php" class="btn btn-inverse">Cancel</a>
                                        </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php include "include/footer.php" ?>
                        </div>

                    </div>

                    </div>
                    <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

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