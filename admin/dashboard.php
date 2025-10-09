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

// Get statistics
$statsQuery = "SELECT
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM users WHERE has_voted_sug = 1) as voted_sug_users,
    (SELECT COUNT(*) FROM users WHERE has_voted_departmental = 1) as voted_dept_users,
    (SELECT COUNT(*) FROM candidates) as total_candidates,
    (SELECT COUNT(*) FROM candidates WHERE election_type_id = 1) as sug_candidates,
    (SELECT COUNT(*) FROM candidates WHERE election_type_id = 2) as dept_candidates,
    (SELECT SUM(vote_count) FROM candidates) as total_votes";
$statsStmt = $conn->prepare($statsQuery);
$statsStmt->execute();
$result = $statsStmt->get_result();
$stats = $result->fetch_assoc();

// Get recent votes with election type
$recentVotesQuery = "SELECT u.full_name, u.matric_number, v.voted_at, et.name as election_type
                     FROM votes v
                     JOIN users u ON v.user_id = u.id
                     JOIN election_types et ON v.election_type_id = et.id
                     ORDER BY v.voted_at DESC
                     LIMIT 10";
$recentVotesStmt = $conn->prepare($recentVotesQuery);
$recentVotesStmt->execute();
$result = $recentVotesStmt->get_result();
$recentVotes = $result->fetch_all(MYSQLI_ASSOC);

// Get candidates with vote counts and election type
$candidatesQuery = "SELECT c.*, et.name as election_type FROM candidates c
                    JOIN election_types et ON c.election_type_id = et.id
                    ORDER BY c.election_type_id, c.position, c.vote_count DESC";
$candidatesStmt = $conn->prepare($candidatesQuery);
$candidatesStmt->execute();
$result = $candidatesStmt->get_result();
$candidates = $result->fetch_all(MYSQLI_ASSOC);


