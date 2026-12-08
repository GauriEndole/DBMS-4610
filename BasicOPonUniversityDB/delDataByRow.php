<?php
session_start();

$mn = intval(filter_input(INPUT_GET, "mn"));
$fd1 = filter_input(INPUT_GET, "fd1");
$fd2 = filter_input(INPUT_GET, "fd2");

$dbhost = "localhost";
$dbuser = "root";
$dbpassword = "root";
$dbname = "universitydb";

$conn = mysqli_connect($dbhost, $dbuser, $dbpassword, $dbname);

if (!$conn) {
    die('Could not connect: ' . mysqli_connect_error());
}

$tblArr = array();
$tblArr[] = "student";
$tblArr[] = "course";
$tblArr[] = "section";
$tblArr[] = "grade_report";
$tblArr[] = "prerequisite";

$table_name = $tblArr[$mn];

$sql = "SHOW COLUMNS FROM $table_name";
$result1 = mysqli_query($conn, $sql);

$fields = array();

while ($record = mysqli_fetch_array($result1)) {
    $fields[] = $record['0'];
}

$fd1 = mysqli_real_escape_string($conn, $fd1);
$fd2 = mysqli_real_escape_string($conn, $fd2);

$where = "$fields[0] = '$fd1' AND $fields[1] = '$fd2'";

// Get the row before deleting it
$query = "SELECT * FROM $table_name WHERE $where";
$result2 = mysqli_query($conn, $query);

$deletedRows = array();

while ($row = mysqli_fetch_assoc($result2)) {
    $deletedRows[] = $row;
}

// Delete the row
$query = "DELETE FROM $table_name WHERE $where";
$result3 = mysqli_query($conn, $query);

if ($result3 && mysqli_affected_rows($conn) > 0) {

    // Initialize undo history
    if (!isset($_SESSION['undo']) || !is_array($_SESSION['undo'])) {
        $_SESSION['undo'] = array();
    }

    if (!isset($_SESSION['undo'][$table_name])) {
        $_SESSION['undo'][$table_name] = array();
    }

    // Save this deletion as one undo action
    $_SESSION['undo'][$table_name][] = $deletedRows;

    // Initialize the table-wise deleted row counter
    if (!isset($_SESSION['deleted_rows']) ||
        !is_array($_SESSION['deleted_rows'])) {
        $_SESSION['deleted_rows'] = array();
    }

    if (!isset($_SESSION['deleted_rows'][$table_name])) {
        $_SESSION['deleted_rows'][$table_name] = 0;
    }

    $_SESSION['deleted_rows'][$table_name] += mysqli_affected_rows($conn);
}

mysqli_close($conn);

header('Location: index.php?mn=' . $mn);
?>