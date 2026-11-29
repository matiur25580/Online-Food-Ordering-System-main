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




$restaurantId = filter_input(INPUT_GET, 'res_upd', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$restaurantId) {
    http_response_code(400);
    exit('Invalid restaurant identifier.');
}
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
        $lookup = mysqli_prepare($db, 'SELECT image FROM restaurant WHERE rs_id = ? LIMIT 1');
        mysqli_stmt_bind_param($lookup, 'i', $restaurantId);
        mysqli_stmt_execute($lookup);
        $lookupResult = mysqli_stmt_get_result($lookup);
        $existing = $lookupResult ? mysqli_fetch_assoc($lookupResult) : null;
        mysqli_stmt_close($lookup);
        if (!$existing) {
            http_response_code(404);
            exit('Restaurant not found.');
        }
        $image = (string) $existing['image'];
        $newImage = null;
        $uploadError = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($uploadError !== UPLOAD_ERR_NO_FILE) {
            $newImage = admin_store_image($_FILES['file'], __DIR__ . '/Res_img');
            if ($newImage === null) {
                $error = '<div class="alert alert-danger">Upload a valid JPG, PNG or GIF image up to 1 MB.</div>';
            } else {
                $image = $newImage;
            }
        }
        if (!isset($error)) {
            $stmt = mysqli_prepare($db, 'UPDATE restaurant SET c_id = ?, title = ?, email = ?, phone = ?, url = ?, o_hr = ?, c_hr = ?, o_days = ?, address = ?, image = ? WHERE rs_id = ?');
            if (!$stmt) {
                if ($newImage !== null) @unlink(__DIR__ . '/Res_img/' . $newImage);
                error_log('Restaurant update prepare failed: ' . mysqli_error($db));
                $error = '<div class="alert alert-danger">Unable to update the restaurant. Please try again.</div>';
            } else {
                mysqli_stmt_bind_param($stmt, 'isssssssssi', $categoryId, $title, $email, $phone, $url, $opening, $closing, $days, $address, $image, $restaurantId);
                if (mysqli_stmt_execute($stmt)) {
                    $success = '<div class="alert alert-success">Restaurant updated successfully.</div>';
                } else {
                    $errorNumber = mysqli_stmt_errno($stmt);
                    if ($newImage !== null) @unlink(__DIR__ . '/Res_img/' . $newImage);
                    error_log('Restaurant update failed with database error ' . $errorNumber);
                    $error = $errorNumber === 1452
                        ? '<div class="alert alert-danger">The selected category no longer exists. Refresh the page and choose an available category.</div>'
                        : '<div class="alert alert-danger">Unable to update the restaurant. Please try again.</div>';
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
                    <title>Update Restaurant</title>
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

                                        <li class="nav-item dropdown mega-dropdown"> <a class="nav-link dropdown-toggle text-muted  " href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa fa-th-large"></i></a>
                                            <div class="dropdown-menu animated zoomIn">
                                                <ul class="mega-dropdown-menu row">
                                                    <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->


                                                    <li class="col-lg-3  m-b-30">
                                                        <h4 class="m-b-20">CONTACT US</h4>

                                                        <form>
                                                            <div class="form-group">
                                                                <input type="text" class="form-control" id="exampleInputname1" placeholder="Enter Name">
                                                            </div>
                                                            <div class="form-group">
                                                                <input type="email" class="form-control" placeholder="Enter email">
                                                            </div>
                                                            <div class="form-group">
                                                                <textarea class="form-control" id="exampleTextarea" rows="3" placeholder="Message"></textarea>
                                                            </div>
                                                            <button type="submit" class="btn btn-info">Submit</button>
                                                        </form>
                                                    </li>
                                                    <li class="col-lg-3 col-xlg-3 m-b-30">
                                                        <h4 class="m-b-20">List style</h4>

                                                        <ul class="list-style-none">
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                        </ul>
                                                    </li>
                                                    <li class="col-lg-3 col-xlg-3 m-b-30">
                                                        <h4 class="m-b-20">List style</h4>

                                                        <ul class="list-style-none">
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                        </ul>
                                                    </li>
                                                    <li class="col-lg-3 col-xlg-3 m-b-30">
                                                        <h4 class="m-b-20">List style</h4>

                                                        <ul class="list-style-none">
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                            <li><a href="javascript:void(0)"><i class="fa fa-check text-success"></i> This Is Another Link</a></li>
                                                        </ul>
                                                    </li>
                                                </ul>
                                            </div>
                                        </li>

                                    </ul>
                                    <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                    <ul class="navbar-nav my-lg-0">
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


                                            </ul>
                                        </li>
                                        <li> <a href="all_orders.php"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span>Orders</span></a></li>

                                    </ul>
                                </nav>

                            </div>

                        </div>
                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                        <div class="page-wrapper">
                            <div style="padding-top: 10px;">
                                <marquee onMouseOver="this.stop()" onMouseOut="this.start()"> <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a> is the sole owner of this script. It is not suitable for personal use. And releasing it in demo version. Besides, it is being provided for free only from <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a>. For any of your problems contact us on <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a> facebook group / page or message <a href="https://www.facebook.com/dev.mhrony">MH RONY</a> on facebook. Thanks for staying with <a href="https://www.youtube.com/@codecampbdofficial">Code Camp BD</a>.</marquee>
                            </div>

                            <div class="row page-titles">
                                <div class="col-md-5 align-self-center">
                                    <h3 class="text-primary">Dashboard</h3>
                                </div>
                            </div>

                            <div class="container-fluid">



                                <?php  echo $error;
									        echo $success; ?>




                                <div class="col-lg-12">
                                    <div class="card card-outline-primary">

                                        <h4 class="m-b-0 ">Update Restaurant</h4>

                                        <div class="card-body">
                                            <form action='' method='post' enctype="multipart/form-data">
                                        <?php echo admin_csrf_input(); ?>
                                                <div class="form-body">
                                                    <?php
                                                                $lookup = mysqli_prepare($db, 'SELECT * FROM restaurant WHERE rs_id = ? LIMIT 1');
                                                                mysqli_stmt_bind_param($lookup, 'i', $restaurantId);
                                                                mysqli_stmt_execute($lookup);
                                                                $lookupResult = mysqli_stmt_get_result($lookup);
                                                                $row = $lookupResult ? mysqli_fetch_assoc($lookupResult) : null;
                                                                mysqli_stmt_close($lookup);
                                                                if (!$row) { http_response_code(404); exit('Restaurant not found.'); }
                                                            ?>
                                                    <hr>
                                                    <div class="row p-t-20">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label class="control-label">Restaurant Name</label>
                                                                <input type="text" name="res_name" value="<?php echo htmlspecialchars((string) $row['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" class="form-control" placeholder="John doe">
                                                            </div>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <div class="form-group has-danger">
                                                                <label class="control-label">Bussiness E-mail</label>
                                                                <input type="text" name="email" value="<?php echo htmlspecialchars((string) $row['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" class="form-control form-control-danger" placeholder="example@gmail.com">
                                                            </div>
                                                        </div>

                                                    </div>

                                                    <div class="row p-t-20">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label class="control-label">Phone </label>
                                                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars((string) $row['phone'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" placeholder="1-(555)-555-5555">
                                                            </div>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <div class="form-group has-danger">
                                                                <label class="control-label">website URL</label>
                                                                <input type="text" name="url" class="form-control form-control-danger" value="<?php echo htmlspecialchars((string) $row['url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" placeholder="http://example.com">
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
                                                                </select>
                                                            </div>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label class="control-label">Open Days</label>
                                                                <select name="o_days" class="form-control custom-select" data-placeholder="Choose a Category" tabindex="1">
                                                                    <option>--Select your Days--</option>
                                                                    <option value="mon-tue">mon-tue</option>
                                                                    <option value="mon-wed">mon-wed</option>
                                                                    <option value="mon-thu">mon-thu</option>
                                                                    <option value="mon-fri">mon-fri</option>
                                                                    <option value="mon-sat">mon-sat</option>
                                                                    <option value="24hr-x7">24hr-x7</option>
                                                                </select>
                                                            </div>
                                                        </div>

                                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                                        <div class="col-md-6">
                                                            <div class="form-group has-danger">
                                                                <label class="control-label">Image</label>
                                                                <input type="file" name="file" id="lastName" class="form-control form-control-danger" placeholder="12n">
                                                            </div>
                                                        </div>


                                                        <div class="col-md-12">
                                                            <div class="form-group">
                                                                <label class="control-label">Select Category</label>
                                                                <select name="c_name" class="form-control custom-select" data-placeholder="Choose a Category" tabindex="1">
                                                                    <option>--Select Category--</option>
                                                                    <?php $ssql ="select * from res_category";
													$res=mysqli_query($db, $ssql); 
													while($rows=mysqli_fetch_array($res))  
													{
                                                       echo '<option value="' . (int) $rows['c_id'] . '">' . htmlspecialchars((string) $rows['c_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</option>';
													}  
                                                 
													?>
                                                                </select>
                                                            </div>
                                                        </div>




                                                    </div>

                                                    <h3 class="box-title m-t-40">Restaurant Address</h3>
                                                    <hr>
                                                    <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                                    <div class="row">
                                                        <div class="col-md-12 ">
                                                            <div class="form-group">

                                                                <textarea name="address" type="text" style="height:100px;" class="form-control"> <?php echo htmlspecialchars((string) $row['address'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> </textarea>
                                                            </div>
                                                        </div>
                                                    </div>


                                                </div>
                                        </div>
                                        <div class="form-actions">
                                            <input type="submit" name="submit" class="btn btn-primary" value="Save">
                                            <a href="all_restaurant.php" class="btn btn-inverse">Cancel</a>
                                        </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php include "include/footer.php" ?>
                        </div>

                    </div>
                    <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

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
                <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                </html>