<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../connection/connect.php';

admin_require_csrf_post();
$id = filter_input(INPUT_POST, 'cat_del', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('Invalid record identifier.');
}

$stmt = mysqli_prepare($db, 'DELETE FROM res_category WHERE c_id = ?');
if (!$stmt) {
    error_log('Admin delete prepare failed: ' . mysqli_error($db));
    http_response_code(500);
    exit('Unable to complete the request.');
}
mysqli_stmt_bind_param($stmt, 'i', $id);
if (!mysqli_stmt_execute($stmt)) {
    $errorNumber = mysqli_stmt_errno($stmt);
    error_log('Admin category delete failed with database error ' . $errorNumber);
    mysqli_stmt_close($stmt);
    if ($errorNumber === 1451) {
        http_response_code(409);
        exit('This category is assigned to one or more restaurants. Reassign those restaurants before deleting the category.');
    }
    http_response_code(500);
    exit('Unable to complete the request.');
}
mysqli_stmt_close($stmt);
header('Location: add_category.php', true, 303);
exit;
