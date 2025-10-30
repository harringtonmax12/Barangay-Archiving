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

// Handle form submission
$researchers_name = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST["title"];
    $date_started = $_POST["date_started"];
    $date_finished = $_POST["date_finished"];
    // Combine all researcher names into a single string, comma-separated
    if (isset($_POST['researchers_name']) && is_array($_POST['researchers_name'])) {
        $researchers_name = implode(", ", array_map('trim', $_POST['researchers_name']));
    } else {
        $researchers_name = isset($_POST['researchers_name']) ? trim($_POST['researchers_name']) : "";
    }
    $course = $_POST["course"];
    $abstract = isset($_POST["abstract"]) ? $_POST["abstract"] : "";
    $uploaded_by = $_SESSION["user_id"];

    $file = $_FILES["file"]["name"];
    $cover = $_FILES["cover"]["name"];
    $file_tmp = $_FILES["file"]["tmp_name"];
    $cover_tmp = $_FILES["cover"]["tmp_name"];

    if (!is_dir("uploads/files")) mkdir("uploads/files", 0777, true);
    if (!is_dir("uploads/covers")) mkdir("uploads/covers", 0777, true);

    $file_path = "uploads/files/" . basename($file);
    $cover_path = "uploads/covers/" . basename($cover);

    if (move_uploaded_file($file_tmp, $file_path) && move_uploaded_file($cover_tmp, $cover_path)) {
        $query = "INSERT INTO manuscripts 
                 (title, date_started, date_finished, researchers_name, course, abstract, file_path, cover_photo, uploaded_by) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        // Correct bind_param: 5 strings before abstract, then abstract, then 3 strings, then int
        $stmt->bind_param("ssssssssi", $title, $date_started, $date_finished, $researchers_name, $course, $abstract, $file_path, $cover_path, $uploaded_by);
        if ($stmt->execute()) {
            $success = "Manuscript uploaded successfully!";
            $new_manuscript_id = $conn->insert_id;
        } else {
            $error = "Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Failed to upload files. Please check folder permissions.";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Upload Record | Baranggay Doña Concha Archiving System</title>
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
        <h1 class="text-2xl font-bold mb-6">Upload Record</h1>
        <a href="dashboard.php" class="text-blue-500 hover:underline mb-6 inline-block">&larr; Back to Dashboard</a>
        <form action="submit_record.php" method="POST" enctype="multipart/form-data" class="bg-white p-6 rounded-lg shadow-md">
            <div class="mb-4">
                <label for="file_name" class="block text-gray-700 font-bold mb-2">File Name:</label>
                <input type="text" id="file_name" name="file_name" class="w-full border border-gray-300 p-2 rounded-lg" required>
            </div>

            <div class="mb-4">
                <label for="date_uploaded" class="block text-gray-700 font-bold mb-2">Date Uploaded:</label>
                <input type="datetime-local" id="date_uploaded" name="date_uploaded" class="w-full border border-gray-300 p-2 rounded-lg" required>
            </div>

            <div class="mb-4">
                <label for="uploaded_by" class="block text-gray-700 font-bold mb-2">Uploaded By:</label>
                <input type="text" id="uploaded_by" name="uploaded_by" class="w-full border border-gray-300 p-2 rounded-lg" value="<?php echo $first_name . ' ' . $last_name; ?>" readonly>
            </div>

            <div class="mb-4">
                <label for="typeOf_records" class="block text-gray-700 font-bold mb-2">Type of Records:</label>
                <select id="typeOf_records" name="typeOf_records" class="w-full border border-gray-300 p-2 rounded-lg" required>
                    <option value="">Select a type</option>
                    <option value="Barangay Council Resolutions">Barangay Council Resolutions</option>
                    <option value="Barangay Ordinances">Barangay Ordinances</option>
                    <option value="Barangay Development Plans (BDP)">Barangay Development Plans (BDP)</option>
                    <option value="Annual Investment Plans (AIP)">Annual Investment Plans (AIP)</option>
                    <option value="Annual Budget and Financial Reports">Annual Budget and Financial Reports</option>
                    <option value="Barangay Session Minutes">Barangay Session Minutes</option>
                    <option value="Inventory of Barangay Properties and Equipment">Inventory of Barangay Properties and Equipment</option>
                    <option value="Barangay Disaster Risk Reduction and Management Plan (BDRRMP)">Barangay Disaster Risk Reduction and Management Plan (BDRRMP)</option>
                </select>
            </div>

            <div class="mb-4">
                <label for="file" class="block text-gray-700 font-bold mb-2">Upload File:</label>
                <input type="file" id="file" name="file" class="w-full border border-gray-300 p-2 rounded-lg" required>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600">Submit</button>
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
