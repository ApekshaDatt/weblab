# StudySpace - Student Productivity Web Application

## Module 1: Student Authentication & Profile Management

StudySpace is a comprehensive student productivity platform designed to help students manage their academic journey effectively. This is **Module 1** which includes complete student authentication and profile management functionality.

---

## 🎯 Features Implemented

### ✅ Student Authentication
- **User Registration** with email validation
- **Secure Login** with password hashing
- **Remember Me** functionality
- **Session Management** with CSRF protection
- **Secure Logout** with session cleanup

### ✅ Student Profile Management
- **View Profile** with complete information display
- **Edit Profile** with form validation
- **Profile Photo Upload** (JPG, JPEG, PNG, WebP up to 2MB)
- **Change Password** with current password verification
- **Account Information** display

### ✅ Student Dashboard
- **Personalized Welcome** message
- **Profile Summary** card
- **Quick Actions** for profile management
- **Coming Soon** features preview
- **Modern Sidebar** navigation
- **Top Navigation** with user dropdown

### ✅ Security Features
- Password hashing using `password_hash()`
- PDO prepared statements for SQL injection prevention
- CSRF token protection on forms
- Session security with httponly cookies
- Input validation and sanitization
- Secure file upload validation

---

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript
- **Backend**: Core PHP (No Framework)
- **Database**: MySQL with PDO
- **Icons**: Bootstrap Icons
- **Server**: XAMPP (Apache + MySQL)

---

## 📁 Project Structure

```
studyspace/
│
├── assets/
│   ├── css/
│   │   └── style.css              # Custom styles
│   ├── js/
│   │   └── script.js              # Custom JavaScript
│   └── uploads/
│       └── profile_photos/        # Profile photo storage
│
├── config/
│   └── database.php               # Database connection
│
├── includes/
│   ├── header.php                 # HTML head
│   ├── footer.php                 # HTML footer
│   ├── navbar.php                 # Dashboard navigation
│   ├── auth_check.php             # Session authentication
│   └── functions.php              # Utility functions
│
├── auth/
│   ├── register.php               # Student registration
│   ├── login.php                  # Student login
│   └── logout.php                 # Logout handler
│
├── dashboard/
│   └── index.php                  # Student dashboard
│
├── profile/
│   ├── index.php                  # View profile
│   ├── edit.php                   # Edit profile
│   └── change_password.php        # Change password
│
├── database/
│   └── studyspace.sql             # Database schema
│
├── index.php                      # Landing page
└── README.md                      # This file
```

---

## 🚀 Installation Instructions

### Prerequisites
- XAMPP installed on your system
- Web browser (Chrome, Firefox, Safari, etc.)
- Text editor (optional, for code modifications)

### Step 1: Install XAMPP
1. Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Install XAMPP on your system
3. Start **Apache** and **MySQL** from XAMPP Control Panel

### Step 2: Setup Project Files
1. Copy the entire `studyspace` folder
2. Paste it into the `htdocs` directory of your XAMPP installation
   - **Windows**: `C:\xampp\htdocs\`
   - **Mac**: `/Applications/XAMPP/htdocs/`
   - **Linux**: `/opt/lampp/htdocs/`

### Step 3: Create Database
1. Open your web browser
2. Navigate to: `http://localhost/phpmyadmin`
3. Click on **"New"** in the left sidebar
4. Create a database named: `studyspace_db`
5. Click on the newly created `studyspace_db`
6. Click on **"Import"** tab
7. Click **"Choose File"** and select `studyspace/database/studyspace.sql`
8. Click **"Go"** at the bottom of the page
9. Wait for the success message

### Step 4: Configure Database Connection (Optional)
The default configuration should work for standard XAMPP installations. If needed, edit `config/database.php`:

```php
define('DB_HOST', 'localhost');     // Database host
define('DB_NAME', 'studyspace_db'); // Database name
define('DB_USER', 'root');          // Database username (default: root)
define('DB_PASS', '');              // Database password (default: empty)
```

