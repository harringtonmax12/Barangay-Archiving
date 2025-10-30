<?php
require 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and validate required inputs
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password_raw = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    $allowed_roles = ["SK Officials", "Barangay Officials"];
    $errors = [];

    if ($first_name === '') $errors[] = 'First Name is required.';
    if ($last_name === '') $errors[] = 'Second Name is required.';
    if ($username === '') $errors[] = 'Username is required.';
    if ($password_raw === '') $errors[] = 'Password is required.';
    if (!in_array($role, $allowed_roles)) $errors[] = 'Please select a valid role.';

    if (empty($errors)) {
    // Check that user is authorized to register (must exist in authorized_admin)
    $authCheck = $conn->prepare("SELECT id FROM authorized_admin WHERE first_name = ? AND last_name = ? LIMIT 1");
    if (!$authCheck) {
      die('Prepare failed: ' . $conn->error);
    }
    $authCheck->bind_param('ss', $first_name, $last_name);
    $authCheck->execute();
    $authRes = $authCheck->get_result();
    if (!($authRes && $authRes->num_rows > 0)) {
      $errors[] = 'You are not authorized to register. Please contact the system administrator.';
    }
    $authCheck->close();

    // Check username uniqueness
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        if (!$check) {
            die('Prepare failed: ' . $conn->error);
        }
        $check->bind_param('s', $username);
        $check->execute();
        $res = $check->get_result();
        if ($res && $res->num_rows > 0) {
            $errors[] = 'Username already taken. Please choose another.';
        }
        $check->close();
    }

    // Handle profile picture upload
    $image_filename = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == UPLOAD_ERR_OK) {
        $targetDir = "uploads/profile/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $fileName = time() . '_' . basename($_FILES['profile_picture']['name']);
        $targetFile = $targetDir . $fileName;
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $targetFile)) {
            $image_filename = $fileName;
        } else {
            $errors[] = 'Failed to upload profile picture.';
        }
    }

    if (empty($errors)) {
        // Hash the password securely
        $password_hashed = password_hash($password_raw, PASSWORD_DEFAULT);

        // Insert into users (save image filename)
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, username, password, role, image) VALUES (?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            die('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param('ssssss', $first_name, $last_name, $username, $password_hashed, $role, $image_filename);

        if ($stmt->execute()) {
            echo "<script>alert('Registration successful! Please login.'); window.location='index.php';</script>";
            $stmt->close();
            exit();
        } else {
            $errors[] = 'Registration failed: ' . $stmt->error;
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
  <div class="bg-white p-8 rounded-2xl shadow-lg w-96">
    <h2 class="text-xl font-bold mb-6 text-center">Register</h2>

    <?php if (!empty($errors) && is_array($errors)): ?>
      <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
        <ul class="list-disc list-inside text-sm">
          <?php foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>'; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form action="register.php" method="POST" class="space-y-4" enctype="multipart/form-data">
      <div>
        <label class="block text-sm font-medium text-gray-700">First Name</label>
        <input type="text" name="first_name" value="<?php echo htmlspecialchars($first_name ?? ''); ?>" required class="w-full p-2 border rounded mt-1 focus:outline-none focus:ring-2 focus:ring-green-600">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">Second Name</label>
        <input type="text" name="last_name" value="<?php echo htmlspecialchars($last_name ?? ''); ?>" required class="w-full p-2 border rounded mt-1 focus:outline-none focus:ring-2 focus:ring-green-600">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">Username</label>
        <input type="text" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" required class="w-full p-2 border rounded mt-1 focus:outline-none focus:ring-2 focus:ring-green-600">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">Password</label>
        <input type="password" name="password" required class="w-full p-2 border rounded mt-1 focus:outline-none focus:ring-2 focus:ring-green-600">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">Role</label>
        <select name="role" required class="w-full p-2 border rounded mt-1 focus:outline-none focus:ring-2 focus:ring-green-600">
          <option value="">-- Select role --</option>
          <option value="SK Officials" <?php if (($role ?? '') === 'SK Officials') echo 'selected'; ?>>SK Officials</option>
          <option value="Barangay Officials" <?php if (($role ?? '') === 'Barangay Officials') echo 'selected'; ?>>Barangay Officials</option>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">Profile Picture</label>
        <input type="file" name="profile_picture" accept="image/*" class="w-full p-2 border rounded mt-1">
      </div>
      <button type="submit" class="w-full bg-gradient-to-r from-blue-800 to-blue-900 text-white py-2 rounded mt-2 hover:from-blue-900 hover:to-blue-900 transition">Register</button>
    </form>

  <p class="text-center text-sm text-gray-600 mt-4">Already have an account? <a href="index.php" class="text-blue-600 font-semibold hover:underline">Login</a></p>
  </div>
</body>
</html>

