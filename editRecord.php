<?php
session_start();
include "config.php";
if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$query = "SELECT first_name, last_name, role, image FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows == 1) {
    $user = $result->fetch_assoc();
    $first_name = $user["first_name"];
    $last_name = $user["last_name"];
    $role = $user["role"];
    $profile_picture = !empty($user["image"]) ? $user["image"] : "default.png";
} else {
    $first_name = "Unknown";
    $last_name = "";
    $role = "Unknown";
    $profile_picture = "default.png";
}
$stmt->close();

// Fetch record details for editing
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $record_id = $_GET['id'];
    $query = "SELECT file_name, date_uploaded, uploaded_by, type_of_records FROM records WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $record_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows == 1) {
        $record = $result->fetch_assoc();
        $file_name = $record['file_name'];
        $date_uploaded = $record['date_uploaded'];
        $uploaded_by = $record['uploaded_by'];
        $type_of_records = $record['type_of_records'];
    } else {
        die("Record not found.");
    }
    $stmt->close();
} else {
    // Redirect to a default page or show a user-friendly error message
    header("Location: records.php");
    exit();
}

// Handle form submission for editing records
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $record_id = $_POST["record_id"];
    $file_name = $_POST["file_name"];
    $date_uploaded = $_POST["date_uploaded"];
    $type_of_records = $_POST["typeOf_records"];

    // Check if a new file is uploaded
    if (isset($_FILES["file"]) && $_FILES["file"]["error"] == UPLOAD_ERR_OK) {
        $file_tmp = $_FILES["file"]["tmp_name"];
        $file_name_uploaded = $_FILES["file"]["name"];
        $file_path = "uploads/files/" . basename($file_name_uploaded);

        // Move the uploaded file to the destination
        if (move_uploaded_file($file_tmp, $file_path)) {
            // Update the record with the new file path
            $query = "UPDATE records SET file_name = ?, date_uploaded = ?, type_of_records = ?, file_path = ? WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssssi", $file_name, $date_uploaded, $type_of_records, $file_path, $record_id);
        } else {
            die("Failed to upload the file.");
        }
    } else {
        // Update the record without changing the file path
        $query = "UPDATE records SET file_name = ?, date_uploaded = ?, type_of_records = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssi", $file_name, $date_uploaded, $type_of_records, $record_id);
    }

    if ($stmt->execute()) {
        $success = "Record updated successfully!";
        echo "<script>alert('$success');</script>"; // Debugging: Show success message
    } else {
        $error = "Error: " . $stmt->error;
        echo "<script>alert('$error');</script>"; // Debugging: Show error message
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Edit Record | Baranggay Doña Concha Archiving System</title>
    <style>
        .content {
            margin-left: 0;
            padding: 100px 20px;
            transition: margin-left 0.3s ease;
        }
    </style>
</head>
<body class="bg-gray-100">

    <!-- Navbar -->
    <div class="w-full bg-gradient-to-r from-blue-800 to-blue-900 py-4 text-white fixed top-0">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-center relative">
                <span class="font-bold text-xl">Baranggay Doña Concha Archiving System</span>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div id="content" class="content">
        <h1 class="text-2xl font-bold mb-6">Edit Record</h1>
        <a href="dashboard.php" class="text-blue-500 hover:underline mb-6 inline-block">&larr; Back to Dashboard</a>
        <form action="editRecord.php" method="POST" enctype="multipart/form-data" class="bg-white p-6 rounded-lg shadow-md">
            <input type="hidden" name="record_id" value="<?php echo htmlspecialchars($record_id); ?>">

            <div class="mb-4">
                <label for="file_name" class="block text-gray-700 font-bold mb-2">File Name:</label>
                <input type="text" id="file_name" name="file_name" class="w-full border border-gray-300 p-2 rounded-lg" value="<?php echo htmlspecialchars($file_name); ?>" required>
            </div>

            <div class="mb-4">
                <label for="date_uploaded" class="block text-gray-700 font-bold mb-2">Date Uploaded:</label>
                <input type="datetime-local" id="date_uploaded" name="date_uploaded" class="w-full border border-gray-300 p-2 rounded-lg" value="<?php echo date('Y-m-d\TH:i', strtotime($date_uploaded)); ?>" required>
            </div>

            <div class="mb-4">
                <label for="uploaded_by" class="block text-gray-700 font-bold mb-2">Uploaded By:</label>
                <input type="text" id="uploaded_by" name="uploaded_by" class="w-full border border-gray-300 p-2 rounded-lg" value="<?php echo htmlspecialchars($uploaded_by); ?>" readonly>
            </div>

            <div class="mb-4">
                <label for="typeOf_records" class="block text-gray-700 font-bold mb-2">Type of Records:</label>
                <select id="typeOf_records" name="typeOf_records" class="w-full border border-gray-300 p-2 rounded-lg" required>
                    <option value="">Select a type</option>
                    <option value="Barangay Council Resolutions" <?php echo $type_of_records === "Barangay Council Resolutions" ? "selected" : ""; ?>>Barangay Council Resolutions</option>
                    <option value="Barangay Ordinances" <?php echo $type_of_records === "Barangay Ordinances" ? "selected" : ""; ?>>Barangay Ordinances</option>
                    <option value="Barangay Development Plans (BDP)" <?php echo $type_of_records === "Barangay Development Plans (BDP)" ? "selected" : ""; ?>>Barangay Development Plans (BDP)</option>
                    <option value="Annual Investment Plans (AIP)" <?php echo $type_of_records === "Annual Investment Plans (AIP)" ? "selected" : ""; ?>>Annual Investment Plans (AIP)</option>
                    <option value="Annual Budget and Financial Reports" <?php echo $type_of_records === "Annual Budget and Financial Reports" ? "selected" : ""; ?>>Annual Budget and Financial Reports</option>
                    <option value="Barangay Session Minutes" <?php echo $type_of_records === "Barangay Session Minutes" ? "selected" : ""; ?>>Barangay Session Minutes</option>
                    <option value="Inventory of Barangay Properties and Equipment" <?php echo $type_of_records === "Inventory of Barangay Properties and Equipment" ? "selected" : ""; ?>>Inventory of Barangay Properties and Equipment</option>
                    <option value="Barangay Disaster Risk Reduction and Management Plan (BDRRMP)" <?php echo $type_of_records === "Barangay Disaster Risk Reduction and Management Plan (BDRRMP)" ? "selected" : ""; ?>>Barangay Disaster Risk Reduction and Management Plan (BDRRMP)</option>
                </select>
            </div>

            <div class="mb-4">
                <label for="file" class="block text-gray-700 font-bold mb-2">Upload File:</label>
                <input type="file" id="file" name="file" class="w-full border border-gray-300 p-2 rounded-lg">
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600">Update</button>
            </div>
        </form>
    </div>

    <script>
        // Toggle profile dropdown in sidebar
        function toggleDropdown() {
            var dd = document.getElementById('profileDropdown');
            if (!dd) return;
            dd.classList.toggle('show');
        }

        // Toggle contact info in footer
        function toggleContactInfo(e) {
            if (e) e.preventDefault();
            var info = document.getElementById('contactInfo');
            if (!info) return;
            info.style.display = (info.style.display === 'none' || info.style.display === '') ? 'block' : 'none';
        }
    </script>
</body>
</html>