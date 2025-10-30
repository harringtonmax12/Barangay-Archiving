<?php
session_start();
include "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

// Fetch user details
$user_id = $_SESSION["user_id"];
$query = "SELECT first_name, last_name, role, image FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("SQL prepare failed: " . $conn->error);
}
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

// Fetch data for graphs
$total_records_query = "SELECT COUNT(*) as total FROM records";
$total_records_result = $conn->query($total_records_query);
$total_records = $total_records_result->fetch_assoc()['total'];

$records_by_type_query = "SELECT type_of_records, COUNT(*) as count FROM records GROUP BY type_of_records";
$records_by_type_result = $conn->query($records_by_type_query);
$records_by_type = [];
while ($row = $records_by_type_result->fetch_assoc()) {
    $records_by_type[$row['type_of_records']] = $row['count'];
}

$monthly_uploads_query = "SELECT MONTH(date_uploaded) as month, COUNT(*) as count FROM records WHERE YEAR(date_uploaded) = YEAR(CURDATE()) GROUP BY MONTH(date_uploaded)";
$monthly_uploads_result = $conn->query($monthly_uploads_query);
$monthly_uploads = array_fill(1, 12, 0);
while ($row = $monthly_uploads_result->fetch_assoc()) {
    $monthly_uploads[(int)$row['month']] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Dashboard | Baranggay Doña Concha Archiving System</title>
    <style>
        /* Sidebar */
        .sidebar {
            width: 250px;
            height: calc(100vh - 60px);
            position: fixed;
            top: 60px;
            left: 0;
            color: white;
            padding: 20px;
            transform: translateX(-100%);
            transition: transform 0.3s ease;
            z-index: 1100;
        }
        .sidebar.show {
            transform: translateX(0);
        }
        .sidebar a {
            display: flex;
            align-items: center;
            color: white;
            padding: 12px;
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s;
        }
        .sidebar a:hover {
            background: #1e3a8a; /* Tailwind blue-800 */
        }

        /* Active Link */
        .sidebar a.active {
            background-color: #1e40af; /* Tailwind blue-900 */
            font-weight: bold;
        }

        /* Profile Dropdown */
        .dropdown {
            max-height: 0;
            overflow: hidden;
            flex-direction: column;
            background: #1e3a8a; /* Tailwind blue-800 */
            border-radius: 6px;
            margin-top: 8px;
            width: 100%;
            opacity: 0;
            transform: translateY(-20px) scale(0.98);
            transition: max-height 0.35s cubic-bezier(.4,0,.2,1), opacity 0.3s cubic-bezier(.4,0,.2,1), transform 0.3s cubic-bezier(.4,0,.2,1);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            pointer-events: none;
        }
        .dropdown.show {
            max-height: 200px;
            opacity: 1;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }
        .dropdown a {
            padding: 10px;
            text-align: center;
            font-size: 0.9rem;
            transition: background 0.3s ease;
        }
        .dropdown a:hover {
            background: #1e40af; /* Tailwind blue-900 */
        }

        /* Navbar */
        .navbar {
            width: 100%;
            background: #2E7D32;
            color: white;
            display: flex;
            align-items: center;
            padding: 10px 20px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1200;
        }
        .navbar-title {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            font-size: 0.875rem;
            font-weight: bold;
            white-space: nowrap;
        }

        /* Mobile-specific adjustments */
        @media (max-width: 768px) {
            .navbar-title {
                display: none; /* Ensure navbar text is hidden on mobile */
            }

            .navbar button {
                position: absolute;
                left: 10px; /* Properly align hamburger icon */
                font-size: 1.5rem; /* Adjust size */
                padding: 0.5rem; /* Add padding */
            }
        }

        /* Remove navbar text for mobile view */
        @media (max-width: 768px) {
            .navbar-title {
                display: none; /* Hide text on mobile */
            }

            .navbar button {
                position: absolute;
                left: 10px; /* Align hamburger icon */
                font-size: 1.5rem; /* Adjust size */
                padding: 0.5rem; /* Add padding for better touch targets */
            }

            .content {
                padding: 20px; /* Add padding for mobile */
            }

            .graphs-container {
                grid-template-columns: 1fr; /* Single column layout for graphs */
                gap: 16px; /* Reduce gap between graphs */
            }

            .graph-card {
                padding: 16px; /* Adjust padding */
            }

            h1 {
                font-size: 1.5rem; /* Adjust heading size */
            }

            h2 {
                font-size: 1.25rem; /* Adjust subheading size */
            }
        }

        /* Main Content */
        .content {
            margin-left: 0;
            padding: 100px 20px;
            transition: margin-left 0.3s ease;
        }
        .content.shift {
            margin-left: 250px;
        }

        /* Header & Buttons Alignment */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-container h2 {
            margin: 0;
        }

        .main-buttons {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .main-buttons a {
            background: #2E7D32;
            color: white;
            padding: 15px 35px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
        }
        .main-buttons a:hover {
            background: #1B5E20;
        }

        /* Floating Action Buttons */
        .fab-container {
            position: fixed;
            bottom: 32px;
            right: 32px;
            display: flex;
            flex-direction: column;
            gap: 18px;
            z-index: 2000;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s;
        }

        .fab-container.show {
            opacity: 1;
            pointer-events: auto;
        }

        .fab-btn {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #2E7D32;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.18);
            border: none;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }

        .fab-btn:hover {
            background: #1B5E20;
            transform: scale(1.08);
        }

        .fab-label {
            position: absolute;
            right: 70px;
            background: #333;
            color: #fff;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 0.95rem;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s;
        }

        .fab-btn:hover + .fab-label,
        .fab-btn:focus + .fab-label {
            opacity: 1;
        }

        /* Graphs Container */
        .graphs-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 24px;
            margin-top: 32px;
        }

        @media (min-width: 768px) {
            .graphs-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1024px) {
            .graphs-container {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Individual Graph */
        .graph-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
        }

        .graph-card h2 {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 16px;
        }

        /* Chart.js specific styles */
        #totalRecordsChart, #recordsByTypeChart, #monthlyUploadsChart {
            max-height: 400px;
        }
    </style>
</head>
<body class="bg-gray-100">

    <!-- Sidebar -->
    <div id="sidebar" class="sidebar bg-gradient-to-b from-blue-800 to-blue-900">
        <!-- Profile Section -->
        <div class="flex flex-col items-center mb-6">
            <a href="view_profile.php" title="Click to view profile">
                <img src="uploads/profile/<?php echo htmlspecialchars($profile_picture); ?>" 
                     alt="Profile" 
                     class="h-16 w-16 rounded-full border-2 border-white mb-2 object-cover">
            </a>

            <p class="text-lg font-bold">
                <?php echo $first_name . " " . $last_name; ?>
            </p>
            <p class="text-sm opacity-80"><?php echo ucfirst($role); ?></p>
        </div>

        <!-- Menu -->
        <a href="dashboard.php" class="active">📊<span> Dashboard</span></a>
        <a href="records.php">📁<span> Records</span></a>
        <a href="upload.php">📝<span> Upload Documents</span></a>
        <a href="logout.php">🚪<span> Logout</span></a>

        <!-- Footer Section -->
        <div class="footer mt-auto">
            <a href="#" id="contactUsLink" onclick="toggleContactInfo(event)">📞 <span> Contact Us</span></a>
            <div id="contactInfo" style="display:none; margin-top:8px; color:#fff; background:#1e3a8a; border-radius:6px; padding:6px 10px; font-size:0.80rem; line-height:1.2; word-break:break-all;">
                <div>developerOfThisSystem@gmail.com</div>
                <div>+63987654321</div>
            </div>
        </div>
    </div>

    <!-- Navbar -->
    <div class="w-full bg-gradient-to-r from-blue-800 to-blue-900 py-4 text-white fixed top-0">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-center relative">
                <!-- Hamburger button -->
                <button onclick="toggleSidebar()" class="absolute left-0 text-3xl px-4 py-2 focus:outline-none" aria-label="Open sidebar">&#9776;</button>
                <span class="font-bold text-xl">Baranggay Doña Concha Archiving System</span>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div id="content" class="content">
        <h1 class="text-2xl font-bold mb-6">Dashboard Overview</h1>

        <div class="graphs-container">
            <!-- Graph 1: Total Records -->
            <div class="graph-card">
                <h2 class="text-lg font-bold mb-4">Total Records</h2>
                <canvas id="totalRecordsChart"></canvas>
            </div>

            <!-- Graph 2: Records by Type -->
            <div class="graph-card">
                <h2 class="text-lg font-bold mb-4">Records by Type</h2>
                <canvas id="recordsByTypeChart"></canvas>
            </div>

            <!-- Graph 3: Monthly Uploads -->
            <div class="graph-card">
                <h2 class="text-lg font-bold mb-4">Monthly Uploads</h2>
                <canvas id="monthlyUploadsChart"></canvas>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Data for Total Records
        const totalRecordsCtx = document.getElementById('totalRecordsChart').getContext('2d');
        new Chart(totalRecordsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Uploaded'],
                datasets: [{
                    data: [<?php echo $total_records; ?>],
                    backgroundColor: ['#4CAF50']
                }]
            }
        });

        // Data for Records by Type
        const recordsByTypeCtx = document.getElementById('recordsByTypeChart').getContext('2d');
        new Chart(recordsByTypeCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_keys($records_by_type)); ?>,
                datasets: [{
                    label: 'Records',
                    data: <?php echo json_encode(array_values($records_by_type)); ?>,
                    backgroundColor: ['#2196F3', '#FF5722', '#9C27B0', '#3F51B5', '#FFC107', '#4CAF50', '#E91E63', '#00BCD4']
                }]
            }
        });

        // Data for Monthly Uploads
        const monthlyUploadsCtx = document.getElementById('monthlyUploadsChart').getContext('2d');
        new Chart(monthlyUploadsCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Uploads',
                    data: <?php echo json_encode(array_values($monthly_uploads)); ?>,
                    borderColor: '#4CAF50',
                    fill: false
                }]
            }
        });

        // Function to toggle the sidebar visibility
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const content = document.getElementById('content');

            if (sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
                content.classList.remove('shift');
            } else {
                sidebar.classList.add('show');
                content.classList.add('shift');
            }
        }

        // Function to toggle contact information visibility
        function toggleContactInfo(event) {
            event.preventDefault();
            const contactInfo = document.getElementById('contactInfo');
            contactInfo.style.display = contactInfo.style.display === 'none' || contactInfo.style.display === '' ? 'block' : 'none';
        }
    </script>
</body>
</html>
