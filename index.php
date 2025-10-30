<?php
session_start();
include "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login_input = trim($_POST["login_input"]);
    $password = $_POST["password"];

    // Allow login either by username (string) or by numeric id
    if ($login_input === '') {
        $error = "Please enter your username or ID.";
    } else {
        if (ctype_digit($login_input)) {
            // numeric login -> match against `id`
            $query = "SELECT * FROM users WHERE id = ? LIMIT 1";
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                die("SQL prepare failed: " . $conn->error);
            }
            $id_val = (int)$login_input;
            $stmt->bind_param("i", $id_val);
        } else {
            // non-numeric -> match username
            $query = "SELECT * FROM users WHERE username = ? LIMIT 1";
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                die("SQL prepare failed: " . $conn->error);
            }
            $stmt->bind_param("s", $login_input);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Make sure the password column exists in DB and verify
            if (isset($user["password"]) && password_verify($password, $user["password"])) {
                // store session (use column names matching DB: id and image)
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["name"] = trim($user["first_name"] . " " . $user["last_name"]);
                $_SESSION["username"] = $user["username"] ?? '';
                $_SESSION["role"] = $user["role"] ?? '';
                $_SESSION["profile_picture"] = $user["image"] ?? null;

                // redirect based on role
                if (isset($user["role"]) && $user["role"] === "admin") {
                    header("Location: dashboard.php");
                    exit();
                } elseif (isset($user["role"]) && $user["role"] === "researcher") {
                    header("Location: researcherDashboard.php");
                    exit();
                } else {
                    header("Location: dashboard.php");
                    exit();
                }
            } else {
                $error = "Invalid Username/ID or Password!";
            }
        } else {
            $error = "Invalid Username/ID or Password!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <script src="https://cdn.tailwindcss.com"></script>
  <title>Login | Research Repository System</title>
</head>
<body class="bg-gray-100 flex flex-col items-center justify-center min-h-screen">

        <!-- Navbar -->
    <div class="w-full bg-gradient-to-r from-blue-800 to-blue-900 py-4 text-white fixed top-0">
                <div class="container mx-auto px-4">
                    <div class="flex items-center justify-between">
                        <!-- Left: two logos (larger) -->
                        <div class="flex items-center gap-3">
                            <img src="images/dc.png" alt="DC Logo" class="h-20">
                            <img src="images/sk.png" alt="SK Logo" class="h-20">
                        </div>

                        <!-- Center: title (normal size) -->
                        <div class="flex-1 text-center">
                            <span class="font-bold text-xl">Baranggay Doña Concha Archiving System</span>
                        </div>

                        <!-- Right: empty placeholder to keep title centered -->
                        <div class="w-32"></div>
                    </div>
                </div>
        </div>

  <!-- Login Box -->
  <div class="bg-white shadow-lg rounded-lg p-8 w-96 mt-20 border border-gray-300">
      <div class="flex flex-col items-center">
          <img src="images/user.png" alt="User Icon" class="h-10 w-16 mb-3">
          <h2 class="text-gray-700 font-bold text-xl">Login</h2>
      </div>

      <!-- Error Message -->
      <?php if (!empty($error)) echo "<p class='text-red-500 text-sm mt-2 text-center'>$error</p>"; ?>

      <!-- Login Form -->
      <form action="" method="POST" class="mt-4">
          <label class="block text-sm font-medium text-gray-700">USERNAME or ID NUMBER:</label>
          <input type="text" name="login_input" required 
              class="w-full p-2 border rounded mt-1 focus:outline-none focus:ring-2 focus:ring-green-600">

          <label class="block mt-4 text-sm font-medium text-gray-700">PASSWORD:</label>
          <input type="password" name="password" required 
              class="w-full p-2 border rounded mt-1 focus:outline-none focus:ring-2 focus:ring-green-600">

          <button type="submit" class="w-full bg-gradient-to-r from-blue-800 to-blue-900 text-white py-2 rounded mt-4 hover:from-blue-900 hover:to-blue-900 transition">
              LOGIN
          </button>
      </form>

      <!-- Register Link -->
      <p class="text-center text-sm text-gray-600 mt-4">
          Don't have an account? <a href="register.php" class="text-blue-600 font-semibold hover:underline">Register</a>
      </p>
  </div>

</body>
</html>
