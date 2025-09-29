CREATE DATABASE IF NOT EXISTS evoting_system;
USE evoting_system;

-- Users table for students
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matric_number VARCHAR(50) UNIQUE NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    department VARCHAR(100) NOT NULL,
    level VARCHAR(10) NOT NULL,
    has_voted_sug BOOLEAN DEFAULT FALSE,
    has_voted_departmental BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Admins table
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Election types table
CREATE TABLE election_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Candidates table
CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    position VARCHAR(100) NOT NULL,
    election_type_id INT NOT NULL,
    department VARCHAR(100) NULL, -- NULL for SUG elections, specific department for departmental elections
    manifesto TEXT,
    photo VARCHAR(255),
    vote_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (election_type_id) REFERENCES election_types(id) ON DELETE CASCADE
);

-- Votes table
CREATE TABLE votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    candidate_id INT NOT NULL,
    position VARCHAR(100) NOT NULL,
    election_type_id INT NOT NULL,
    voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    FOREIGN KEY (election_type_id) REFERENCES election_types(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_position_election (user_id, position, election_type_id)
);

-- Elections table
CREATE TABLE elections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    election_type_id INT NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (election_type_id) REFERENCES election_types(id) ON DELETE CASCADE
);

-- Insert default admin
INSERT INTO admins (username, password, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');

-- Insert election types
INSERT INTO election_types (name, description) VALUES
('SUG', 'Student Union Government Elections'),
('Departmental', 'Departmental Class Representative Elections');

-- Insert sample users
INSERT INTO users (matric_number, full_name, email, password, department, level) VALUES
('CSC/2020/001', 'John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Computer Science', '300'),
('CSC/2020/002', 'Jane Smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Computer Science', '300'),
('CSC/2020/003', 'Mike Johnson', 'mike@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Computer Science', '300'),
('ENG/2020/001', 'Sarah Connor', 'sarah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Engineering', '300'),
('MED/2020/001', 'David Lee', 'david@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Medicine', '400');

-- Insert SUG candidates
INSERT INTO candidates (full_name, position, election_type_id, department, manifesto, photo) VALUES
('Alice Williams', 'SUG President', 1, NULL, 'I will work to improve student welfare and academic excellence across all departments.', 'alice.jpg'),
('Bob Brown', 'SUG President', 1, NULL, 'Together we can build a better student community for everyone.', 'bob.jpg'),
('Carol Davis', 'SUG Vice President', 1, NULL, 'Dedicated to serving students with integrity and passion.', 'carol.jpg'),
('David Wilson', 'SUG Vice President', 1, NULL, 'Innovative solutions for modern student challenges.', 'david.jpg'),
('Emma Taylor', 'SUG Secretary', 1, NULL, 'Transparent communication and efficient administration.', 'emma.jpg'),
('Frank Miller', 'SUG Treasurer', 1, NULL, 'Responsible financial management for student activities.', 'frank.jpg');

-- Insert Computer Science departmental candidates
INSERT INTO candidates (full_name, position, election_type_id, department, manifesto, photo) VALUES
('Grace Chen', 'Class Representative', 2, 'Computer Science', 'Bridging the gap between students and faculty in CSC department.', 'grace.jpg'),
('Henry Adams', 'Class Representative', 2, 'Computer Science', 'Better lab facilities and programming resources for CSC students.', 'henry.jpg'),
('Ivy Johnson', 'Assistant Class Rep', 2, 'Computer Science', 'Supporting student academic and social needs in Computer Science.', 'ivy.jpg'),
('Jack Wilson', 'Assistant Class Rep', 2, 'Computer Science', 'Organizing study groups and department events.', 'jack.jpg');

-- Insert Engineering departmental candidates
INSERT INTO candidates (full_name, position, election_type_id, department, manifesto, photo) VALUES
('Kate Brown', 'Class Representative', 2, 'Engineering', 'Better engineering workshops and project opportunities.', 'kate.jpg'),
('Liam Davis', 'Class Representative', 2, 'Engineering', 'Advocating for modern engineering equipment and facilities.', 'liam.jpg'),
('Mia Garcia', 'Assistant Class Rep', 2, 'Engineering', 'Supporting engineering students in academic excellence.', 'mia.jpg');

-- Insert Medicine departmental candidates
INSERT INTO candidates (full_name, position, election_type_id, department, manifesto, photo) VALUES
('Noah Martinez', 'Class Representative', 2, 'Medicine', 'Better clinical training opportunities for medical students.', 'noah.jpg'),
('Olivia Rodriguez', 'Class Representative', 2, 'Medicine', 'Improving medical student welfare and study resources.', 'olivia.jpg'),
('Paul Lee', 'Assistant Class Rep', 2, 'Medicine', 'Supporting medical students through challenging coursework.', 'paul.jpg');