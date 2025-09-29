# E-Voting System

A secure and modern web-based e-voting platform for student representative elections.

## Features

- **Secure Authentication**: Student login with matric number and password
- **One Vote Per Student**: Prevents multiple voting with database constraints
- **Real-time Results**: Live vote counting with auto-refresh
- **Admin Panel**: Comprehensive dashboard for election management
- **Mobile-Friendly**: Responsive design using TailwindCSS
- **Security Features**: Rate limiting, CSRF protection, input validation

## Tech Stack

- **Frontend**: HTML, TailwindCSS, JavaScript
- **Backend**: PHP (Vanilla)
- **Database**: MySQL
- **Charts**: Chart.js for data visualization

## Installation

1. **Database Setup**
   ```bash
   # Import the database schema
   mysql -u root -p < database_setup.sql
   ```

2. **Configure Database Connection**
   - Edit `config/database.php`
   - Update database credentials if needed

3. **Set Permissions**
   ```bash
   chmod 755 evoting/
   chmod 644 evoting/*.php
   chmod 755 evoting/uploads/
   ```

## Default Credentials

### Student Login
- **Matric Number**: CSC/2020/001
- **Password**: password

### Admin Login
- **Username**: admin
- **Password**: password

## File Structure

```
evoting/
├── config/
│   └── database.php          # Database configuration
├── includes/
│   ├── auth.php             # Authentication class
│   └── security.php         # Security utilities
├── admin/
│   ├── index.php           # Admin login
│   ├── dashboard.php       # Admin dashboard
│   └── logout.php          # Admin logout
├── assets/
│   ├── css/               # Custom CSS files
│   ├── js/                # Custom JavaScript
│   └── images/            # System images
├── uploads/               # Candidate photos
├── index.php             # Student login page
├── voting.php            # Voting interface
├── results.php           # Live results display
├── vote_process.php      # Vote processing
├── login_process.php     # Login processing
├── logout.php            # Logout
└── database_setup.sql    # Database schema
```

## Security Features

1. **Authentication**
   - Password hashing with bcrypt
   - Session management
   - Session fixation prevention

2. **Input Validation**
   - Matric number format validation
   - SQL injection prevention (PDO prepared statements)
   - XSS protection (HTML sanitization)

3. **Rate Limiting**
   - Login attempt limiting
   - IP-based restrictions

4. **Voting Security**
   - One vote per student constraint
   - Database transactions for vote integrity
   - Vote verification

## Usage

### For Students
1. Visit the homepage
2. Enter matric number and password
3. Select candidates for each position
4. Submit votes (one-time action)
5. View live results

### For Admins
1. Go to `/admin/`
2. Login with admin credentials
3. Monitor voting statistics
4. View recent voting activity
5. Manage candidates and voters

## Database Schema

### Users Table
- `id`: Primary key
- `matric_number`: Unique student identifier
- `full_name`: Student full name
- `email`: Student email
- `password`: Hashed password
- `department`: Student department
- `level`: Academic level
- `has_voted`: Voting status flag

### Candidates Table
- `id`: Primary key
- `full_name`: Candidate name
- `position`: Position running for
- `manifesto`: Campaign manifesto
- `photo`: Profile photo filename
- `vote_count`: Total votes received

### Votes Table
- `id`: Primary key
- `user_id`: Foreign key to users
- `candidate_id`: Foreign key to candidates
- `position`: Position voted for
- `voted_at`: Timestamp

## Customization

### Adding New Positions
1. Insert candidates with new position in `candidates` table
2. The system automatically groups candidates by position

### Styling
- Modify TailwindCSS classes in PHP files
- Add custom CSS in `assets/css/`

### Security Configuration
- Update rate limiting in `includes/security.php`
- Modify password requirements
- Configure logging preferences

## Production Deployment

1. **Security Checklist**
   - Change default passwords
   - Update database credentials
   - Enable HTTPS
   - Configure proper file permissions
   - Set up error logging

2. **Performance**
   - Enable PHP OpCache
   - Configure MySQL optimizations
   - Use CDN for static assets

3. **Backup**
   - Regular database backups
   - Code repository backup
   - Uploaded files backup

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check MySQL service status
   - Verify database credentials
   - Ensure database exists

2. **Permission Denied**
   - Check file permissions
   - Verify web server user access

3. **Session Issues**
   - Ensure sessions are enabled in PHP
   - Check session file permissions

### Logging

Security events are logged to PHP error log. Check your web server's error log for security-related events.

## License

This project is for educational purposes. Modify and distribute as needed for your specific requirements.

## Support

For issues and feature requests, please refer to the code comments and documentation within the source files.