### Step 5: Set Folder Permissions
Ensure the `assets/uploads/profile_photos/` directory is writable:

**Mac/Linux:**
```bash
chmod -R 755 studyspace/assets/uploads/
```

**Windows:** No action needed (already writable by default)

### Step 6: Access the Application
1. Open your web browser
2. Navigate to: `http://localhost/studyspace/`
3. You will be redirected to the login page

---

## 👤 Test Account

A sample student account is pre-created for testing:

- **Email**: `student@example.com`
- **Password**: `password123`

---

## 📝 Usage Guide

### Registration
1. Go to `http://localhost/studyspace/auth/register.php`
2. Fill in all required fields (marked with *)
3. Optional fields: College Name, Course, Branch, Semester
4. Click **"Create Account"**
5. You will be automatically logged in and redirected to the dashboard

### Login
1. Go to `http://localhost/studyspace/auth/login.php`
2. Enter your email and password
3. Optionally check "Remember Me"
4. Click **"Login"**

### Dashboard
- View your personalized welcome message
- See your profile summary
- Access quick actions
- Navigate using the sidebar menu
- Preview upcoming features

### Profile Management
1. Click **"My Profile"** in the sidebar
2. View your complete profile information
3. Click **"Edit Profile"** to update your details
4. Upload a profile photo (JPG, JPEG, PNG, WebP - Max 2MB)
5. Click **"Save Changes"**

### Change Password
1. Go to **My Profile** → **Change Password**
2. Enter your current password
3. Enter new password (minimum 8 characters)
4. Confirm new password
5. Click **"Change Password"**

### Logout
- Click your profile picture in the top right
- Select **"Logout"** from the dropdown
- Or click **"Logout"** in the sidebar
- Confirm the logout action

---

## 🎨 Design Features

- **Modern UI** with clean and professional design
- **Responsive Layout** works on desktop, tablet, and mobile
- **Color Scheme**: Deep indigo primary, lavender secondary, light grey backgrounds
- **Typography**: Clean, readable font hierarchy
- **Icons**: Bootstrap Icons throughout
- **Cards**: Rounded corners with subtle shadows
- **Hover Effects**: Smooth transitions on interactive elements

---

## 🔒 Security Implementation

1. **Password Security**
   - Passwords hashed using `password_hash()` with bcrypt
   - Minimum 8 character requirement
   - Password verification using `password_verify()`

2. **SQL Injection Prevention**
   - All queries use PDO prepared statements
   - No direct SQL concatenation

3. **Session Security**
   - Session ID regeneration after login
   - HTTP-only session cookies
   - CSRF token protection on all forms

4. **Input Validation**
   - Server-side validation for all inputs
   - Email format validation
   - File upload MIME type checking

5. **XSS Prevention**
   - HTML output escaping using `htmlspecialchars()`
   - User input sanitization

6. **File Upload Security**
   - Allowed file types: JPG, JPEG, PNG, WebP
   - Maximum file size: 2MB
   - MIME type verification
   - Unique filename generation
   - Secure storage directory

---

## 🧪 Testing Checklist

### Registration Tests
- ✅ Register with valid data
- ✅ Register with existing email (should fail)
- ✅ Register with invalid email format (should fail)
- ✅ Register with weak password (should fail)
- ✅ Register with mismatched passwords (should fail)
- ✅ Register with missing required fields (should fail)

### Login Tests
- ✅ Login with correct credentials
- ✅ Login with incorrect password (should fail)
- ✅ Login with non-existent email (should fail)
- ✅ Login with empty fields (should fail)
- ✅ Remember Me functionality

### Session Tests
- ✅ Access dashboard without login (should redirect)
- ✅ Access after successful login
- ✅ Access after logout (should redirect)
- ✅ Logged-in user cannot access login/register pages

