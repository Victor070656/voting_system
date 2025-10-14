<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Get election type from URL parameter
$election_type = isset($_GET['type']) ? $_GET['type'] : '';
if (!in_array($election_type, ['sug', 'departmental'])) {
    header('Location: election_dashboard.php');
    exit();
}

// Check if user can vote in this election
if (!$auth->canVoteIn($election_type)) {
    header('Location: results.php?type=' . $election_type);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$el_type = $election_type === 'sug' ? 'SUG' : 'Departmental';
// Get election type ID
$electionTypeQuery = "SELECT id FROM election_types WHERE name = ?";
$electionTypeStmt = $conn->prepare($electionTypeQuery);
$electionTypeStmt->bind_param('s', $el_type);
$electionTypeStmt->execute();
$result = $electionTypeStmt->get_result();
$electionTypeData = $result->fetch_assoc();

if (!$electionTypeData) {
    header('Location: election_dashboard.php');
    exit();
}

$election_type_id = $electionTypeData['id'];

// Get candidates for this election type
if ($election_type === 'sug') {
    $query = "SELECT * FROM candidates WHERE election_type_id = ? ORDER BY position, full_name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $election_type_id);
} else {
    // For departmental elections, filter by user's department AND level
    $query = "SELECT * FROM candidates WHERE election_type_id = ? AND department = ? AND level = ? ORDER BY position, full_name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('iss', $election_type_id, $_SESSION['department'], $_SESSION['level']);
}

$stmt->execute();
$result = $stmt->get_result();
$candidates = $result->fetch_all(MYSQLI_ASSOC);

// Group candidates by position
$candidatesByPosition = [];
foreach ($candidates as $candidate) {
    $candidatesByPosition[$candidate['position']][] = $candidate;
}

$election_title = $election_type === 'sug' ? 'Student Union Government' : $_SESSION['department'] . ' - ' . $_SESSION['level'];
$election_color = $election_type === 'sug' ? 'blue' : 'green';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Voting System - <?php echo $election_title; ?> Election</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-<?php echo $election_color; ?>-50 to-<?php echo $election_color; ?>-100 min-h-screen">
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-vote-yea text-2xl text-<?php echo $election_color; ?>-600"></i>
                    <h1 class="text-xl font-bold text-gray-800"><?php echo $election_title; ?> Election</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="election_dashboard.php" class="text-gray-600 hover:text-gray-800">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                    <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">
                            <i class="fas fa-ballot-check mr-3 text-<?php echo $election_color; ?>-600"></i>Cast Your Vote
                        </h2>
                        <p class="text-gray-600 mt-2">
                            <?php if ($election_type === 'sug'): ?>
                                Select candidates for the Student Union Government positions. These representatives will serve all students.
                            <?php else: ?>
                                Select representatives for your <?php echo htmlspecialchars($_SESSION['department']); ?> (<?php echo htmlspecialchars($_SESSION['level']); ?>) class.
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-<?php echo $election_color; ?>-100 text-<?php echo $election_color; ?>-800">
                            <i class="fas fa-<?php echo $election_type === 'sug' ? 'university' : 'building'; ?> mr-2"></i>
                            <?php echo $election_type === 'sug' ? 'University-wide' : htmlspecialchars($_SESSION['level']) . ' Only'; ?>
                        </span>
                    </div>
                </div>

                <?php if (empty($candidatesByPosition)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-info-circle text-4xl text-gray-400 mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">No Candidates Available</h3>
                        <p class="text-gray-500">There are currently no candidates for this election.</p>
                        <a href="election_dashboard.php" class="mt-4 inline-flex items-center bg-<?php echo $election_color; ?>-600 text-white px-4 py-2 rounded-lg hover:bg-<?php echo $election_color; ?>-700 transition duration-200">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                        </a>
                    </div>
                <?php else: ?>
                    <form id="votingForm" action="vote_process.php" method="POST">
                        <input type="hidden" name="election_type" value="<?php echo $election_type; ?>">
                        <input type="hidden" name="election_type_id" value="<?php echo $election_type_id; ?>">

                        <?php foreach ($candidatesByPosition as $position => $positionCandidates): ?>
                            <div class="mb-8">
                                <h3 class="text-xl font-semibold text-gray-800 mb-4 border-b-2 border-<?php echo $election_color; ?>-500 pb-2">
                                    <?php echo htmlspecialchars($position); ?>
                                </h3>

                                <div class="grid md:grid-cols-2 gap-6">
                                    <?php foreach ($positionCandidates as $candidate): ?>
                                        <div class="candidate-card bg-gray-50 rounded-lg p-6 border-2 border-transparent hover:border-<?php echo $election_color; ?>-300 transition duration-200 cursor-pointer">
                                            <label class="cursor-pointer">
                                                <input type="radio" name="vote_<?php echo strtolower(str_replace([' ', '/'], '_', $position)); ?>"
                                                       value="<?php echo $candidate['id']; ?>"
                                                       class="sr-only candidate-radio">

                                                <div class="flex items-center space-x-4">
                                                    <div class="w-16 h-16 bg-gradient-to-br from-<?php echo $election_color; ?>-500 to-<?php echo $election_color; ?>-600 rounded-full flex items-center justify-center text-white text-2xl font-bold">
                                                        <?php echo strtoupper(substr($candidate['full_name'], 0, 1)); ?>
                                                    </div>

                                                    <div class="flex-1">
                                                        <h4 class="text-lg font-semibold text-gray-800">
                                                            <?php echo htmlspecialchars($candidate['full_name']); ?>
                                                        </h4>
                                                        <?php if ($election_type === 'departmental'): ?>
                                                            <p class="text-sm text-gray-500 mb-2">
                                                                <?php echo htmlspecialchars($candidate['department']); ?> - <?php echo htmlspecialchars($candidate['level']); ?>
                                                            </p>
                                                        <?php endif; ?>
                                                        <p class="text-gray-600 mt-2">
                                                            <?php echo htmlspecialchars($candidate['manifesto']); ?>
                                                        </p>
                                                    </div>

                                                    <div class="radio-indicator w-6 h-6 border-2 border-gray-300 rounded-full flex items-center justify-center">
                                                        <div class="w-3 h-3 bg-<?php echo $election_color; ?>-600 rounded-full hidden"></div>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-triangle text-yellow-600 mr-3"></i>
                                <p class="text-yellow-800 font-medium">
                                    Important: Once you submit your votes, you cannot change them. Please review your selections carefully.
                                </p>
                            </div>
                        </div>

                        <div class="text-center">
                            <button type="submit" id="submitVote"
                                    class="bg-gradient-to-r from-<?php echo $election_color; ?>-600 to-<?php echo $election_color; ?>-700 text-white px-8 py-3 rounded-lg hover:from-<?php echo $election_color; ?>-700 hover:to-<?php echo $election_color; ?>-800 focus:ring-2 focus:ring-<?php echo $election_color; ?>-500 focus:ring-offset-2 transition duration-200 font-medium text-lg">
                                <i class="fas fa-paper-plane mr-2"></i>Submit My Votes
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Handle candidate selection UI
        document.querySelectorAll('.candidate-radio').forEach(radio => {
            radio.addEventListener('change', function() {
                // Reset all cards in this position group
                const positionCards = document.querySelectorAll(`input[name="${this.name}"]`).forEach(r => {
                    const card = r.closest('.candidate-card');
                    const indicator = card.querySelector('.radio-indicator div');
                    card.classList.remove('border-<?php echo $election_color; ?>-500', 'bg-<?php echo $election_color; ?>-50');
                    card.classList.add('border-transparent', 'bg-gray-50');
                    indicator.classList.add('hidden');
                });

                // Highlight selected card
                if (this.checked) {
                    const card = this.closest('.candidate-card');
                    const indicator = card.querySelector('.radio-indicator div');
                    card.classList.remove('border-transparent', 'bg-gray-50');
                    card.classList.add('border-<?php echo $election_color; ?>-500', 'bg-<?php echo $election_color; ?>-50');
                    indicator.classList.remove('hidden');
                }
            });
        });

        // Handle form submission
        document.getElementById('votingForm')?.addEventListener('submit', function(e) {
            const positions = <?php echo json_encode(array_keys($candidatesByPosition)); ?>;
            let allSelected = true;
            let missingPositions = [];

            positions.forEach(position => {
                const radioName = 'vote_' + position.toLowerCase().replace(/[\s\/]/g, '_');
                const selected = document.querySelector(`input[name="${radioName}"]:checked`);
                if (!selected) {
                    allSelected = false;
                    missingPositions.push(position);
                }
            });

            if (!allSelected) {
                e.preventDefault();
                alert('Please select a candidate for all positions: ' + missingPositions.join(', '));
                return;
            }

            if (!confirm('Are you sure you want to submit your votes? This action cannot be undone.')) {
                e.preventDefault();
                return;
            }

            document.getElementById('submitVote').disabled = true;
            document.getElementById('submitVote').innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Submitting...';
        });

        // Make cards clickable
        document.querySelectorAll('.candidate-card').forEach(card => {
            card.addEventListener('click', function() {
                const radio = this.querySelector('.candidate-radio');
                radio.checked = true;
                radio.dispatchEvent(new Event('change'));
            });
        });
    </script>
</body>
</html>