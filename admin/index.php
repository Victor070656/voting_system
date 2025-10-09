<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Voting System - Admin Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-purple-100 to-indigo-200 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-md mx-auto bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="bg-gradient-to-r from-purple-600 to-indigo-600 px-6 py-8 text-center">
                <i class="fas fa-user-shield text-4xl text-white mb-4"></i>
                <h1 class="text-2xl font-bold text-white">Admin Panel</h1>
                <p class="text-purple-100 mt-2">E-Voting System Management</p>
            </div>

            <div class="px-6 py-8">
                <?php if (isset($_GET['error'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        Invalid admin credentials. Please try again.
                    </div>
                <?php endif; ?>

                <form action="login_process.php" method="POST" class="space-y-6">
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user mr-2"></i>Username
                        </label>
                        <input type="text" id="username" name="username" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition duration-200"
                               placeholder="Enter admin username">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-lock mr-2"></i>Password
                        </label>
                        <input type="password" id="password" name="password" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition duration-200"
                               placeholder="Enter admin password">
                    </div>

                    <button type="submit"
                            class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-3 px-4 rounded-lg hover:from-purple-700 hover:to-indigo-700 focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition duration-200 font-medium">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login to Admin Panel
                    </button>
                </form>

                <div class="mt-6 text-center">
                    <a href="../index.php" class="text-purple-600 hover:text-purple-800 text-sm font-medium">
                        <i class="fas fa-arrow-left mr-1"></i>Back to Student Login
                    </a>
                </div>

                <div class="mt-6 text-center text-sm text-gray-600">
                    <p><strong>Demo Credentials:</strong></p>
                    <p>Username: admin</p>
                    <p>Password: password</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>