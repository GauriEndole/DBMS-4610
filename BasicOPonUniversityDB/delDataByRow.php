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

while ($record = mysqli_fetch_array($result1)) {
    $fields[] = $record['0'];
}

$query = "DELETE FROM $table_name WHERE $fields[0] = '$fd1' AND $fields[1] = '$fd2'";
$result2 = mysqli_query($conn, $query);
if ($result2 && mysqli_affected_rows($conn) > 0) {

    // Make sure deleted_rows is an array
    if (!isset($_SESSION['deleted_rows']) ||
        !is_array($_SESSION['deleted_rows'])) {
        $_SESSION['deleted_rows'] = array();
    }

    if (!isset($_SESSION['deleted_rows'][$table_name])) {
        $_SESSION['deleted_rows'][$table_name] = 0;
    }

    $_SESSION['deleted_rows'][$table_name]++;
}
mysqli_close($conn);

header('Location: index.php?mn=' . $mn);
?>