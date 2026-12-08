<?php
session_start();

$mn = intval(filter_input(INPUT_GET, "mn"));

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
// echo "<pre>";
// echo "Table: " . $table_name . "\n";
// echo "Undo history:\n";
// print_r($_SESSION['undo'][$table_name] ?? "NO UNDO HISTORY");

// echo "\nDeleted row count:\n";
// print_r($_SESSION['deleted_rows'][$table_name] ?? "NO COUNT");
// echo "</pre>";
// exit;
// Check whether there is a deletion to undo
if (isset($_SESSION['undo'][$table_name]) &&
    count($_SESSION['undo'][$table_name]) > 0) {

    // Get the most recently deleted row or group of rows
    $deletedRows = array_pop($_SESSION['undo'][$table_name]);

    $success = true;

    foreach ($deletedRows as $row) {

        $columns = array();
        $values = array();

        foreach ($row as $column => $value) {
            $columns[] = "`" . $column . "`";

            if ($value === null) {
                $values[] = "NULL";
            } else {
                $values[] = "'" .
                    mysqli_real_escape_string($conn, $value) . "'";
            }
        }

        $query = "INSERT INTO $table_name (" .
                 implode(", ", $columns) .
                 ") VALUES (" .
                 implode(", ", $values) . ")";

        // if (!mysqli_query($conn, $query)) {
        //     $success = false;
        //     break;
        // }
        if (!mysqli_query($conn, $query)) {
            die("Undo failed: " . mysqli_error($conn) .
            "<br><br>SQL Query: " . $query);
        }
    }

    if ($success) {

        // Decrease the deleted-row count
        $_SESSION['deleted_rows'][$table_name] -= count($deletedRows);

        if ($_SESSION['deleted_rows'][$table_name] <= 0) {
            unset($_SESSION['deleted_rows'][$table_name]);
        }

    } else {
        // Put the deletion back in the undo history if restoration failed
        $_SESSION['undo'][$table_name][] = $deletedRows;
    }
}

mysqli_close($conn);

header('Location: index.php?mn=' . $mn);
?>