<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isAdminLoggedIn()) {
    header('Location: index.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get user ID
$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($userId === 0) {
    header('Location: dashboard.php');
    exit();
}

// Get unique departments for dropdown
$departmentsQuery = "SELECT DISTINCT department FROM users ORDER BY department";
$departmentsStmt = $conn->prepare($departmentsQuery);
$departmentsStmt->execute();
$result = $departmentsStmt->get_result();
$departments = $result->fetch_all(MYSQLI_ASSOC);

// Get user details
$userQuery = "SELECT * FROM users WHERE id = ?";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param('i', $userId);
$userStmt->execute();
$result = $userStmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $matricNumber = trim($_POST['matric_number']);
    $fullName = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $department = trim($_POST['department']);
    $level = trim($_POST['level']);

    // Validation
    if (empty($matricNumber) || empty($fullName) || empty($email) || empty($department) || empty($level)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } else {
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $messageType = 'error';
        } else {
            // Check if matric number or email already exists for other users
            $checkQuery = "SELECT id FROM users WHERE (matric_number = ? OR email = ?) AND id != ?";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->bind_param('ssi', $matricNumber, $email, $userId);
            $checkStmt->execute();
            $result = $checkStmt->get_result();

            if ($result->num_rows > 0) {
                $message = 'Matric number or email already exists for another user. Please use different values.';
                $messageType = 'error';
            } else {
                // Update user with or without password
                if (!empty($password)) {
                    $updateQuery = "UPDATE users SET matric_number = ?, full_name = ?, email = ?, password = ?, department = ?, level = ? WHERE id = ?";
                    $updateStmt = $conn->prepare($updateQuery);
                    $updateStmt->bind_param('ssssssi', $matricNumber, $fullName, $email, $password, $department, $level, $userId);
                } else {
                    $updateQuery = "UPDATE users SET matric_number = ?, full_name = ?, email = ?, department = ?, level = ? WHERE id = ?";
                    $updateStmt = $conn->prepare($updateQuery);
                    $updateStmt->bind_param('sssssi', $matricNumber, $fullName, $email, $department, $level, $userId);
                }

                if ($updateStmt->execute()) {
                    $message = 'User updated successfully!';
                    $messageType = 'success';

                    // Refresh user data
                    $userStmt->execute();
                    $result = $userStmt->get_result();
                    $user = $result->fetch_assoc();
                } else {
                    $message = 'Error updating user: ' . $conn->error;
                    $messageType = 'error';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - E-Voting System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-user-edit text-2xl text-blue-600"></i>
                    <h1 class="text-xl font-bold text-gray-800">Edit User</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-gray-600 hover:text-gray-800">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                    <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <?php if (!empty($message)): ?>
                <div class="mb-6 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?>">
                    <div class="flex items-center">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> mr-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-user-edit mr-3 text-blue-600"></i>Edit User
                </h2>

                <form method="POST" action="">
                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <label for="matric_number" class="block text-sm font-medium text-gray-700 mb-2">
                                Matric Number <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="matric_number" name="matric_number" required
                                   value="<?php echo htmlspecialchars($user['matric_number']); ?>"
                                   placeholder="e.g., CSC/2020/001"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <div>
                            <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2">
                                Full Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="full_name" name="full_name" required
                                   value="<?php echo htmlspecialchars($user['full_name']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                Email Address <span class="text-red-500">*</span>
                            </label>
                            <input type="email" id="email" name="email" required
                                   value="<?php echo htmlspecialchars($user['email']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                Password <span class="text-gray-500 text-xs">(leave blank to keep current)</span>
                            </label>
                            <input type="password" id="password" name="password"
                                   placeholder="Enter new password or leave blank"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <div>
                            <label for="department" class="block text-sm font-medium text-gray-700 mb-2">
                                Department <span class="text-red-500">*</span>
                            </label>
                            <select id="department" name="department" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept['department']); ?>"
                                            <?php echo ($user['department'] == $dept['department']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['department']); ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="Computer Science" <?php echo ($user['department'] == 'Computer Science') ? 'selected' : ''; ?>>Computer Science</option>
                                <option value="Engineering" <?php echo ($user['department'] == 'Engineering') ? 'selected' : ''; ?>>Engineering</option>
                                <option value="Medicine" <?php echo ($user['department'] == 'Medicine') ? 'selected' : ''; ?>>Medicine</option>
                                <option value="Law" <?php echo ($user['department'] == 'Law') ? 'selected' : ''; ?>>Law</option>
                                <option value="Business Administration" <?php echo ($user['department'] == 'Business Administration') ? 'selected' : ''; ?>>Business Administration</option>
                                <option value="Arts" <?php echo ($user['department'] == 'Arts') ? 'selected' : ''; ?>>Arts</option>
                            </select>
                        </div>

                        <div>
                            <label for="level" class="block text-sm font-medium text-gray-700 mb-2">
                                Level <span class="text-red-500">*</span>
                            </label>
                            <select id="level" name="level" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Level</option>
                                <option value="100" <?php echo ($user['level'] == '100') ? 'selected' : ''; ?>>100 Level</option>
                                <option value="200" <?php echo ($user['level'] == '200') ? 'selected' : ''; ?>>200 Level</option>
                                <option value="300" <?php echo ($user['level'] == '300') ? 'selected' : ''; ?>>300 Level</option>
                                <option value="400" <?php echo ($user['level'] == '400') ? 'selected' : ''; ?>>400 Level</option>
                                <option value="500" <?php echo ($user['level'] == '500') ? 'selected' : ''; ?>>500 Level</option>
                                <option value="600" <?php echo ($user['level'] == '600') ? 'selected' : ''; ?>>600 Level</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="flex items-center">
                                    <i class="fas fa-vote-yea text-blue-600 mr-2"></i>
                                    <p class="text-blue-800 text-sm">
                                        <strong>Voting Status:</strong>
                                    </p>
                                </div>
                                <div class="ml-6 mt-2 space-y-1">
                                    <p class="text-blue-700 text-sm">
                                        SUG: <?php echo $user['has_voted_sug'] ? '<span class="font-medium text-green-600">Voted</span>' : '<span class="font-medium text-gray-600">Not Voted</span>'; ?>
                                    </p>
                                    <p class="text-blue-700 text-sm">
                                        Departmental: <?php echo $user['has_voted_departmental'] ? '<span class="font-medium text-green-600">Voted</span>' : '<span class="font-medium text-gray-600">Not Voted</span>'; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end space-x-4">
                        <a href="dashboard.php"
                           class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition duration-200">
                            Cancel
                        </a>
                        <button type="submit"
                                class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                            <i class="fas fa-save mr-2"></i>Update User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