### Profile Tests
- ✅ View profile information
- ✅ Edit profile with valid data
- ✅ Upload valid profile photo
- ✅ Upload invalid file type (should fail)
- ✅ Upload oversized file (should fail)
- ✅ Change password with correct current password
- ✅ Change password with incorrect current password (should fail)
- ✅ Change password with weak new password (should fail)

---

## 🐛 Troubleshooting

### Database Connection Error
**Problem**: "Database connection failed"
**Solution**: 
- Verify MySQL is running in XAMPP
- Check database credentials in `config/database.php`
- Ensure `studyspace_db` database exists

### Profile Photo Upload Error
**Problem**: "Failed to save uploaded file"
**Solution**:
- Check folder permissions: `assets/uploads/profile_photos/`
- Ensure the folder exists
- Verify file size is under 2MB
- Check file format (JPG, JPEG, PNG, WebP only)

### Page Not Found (404 Error)
**Problem**: Cannot access pages
**Solution**:
- Verify XAMPP Apache is running
- Ensure project is in `htdocs` folder
- Check URL: `http://localhost/studyspace/`
- Clear browser cache

### Session Issues
**Problem**: Automatically logged out or cannot stay logged in
**Solution**:
- Clear browser cookies
- Check PHP session settings in `php.ini`
- Restart Apache server

---

## 🚧 Coming Soon Features

The following modules will be implemented in future updates:

1. **My Syllabus** - Track subjects, topics, and progress
2. **Focus Room** - Pomodoro timer and study session tracking
3. **Academic Calendar** - Manage assignments and exam dates
4. **Study Insights** - Analytics and performance tracking

---

## 📊 Database Schema

### `users` Table
| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key, auto increment |
| full_name | VARCHAR(100) | Student's full name |
| email | VARCHAR(150) | Unique email address |
| password | VARCHAR(255) | Hashed password |
| college_name | VARCHAR(150) | College/University name |
| course | VARCHAR(100) | Course of study |
| branch | VARCHAR(100) | Branch/Specialization |
| semester | TINYINT | Current semester (1-8) |
| profile_photo | VARCHAR(255) | Profile photo path |
| bio | VARCHAR(255) | Student bio/description |
| created_at | TIMESTAMP | Account creation date |
| updated_at | TIMESTAMP | Last update date |

---

## 💻 Browser Compatibility

Tested and working on:
- ✅ Google Chrome (Latest)
- ✅ Mozilla Firefox (Latest)
- ✅ Safari (Latest)
- ✅ Microsoft Edge (Latest)

---

## 📱 Responsive Breakpoints

- **Desktop**: 992px and above (Full sidebar visible)
- **Tablet**: 768px - 991px (Collapsible sidebar)
- **Mobile**: Below 768px (Mobile-optimized layout)

---

## 🤝 Support

For issues or questions:
1. Check the troubleshooting section
2. Verify all installation steps were followed
3. Ensure XAMPP services are running
4. Check PHP error logs in XAMPP

---

## 📄 License

This project is created for educational purposes.

---

## ✨ Credits

- **Framework**: Bootstrap 5
- **Icons**: Bootstrap Icons
- **Backend**: Core PHP
- **Database**: MySQL
- **Server**: XAMPP

---

## 🎓 Notes for Developers

### File Organization
- Keep related functionality in separate files
- Use `includes/` for reusable components
- Store utility functions in `includes/functions.php`
- Keep database queries in respective page files

### Code Standards
- Use meaningful variable names
- Comment complex logic
- Follow PSR standards where applicable
- Use prepared statements for all database queries
- Escape all user output

### Future Extensibility
The database is designed to support future modules:
- Other tables can reference `users.id` using foreign keys
- Modular structure allows easy addition of new features
- Reusable functions in `functions.php`
- Consistent naming conventions

---

**Version**: 1.0.0 (Module 1)  
**Last Updated**: December 2024  
**Status**: Production Ready ✅
