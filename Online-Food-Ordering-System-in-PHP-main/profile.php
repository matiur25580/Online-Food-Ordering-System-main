<?php
declare(strict_types=1);

require_once __DIR__ . '/connection/session.php';
require_once __DIR__ . '/connection/connect.php';

if (empty($_SESSION['user_id']) || !is_numeric($_SESSION['user_id']) || (int) $_SESSION['user_id'] < 1) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$message = '';
$csrfToken = app_csrf_token();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    app_require_csrf_post();

    $firstName = $_POST['firstname'] ?? null;
    $lastName = $_POST['lastname'] ?? null;
    $phone = $_POST['phone'] ?? null;
    $address = $_POST['address'] ?? null;

    if (!is_string($firstName) || !is_string($lastName) || !is_string($phone) || !is_string($address)) {
        $message = 'Please submit valid profile details.';
    } else {
        $firstName = trim($firstName);
        $lastName = trim($lastName);
        $phone = trim($phone);
        $address = trim($address);

        if ($firstName === '' || $lastName === '' ||
            mb_strlen($firstName, 'UTF-8') > 100 ||
            mb_strlen($lastName, 'UTF-8') > 100 ||
            mb_strlen($phone, 'UTF-8') < 7 ||
            mb_strlen($phone, 'UTF-8') > 20 ||
            !preg_match('/^[0-9+() .-]{7,20}$/', $phone) ||
            mb_strlen($address, 'UTF-8') > 2000) {
            $message = 'Names, phone number, or address do not meet the allowed format and length.';
        } else {
            $update = mysqli_prepare(
                $db,
                'UPDATE users SET f_name = ?, l_name = ?, phone = ?, address = ? WHERE u_id = ? AND status = 1'
            );
            if (!$update) {
                error_log('Customer profile update preparation failed: ' . mysqli_error($db));
                http_response_code(500);
                $message = 'Unable to save your profile right now.';
            } else {
                mysqli_stmt_bind_param($update, 'ssssi', $firstName, $lastName, $phone, $address, $userId);
                $saved = mysqli_stmt_execute($update);
                $affected = mysqli_stmt_affected_rows($update);
                mysqli_stmt_close($update);

                if (!$saved) {
                    error_log('Customer profile update failed for user ID ' . $userId);
                    http_response_code(500);
                    $message = 'Unable to save your profile right now.';
                } elseif ($affected < 0) {
                    $message = 'Unable to save your profile right now.';
                } else {
                    header('Location: profile.php?updated=1', true, 303);
                    exit;
                }
            }
        }
    }
}

$stmt = mysqli_prepare(
    $db,
    'SELECT username, f_name, l_name, email, phone, address FROM users WHERE u_id = ? AND status = 1 LIMIT 1'
);
if (!$stmt) {
    error_log('Customer profile lookup preparation failed: ' . mysqli_error($db));
    http_response_code(500);
    exit('Unable to load your profile right now.');
}
mysqli_stmt_bind_param($stmt, 'i', $userId);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Customer profile lookup failed: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Unable to load your profile right now.');
}
$result = mysqli_stmt_get_result($stmt);
$profile = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$profile) {
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
    header('Location: login.php?account=unavailable', true, 303);
    exit;
}

function customer_profile_escape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$updated = (($_GET['updated'] ?? '') === '1');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile | Online Food Ordering</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/font-awesome.min.css" rel="stylesheet">
    <link href="css/animsition.min.css" rel="stylesheet">
    <link href="css/animate.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<header id="header" class="header-scroll top-header headrom">
    <nav class="navbar navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><img class="img-rounded" src="images/logo.png" alt="Home" width="18%"></a>
            <ul class="nav navbar-nav">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="restaurants.php">Restaurants</a></li>
                <li class="nav-item"><a class="nav-link" href="your_orders.php">My Orders</a></li>
                <li class="nav-item"><a class="nav-link active" href="profile.php">My Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>
</header>
<main class="container m-t-30 m-b-30">
    <h1>My Profile</h1>
    <?php if ($updated): ?>
        <div class="alert alert-success" role="status">Your profile was updated successfully.</div>
    <?php endif; ?>
    <?php if ($message !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= customer_profile_escape($message) ?></div>
    <?php endif; ?>
    <form method="post" action="profile.php" class="card card-body">
        <input type="hidden" name="csrf_token" value="<?= customer_profile_escape($csrfToken) ?>">
        <div class="form-group">
            <label for="username">Username</label>
            <input class="form-control" id="username" value="<?= customer_profile_escape($profile['username']) ?>" readonly>
        </div>
        <div class="form-group">
            <label for="email">Email address</label>
            <input class="form-control" id="email" type="email" value="<?= customer_profile_escape($profile['email']) ?>" readonly>
            <small class="form-text text-muted">Username and email changes are not available from this profile form.</small>
        </div>
        <div class="form-group">
            <label for="firstname">First name</label>
            <input class="form-control" id="firstname" name="firstname" maxlength="100" required value="<?= customer_profile_escape($_SERVER['REQUEST_METHOD'] === 'POST' && isset($firstName) ? $firstName : $profile['f_name']) ?>">
        </div>
        <div class="form-group">
            <label for="lastname">Last name</label>
            <input class="form-control" id="lastname" name="lastname" maxlength="100" required value="<?= customer_profile_escape($_SERVER['REQUEST_METHOD'] === 'POST' && isset($lastName) ? $lastName : $profile['l_name']) ?>">
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input class="form-control" id="phone" name="phone" type="tel" maxlength="20" required value="<?= customer_profile_escape($_SERVER['REQUEST_METHOD'] === 'POST' && isset($phone) ? $phone : $profile['phone']) ?>">
        </div>
        <div class="form-group">
            <label for="address">Delivery address</label>
            <textarea class="form-control" id="address" name="address" rows="4" maxlength="2000"><?= customer_profile_escape($_SERVER['REQUEST_METHOD'] === 'POST' && isset($address) ? $address : $profile['address']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Save profile</button>
    </form>
</main>
<?php include __DIR__ . '/include/footer.php'; ?>
<script src="js/jquery.min.js"></script>
<script src="js/tether.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/animsition.min.js"></script>
<script src="js/foodpicky.min.js"></script>
</body>
</html>