$usersQuery = "SELECT * FROM users ORDER BY `department`, `level`, `full_name` DESC";
$usersStmt = $conn->prepare($usersQuery);
$usersStmt->execute();
$result = $usersStmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Voting System - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-tachometer-alt text-2xl text-purple-600"></i>
                    <h1 class="text-xl font-bold text-gray-800">Admin Dashboard</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <!-- Navigation Tabs -->
        <div class="mb-8">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8">
                    <button onclick="showTab('overview')" id="tab-overview"
                            class="tab-button border-b-2 border-purple-500 text-purple-600 py-4 px-1 text-sm font-medium">
                        <i class="fas fa-chart-pie mr-2"></i>Overview
                    </button>
                    <button onclick="showTab('candidates')" id="tab-candidates"
                            class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                        <i class="fas fa-users mr-2"></i>Candidates
                    </button>
                    <button onclick="showTab('voters')" id="tab-voters"
                            class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                        <i class="fas fa-user-friends mr-2"></i>Voters
                    </button>
                    <button onclick="showTab('results')" id="tab-results"
                            class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                        <i class="fas fa-poll mr-2"></i>Results
                    </button>
                </nav>
            </div>
        </div>

        <!-- Overview Tab -->
        <div id="content-overview" class="tab-content">
            <!-- Statistics Cards -->
            <div class="grid md:grid-cols-6 gap-4 mb-8">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center">
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-users text-2xl text-blue-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600 text-sm">Total Voters</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total_users']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center">
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-university text-2xl text-blue-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600 text-sm">SUG Votes</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $stats['voted_sug_users']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center">
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-building text-2xl text-green-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600 text-sm">Dept Votes</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $stats['voted_dept_users']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center">
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-user-tie text-2xl text-purple-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600 text-sm">SUG Candidates</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $stats['sug_candidates']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center">
                        <div class="bg-indigo-100 p-3 rounded-full">
                            <i class="fas fa-users-cog text-2xl text-indigo-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600 text-sm">Dept Candidates</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $stats['dept_candidates']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center">
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <i class="fas fa-chart-bar text-2xl text-yellow-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600 text-sm">Total Votes</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total_votes']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="grid lg:grid-cols-2 gap-8">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-clock mr-2 text-blue-600"></i>Recent Votes
                    </h3>
                    <div class="space-y-3">
                        <?php foreach ($recentVotes as $vote): ?>
                            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                                <div>
                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($vote['full_name']); ?></p>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($vote['matric_number']); ?></p>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?php echo $vote['election_type'] === 'SUG' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'; ?>">
                                        <?php echo $vote['election_type']; ?>
                                    </span>
                                </div>
                                <span class="text-sm text-gray-500">
                                    <?php echo date('M j, H:i', strtotime($vote['voted_at'])); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-chart-bar mr-2 text-green-600"></i>Voting Progress
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between mb-2">
                                <span class="text-sm text-gray-600">SUG Participation</span>
                                <span class="text-sm font-medium"><?php echo $stats['voted_sug_users']; ?>/<?php echo $stats['total_users']; ?></span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-500 h-2 rounded-full"
                                     style="width: <?php echo $stats['total_users'] > 0 ? ($stats['voted_sug_users'] / $stats['total_users']) * 100 : 0; ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between mb-2">
                                <span class="text-sm text-gray-600">Departmental Participation</span>
                                <span class="text-sm font-medium"><?php echo $stats['voted_dept_users']; ?>/<?php echo $stats['total_users']; ?></span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-green-500 h-2 rounded-full"
                                     style="width: <?php echo $stats['total_users'] > 0 ? ($stats['voted_dept_users'] / $stats['total_users']) * 100 : 0; ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between mb-2">
                                <span class="text-sm text-gray-600">Overall Engagement</span>
                                <span class="text-sm font-medium"><?php echo $stats['voted_sug_users'] + $stats['voted_dept_users']; ?> votes cast</span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-purple-500 h-2 rounded-full"
                                     style="width: <?php echo $stats['total_users'] > 0 ? (($stats['voted_sug_users'] + $stats['voted_dept_users']) / ($stats['total_users'] * 2)) * 100 : 0; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Candidates Tab -->
        <div id="content-candidates" class="tab-content hidden">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-users mr-2 text-purple-600"></i>Manage Candidates
                    </h3>
                    <a href="add_candidate.php"
                            class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-plus mr-2"></i>Add Candidate
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full table-auto">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Position</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Election Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Votes</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($candidates as $candidate): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-10 h-10 bg-<?php echo $candidate['election_type'] === 'SUG' ? 'blue' : 'green'; ?>-500 rounded-full flex items-center justify-center text-white font-bold">
                                                <?php echo strtoupper(substr($candidate['full_name'], 0, 1)); ?>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($candidate['full_name']); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($candidate['manifesto']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($candidate['position']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $candidate['election_type'] === 'SUG' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'; ?>">
                                            <?php echo $candidate['election_type']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $candidate['department'] ? htmlspecialchars($candidate['department']) : 'N/A'; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            <?php echo $candidate['vote_count']; ?> votes
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="edit_candidate.php?id=<?php echo $candidate['id']; ?>"
                                           class="text-blue-600 hover:text-blue-900 transition duration-200 mr-4">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </a>
                                        <button onclick="deleteCandidate(<?php echo $candidate['id']; ?>, '<?php echo htmlspecialchars($candidate['full_name'], ENT_QUOTES); ?>')"
                                                class="text-red-600 hover:text-red-900 transition duration-200">
                                            <i class="fas fa-trash mr-1"></i>Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Other tabs content (voters, results) would go here -->
        <div id="content-voters" class="tab-content hidden">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-users mr-2 text-purple-600"></i>Manage Voters
                    </h3>
                    <a href="add_user.php"
                            class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-plus mr-2"></i>Add User
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full table-auto">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mattric NO.</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Level</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            
                                            <div class="">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($user['manifesto']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($user['matric_number']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ">
                                            <?php echo $user['email']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $user['department'] ? htmlspecialchars($user['department']) : 'N/A'; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            <?php echo $user['level']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="edit_user.php?id=<?php echo $user['id']; ?>"
                                           class="text-blue-600 hover:text-blue-900 transition duration-200 mr-4">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </a>
                                        <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($user['matric_number'], ENT_QUOTES); ?>')"
                                                class="text-red-600 hover:text-red-900 transition duration-200">
                                            <i class="fas fa-trash mr-1"></i>Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="content-results" class="tab-content hidden">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Election Results</h3>
                <div class="grid md:grid-cols-2 gap-4">
                    <a href="../results.php?type=sug" target="_blank" class="inline-flex items-center justify-center px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-university mr-2"></i>View SUG Results
                    </a>
                    <a href="../results.php?type=departmental" target="_blank" class="inline-flex items-center justify-center px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition duration-200">
                        <i class="fas fa-building mr-2"></i>View Departmental Results
                    </a>
                </div>
                <div class="mt-4">
                    <a href="../election_dashboard.php" target="_blank" class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-tachometer-alt mr-2"></i>Student Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });

            // Remove active state from all tabs
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('border-purple-500', 'text-purple-600');
                button.classList.add('border-transparent', 'text-gray-500');
            });

            // Show selected tab content
            document.getElementById('content-' + tabName).classList.remove('hidden');

            // Add active state to selected tab
            const activeTab = document.getElementById('tab-' + tabName);
            activeTab.classList.remove('border-transparent', 'text-gray-500');
            activeTab.classList.add('border-purple-500', 'text-purple-600');
        }

        function deleteCandidate(candidateId, candidateName) {
            if (confirm('Are you sure you want to delete candidate "' + candidateName + '"?\n\nThis action cannot be undone.')) {
                const formData = new FormData();
                formData.append('candidate_id', candidateId);

                fetch('delete_candidate.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('An error occurred while deleting the candidate');
                    console.error('Error:', error);
                });
            }
        }

        function deleteUser(userId, userName, matricNumber) {
            if (confirm('Are you sure you want to delete user "' + userName + '" (' + matricNumber + ')?\n\nThis will also delete all their votes and cannot be undone.')) {
                const formData = new FormData();
                formData.append('user_id', userId);

                fetch('delete_user.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('An error occurred while deleting the user');
                    console.error('Error:', error);
                });
            }
        }

    </script>
</body>
</html>