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




$menuId = filter_input(INPUT_GET, 'menu_upd', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$menuId) {
    http_response_code(400);
    exit('Invalid menu identifier.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    admin_require_csrf_post();
    $restaurantId = filter_input(INPUT_POST, 'res_name', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $title = trim((string) ($_POST['d_name'] ?? ''));
    $description = trim((string) ($_POST['about'] ?? ''));
    $priceInput = trim((string) ($_POST['price'] ?? ''));
    if (!$restaurantId || $title === '' || mb_strlen($title) > 150 || mb_strlen($description) > 500 ||
        !is_numeric($priceInput) || (float) $priceInput < 0 || (float) $priceInput > 9999999) {
        $error = '<div class="alert alert-danger">Enter valid dish details and a non-negative price.</div>';
    } else {
        $lookup = mysqli_prepare($db, 'SELECT img FROM dishes WHERE d_id = ? LIMIT 1');
        mysqli_stmt_bind_param($lookup, 'i', $menuId);
        mysqli_stmt_execute($lookup);
        $lookupResult = mysqli_stmt_get_result($lookup);
        $existing = $lookupResult ? mysqli_fetch_assoc($lookupResult) : null;
        mysqli_stmt_close($lookup);
        if (!$existing) {
            http_response_code(404);
            exit('Dish not found.');
        }
        $image = (string) $existing['img'];
        $newImage = null;
        $uploadError = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($uploadError !== UPLOAD_ERR_NO_FILE) {
            $newImage = admin_store_image($_FILES['file'], __DIR__ . '/Res_img/dishes');
            if ($newImage === null) {
                $error = '<div class="alert alert-danger">Upload a valid JPG, PNG or GIF image up to 1 MB.</div>';
            } else {
                $image = $newImage;
            }
        }
        if (!isset($error)) {
            $stmt = mysqli_prepare($db, 'UPDATE dishes SET rs_id = ?, title = ?, slogan = ?, price = ?, img = ? WHERE d_id = ?');
            if (!$stmt) {
                if ($newImage !== null) @unlink(__DIR__ . '/Res_img/dishes/' . $newImage);
                error_log('Dish update prepare failed: ' . mysqli_error($db));
                $error = '<div class="alert alert-danger">Unable to update the dish. Please try again.</div>';
            } else {
                $price = (float) $priceInput;
                mysqli_stmt_bind_param($stmt, 'issdsi', $restaurantId, $title, $description, $price, $image, $menuId);
                if (mysqli_stmt_execute($stmt)) {
                    $success = '<div class="alert alert-success">Dish updated successfully.</div>';
                } else {
                    $errorNumber = mysqli_stmt_errno($stmt);
                    if ($newImage !== null) @unlink(__DIR__ . '/Res_img/dishes/' . $newImage);
                    error_log('Dish update failed with database error ' . $errorNumber);
                    $error = $errorNumber === 1452
                        ? '<div class="alert alert-danger">The selected restaurant no longer exists. Refresh the page and choose an available restaurant.</div>'
                        : '<div class="alert alert-danger">Unable to update the dish. Please try again.</div>';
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
                    <title>Update Menu</title>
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
                    <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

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
                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->

                                    </ul>
                                </nav>

                            </div>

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




                                <div class="col-lg-12">
                                    <div class="card card-outline-primary">
                                        <div class="card-header">
                                            <h4 class="m-b-0 text-white">Add Menu to Restaurant</h4>
                                        </div>
                                        <div class="card-body">
                                            <form action='' method='post' enctype="multipart/form-data">
                                        <?php echo admin_csrf_input(); ?>
                                                <div class="form-body">
                                                    <?php
                                                                $lookup = mysqli_prepare($db, 'SELECT * FROM dishes WHERE d_id = ? LIMIT 1');
                                                                mysqli_stmt_bind_param($lookup, 'i', $menuId);
                                                                mysqli_stmt_execute($lookup);
                                                                $lookupResult = mysqli_stmt_get_result($lookup);
                                                                $roww = $lookupResult ? mysqli_fetch_assoc($lookupResult) : null;
                                                                mysqli_stmt_close($lookup);
                                                                if (!$roww) { http_response_code(404); exit('Dish not found.'); }
                                                            ?>
                                                    <hr>
                                                    <div class="row p-t-20">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label class="control-label">Dish Name</label>
                                                                <input type="text" name="d_name" value="<?php echo htmlspecialchars((string) $roww['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" class="form-control" placeholder="Morzirella">
                                                            </div>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <div class="form-group has-danger">
                                                                <label class="control-label">About</label>
                                                                <input type="text" name="about" value="<?php echo htmlspecialchars((string) $roww['slogan'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" class="form-control form-control-danger" placeholder="slogan">
                                                            </div>
                                                        </div>

                                                    </div>

                                                    <div class="row p-t-20">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label class="control-label">Price </label>
                                                                <input type="text" name="price" value="<?php echo htmlspecialchars((string) $roww['price'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" class="form-control" placeholder="$">
                                                            </div>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <div class="form-group has-danger">
                                                                <label class="control-label">Image</label>
                                                                <input type="file" name="file" id="lastName" class="form-control form-control-danger" placeholder="12n">
                                                            </div>
                                                        </div>
                                                    </div>



                                                    <div class="row">



                                                        <!-- /*!
* Author Name: Matiur Rahaman.
* GitHub link: https://github.com/matiur25580

*/ -->




                                                        <div class="col-md-12">
                                                            <div class="form-group">
                                                                <label class="control-label">Select Category</label>
                                                                <select name="res_name" class="form-control custom-select" data-placeholder="Choose a Category" tabindex="1">
                                                                    <option>--Select Restaurant--</option>
                                                                    <?php $ssql ="select * from restaurant";
													$res=mysqli_query($db, $ssql); 
													while($row=mysqli_fetch_array($res))  
													{
                                                       echo '<option value="' . (int) $row['rs_id'] . '">' . htmlspecialchars((string) $row['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</option>';
													}  
                                                 
													?>
                                                                </select>
                                                            </div>
                                                        </div>



                                                    </div>

                                                </div>
                                        </div>
                                        <div class="form-actions">
                                            <input type="submit" name="submit" class="btn btn-primary" value="Save">
                                            <a href="all_menu.php" class="btn btn-inverse">Cancel</a>
                                        </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <?php include "include/footer.php" ?>

                        </div>

                    </div>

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