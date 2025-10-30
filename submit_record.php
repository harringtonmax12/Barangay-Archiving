<?php
session_start();
include "config.php";
if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $file_name = $_POST["file_name"];
    $date_uploaded = $_POST["date_uploaded"];
    $uploaded_by = $_POST["uploaded_by"];
    $type_of_records = $_POST["typeOf_records"];

    $file = $_FILES["file"]["name"];
    $file_tmp = $_FILES["file"]["tmp_name"];

    if (!is_dir("uploads/files")) {
        mkdir("uploads/files", 0777, true);
    }

    $file_path = "uploads/files/" . basename($file);

    if (move_uploaded_file($file_tmp, $file_path)) {
        $query = "INSERT INTO records (file_name, date_uploaded, uploaded_by, type_of_records, file_path) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);

        if ($stmt === false) {
            die("Error preparing the query: " . $conn->error);
        }

        $stmt->bind_param("sssss", $file_name, $date_uploaded, $uploaded_by, $type_of_records, $file_path);

        if ($stmt->execute()) {
            $_SESSION["success"] = "Record uploaded successfully!";
            header("Location: records.php");
            exit();
        } else {
            $error = "Error: " . $stmt->error;
        }

        $stmt->close();
    } else {
        $error = "Failed to upload file. Please check folder permissions.";
    }
}
$conn->close();
?>