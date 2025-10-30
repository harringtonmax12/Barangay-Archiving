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
            font-size: 1.5rem;
            font-weight: bold;
            white-space: nowrap;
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
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Barangay Council Resolutions -->
            <a href="viewRecords.php?type=Barangay%20Council%20Resolutions" class="bg-blue-300 text-black p-6 rounded-lg shadow-lg hover:bg-blue-400 transition">
                <h3 class="text-lg font-bold">Barangay Council Resolutions</h3>
            </a>

            <!-- Barangay Ordinances -->
            <a href="viewRecords.php?type=Barangay%20Ordinances" class="bg-blue-300 text-black p-6 rounded-lg shadow-lg hover:bg-blue-400 transition">
                <h3 class="text-lg font-bold">Barangay Ordinances</h3>
            </a>

            <!-- Barangay Development Plans (BDP) -->
            <a href="viewRecords.php?type=Barangay%20Development%20Plans%20(BDP)" class="bg-blue-300 text-black p-6 rounded-lg shadow-lg hover:bg-blue-400 transition">
                <h3 class="text-lg font-bold">Barangay Development Plans (BDP)</h3>
            </a>

            <!-- Annual Investment Plans (AIP) -->
            <a href="viewRecords.php?type=Annual%20Investment%20Plans%20(AIP)" class="bg-blue-300 text-black p-6 rounded-lg shadow-lg hover:bg-blue-400 transition">
                <h3 class="text-lg font-bold">Annual Investment Plans (AIP)</h3>
            </a>

            <!-- Annual Budget and Financial Reports -->
            <a href="viewRecords.php?type=Annual%20Budget%20and%20Financial%20Reports" class="bg-blue-300 text-black p-6 rounded-lg shadow-lg hover:bg-blue-400 transition">
                <h3 class="text-lg font-bold">Annual Budget and Financial Reports</h3>
            </a>

            <!-- Barangay Session Minutes -->
            <a href="viewRecords.php?type=Barangay%20Session%20Minutes" class="bg-blue-300 text-black p-6 rounded-lg shadow-lg hover:bg-blue-400 transition">
                <h3 class="text-lg font-bold">Barangay Session Minutes</h3>
            </a>

            <!-- Inventory of Barangay Properties and Equipment -->
            <a href="viewRecords.php?type=Inventory%20of%20Barangay%20Properties%20and%20Equipment" class="bg-blue-300 text-black p-6 rounded-lg shadow-lg hover:bg-blue-400 transition">
                <h3 class="text-lg font-bold">Inventory of Barangay Properties and Equipment</h3>
            </a>

            <!-- Barangay Disaster Risk Reduction and Management Plan (BDRRMP) -->
            <a href="viewRecords.php?type=Barangay%20Disaster%20Risk%20Reduction%20and%20Management%20Plan%20(BDRRMP)" class="bg-blue-300 text-black p-6 rounded-lg shadow-lg hover:bg-blue-400 transition">
                <h3 class="text-lg font-bold">Barangay Disaster Risk Reduction and Management Plan (BDRRMP)</h3>
            </a>
        </div>
    </div>

    <script>
        // Toggle sidebar visibility
        function toggleSidebar() {
            console.log('toggleSidebar called');
            var sidebar = document.getElementById('sidebar');
            var content = document.getElementById('content');
            var btn = document.querySelector('button[aria-label="Open sidebar"]');
            if (!sidebar) return;
            sidebar.classList.toggle('show');
            // optional: shift content when sidebar open
            if (content) content.classList.toggle('shift');
            if (btn) {
                var expanded = sidebar.classList.contains('show');
                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            }
        }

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
