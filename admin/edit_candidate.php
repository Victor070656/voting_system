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

// Get candidate ID
$candidateId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($candidateId === 0) {
    header('Location: dashboard.php');
    exit();
}

// Get election types for dropdown
$electionTypesQuery = "SELECT * FROM election_types WHERE is_active = 1";
$electionTypesStmt = $conn->prepare($electionTypesQuery);
$electionTypesStmt->execute();
$result = $electionTypesStmt->get_result();
$electionTypes = $result->fetch_all(MYSQLI_ASSOC);

// Get unique departments for dropdown
$departmentsQuery = "SELECT DISTINCT department FROM users ORDER BY department";
$departmentsStmt = $conn->prepare($departmentsQuery);
$departmentsStmt->execute();
$result = $departmentsStmt->get_result();
$departments = $result->fetch_all(MYSQLI_ASSOC);

// Get candidate details
$candidateQuery = "SELECT * FROM candidates WHERE id = ?";
$candidateStmt = $conn->prepare($candidateQuery);
$candidateStmt->bind_param('i', $candidateId);
$candidateStmt->execute();
$result = $candidateStmt->get_result();
$candidate = $result->fetch_assoc();

if (!$candidate) {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullName = trim($_POST['full_name']);
    $position = trim($_POST['position']);
    $electionTypeId = intval($_POST['election_type_id']);
    $department = trim($_POST['department']);
    $manifesto = trim($_POST['manifesto']);

    // Validation
    if (empty($fullName) || empty($position) || empty($electionTypeId) || empty($manifesto)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } else {
        // Check if election type is departmental and department is required
        $electionTypeQuery = "SELECT name FROM election_types WHERE id = ?";
        $electionTypeStmt = $conn->prepare($electionTypeQuery);
        $electionTypeStmt->bind_param('i', $electionTypeId);
        $electionTypeStmt->execute();
        $result = $electionTypeStmt->get_result();
        $electionTypeData = $result->fetch_assoc();

        if ($electionTypeData['name'] === 'Departmental' && empty($department)) {
            $message = 'Department is required for departmental elections.';
            $messageType = 'error';
        } else {
            // Set department to NULL for SUG elections
            if ($electionTypeData['name'] === 'SUG') {
                $department = null;
            }

            // Update candidate
            $updateQuery = "UPDATE candidates SET full_name = ?, position = ?, election_type_id = ?, department = ?, manifesto = ? WHERE id = ?";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bind_param('ssissi', $fullName, $position, $electionTypeId, $department, $manifesto, $candidateId);

            if ($updateStmt->execute()) {
                $message = 'Candidate updated successfully!';
                $messageType = 'success';

                // Refresh candidate data
                $candidateStmt->execute();
                $result = $candidateStmt->get_result();
                $candidate = $result->fetch_assoc();
            } else {
                $message = 'Error updating candidate: ' . $conn->error;
                $messageType = 'error';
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
    <title>Edit Candidate - E-Voting System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-user-edit text-2xl text-purple-600"></i>
                    <h1 class="text-xl font-bold text-gray-800">Edit Candidate</h1>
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
                    <i class="fas fa-user-edit mr-3 text-purple-600"></i>Edit Candidate
                </h2>

                <form method="POST" action="">
                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2">
                                Full Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="full_name" name="full_name" required
                                   value="<?php echo htmlspecialchars($candidate['full_name']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        </div>

                        <div>
                            <label for="position" class="block text-sm font-medium text-gray-700 mb-2">
                                Position <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="position" name="position" required
                                   value="<?php echo htmlspecialchars($candidate['position']); ?>"
                                   placeholder="e.g., President, Vice President, Class Rep"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        </div>

                        <div>
                            <label for="election_type_id" class="block text-sm font-medium text-gray-700 mb-2">
                                Election Type <span class="text-red-500">*</span>
                            </label>
                            <select id="election_type_id" name="election_type_id" required onchange="toggleDepartmentField()"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                <option value="">Select Election Type</option>
                                <?php foreach ($electionTypes as $type): ?>
                                    <option value="<?php echo $type['id']; ?>"
                                            <?php echo ($candidate['election_type_id'] == $type['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="department_field">
                            <label for="department" class="block text-sm font-medium text-gray-700 mb-2">
                                Department <span id="dept_required" class="text-red-500" style="display: none;">*</span>
                            </label>
                            <select id="department" name="department"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept['department']); ?>"
                                            <?php echo ($candidate['department'] == $dept['department']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['department']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mt-6">
                        <label for="manifesto" class="block text-sm font-medium text-gray-700 mb-2">
                            Manifesto <span class="text-red-500">*</span>
                        </label>
                        <textarea id="manifesto" name="manifesto" rows="4" required
                                  placeholder="Enter candidate's manifesto or campaign message..."
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"><?php echo htmlspecialchars($candidate['manifesto']); ?></textarea>
                    </div>

                    <div class="mt-6 p-4 bg-purple-50 border border-purple-200 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <i class="fas fa-chart-bar text-purple-600 mr-2"></i>
                                <p class="text-purple-800 text-sm">
                                    <strong>Vote Count:</strong> <?php echo $candidate['vote_count']; ?> votes
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end space-x-4">
                        <a href="dashboard.php"
                           class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition duration-200">
                            Cancel
                        </a>
                        <button type="submit"
                                class="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition duration-200">
                            <i class="fas fa-save mr-2"></i>Update Candidate
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleDepartmentField() {
            const electionTypeSelect = document.getElementById('election_type_id');
            const departmentField = document.getElementById('department_field');
            const departmentSelect = document.getElementById('department');
            const deptRequired = document.getElementById('dept_required');

            const selectedOption = electionTypeSelect.options[electionTypeSelect.selectedIndex];
            const electionTypeName = selectedOption.text;

            if (electionTypeName === 'Departmental') {
                departmentSelect.required = true;
                deptRequired.style.display = 'inline';
            } else {
                departmentSelect.required = false;
                departmentSelect.value = '';
                deptRequired.style.display = 'none';
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleDepartmentField();
        });
    </script>
</body>
</html>
