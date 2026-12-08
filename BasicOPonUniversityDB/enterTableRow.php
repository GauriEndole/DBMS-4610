
<?php
session_start();

$mn = intval(filter_input(INPUT_POST, "mn"));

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

// Get the primary key columns
$pkQuery = "SHOW KEYS FROM $table_name WHERE Key_name = 'PRIMARY'";
$pkResult = mysqli_query($conn, $pkQuery);

$primaryKeys = array();

while ($pk = mysqli_fetch_assoc($pkResult)) {
    $primaryKeys[] = $pk['Column_name'];
}

// Insert each submitted row
if (isset($_POST['rows']) && is_array($_POST['rows'])) {

    foreach ($_POST['rows'] as $rowData) {

        $allfields = "(" . implode(",", $fields) . ")";
        $allvalues = array();

        foreach ($fields as $field) {
            $val = mysqli_real_escape_string(
                $conn,
                $rowData[$field] ?? ''
            );

            $allvalues[] = "'" . $val . "'";
        }

        $values = "(" . implode(",", $allvalues) . ")";

        $query = "INSERT INTO $table_name $allfields VALUES $values";

        if (mysqli_query($conn, $query)) {

            // Remove older undo entries for this same record
            if (isset($_SESSION['undo'][$table_name])) {

                $removedCount = 0;

                foreach ($_SESSION['undo'][$table_name] as $actionIndex => $deletedRows) {

                    $remainingRows = array();

                    foreach ($deletedRows as $deletedRow) {

                        $sameRecord = true;

                        foreach ($primaryKeys as $key) {
                            if (
                                (string)($deletedRow[$key] ?? '') !==
                                (string)($rowData[$key] ?? '')
                            ) {
                                $sameRecord = false;
                                break;
                            }
                        }

                        if ($sameRecord) {
                            $removedCount++;
                        } else {
                            $remainingRows[] = $deletedRow;
                        }
                    }

                    if (count($remainingRows) > 0) {
                        $_SESSION['undo'][$table_name][$actionIndex] = $remainingRows;
                    } else {
                        unset($_SESSION['undo'][$table_name][$actionIndex]);
                    }
                }

                $_SESSION['undo'][$table_name] =
                    array_values($_SESSION['undo'][$table_name]);

                // Update deleted row counter
                if (isset($_SESSION['deleted_rows'][$table_name])) {
                    $_SESSION['deleted_rows'][$table_name] -= $removedCount;

                    if ($_SESSION['deleted_rows'][$table_name] <= 0) {
                        unset($_SESSION['deleted_rows'][$table_name]);
                    }
                }
            }
        }
    }
}

mysqli_close($conn);

header('Location: index.php?mn=' . $mn);
?>
