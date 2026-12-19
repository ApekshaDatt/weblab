# StudySpace - Quick Start Guide

## 🚀 Get Started in 5 Minutes!

### Step 1: Start XAMPP
1. Open XAMPP Control Panel
2. Click **"Start"** for Apache
3. Click **"Start"** for MySQL
4. Wait for both to show green status

### Step 2: Import Database
1. Open browser and go to: `http://localhost/phpmyadmin`
2. Click **"New"** to create database
3. Database name: `studyspace_db`
4. Click **"Create"**
5. Select `studyspace_db` from left sidebar
6. Click **"Import"** tab
7. Choose file: `studyspace/database/studyspace.sql`
8. Click **"Go"**
9. Wait for success message ✅

### Step 3: Access StudySpace
1. Open browser
2. Go to: `http://localhost/studyspace/`
3. You'll see the login page

### Step 4: Login or Register

**Option A - Use Test Account:**
- Email: `student@example.com`
- Password: `password123`
- Click **"Login"**

**Option B - Create New Account:**
1. Click **"Register here"**
2. Fill in your details:
   - Full Name (required)
   - Email (required)
   - Password (required, min 8 chars)
   - Confirm Password (required)
   - College, Course, Branch, Semester (optional)
3. Click **"Create Account"**
4. You'll be automatically logged in!

### Step 5: Explore Features
- ✅ View your personalized dashboard
- ✅ Edit your profile
- ✅ Upload profile photo
- ✅ Change password
- ✅ See upcoming features

---

## ✨ What You Can Do

### Dashboard
- See your profile summary
- Quick access to profile settings
- Preview of upcoming features

### My Profile
- View all your information
- See when you joined
- Check your academic details

### Edit Profile
- Update personal information
- Upload profile picture (Max 2MB)
- Add bio (Max 255 characters)
- Update college and course details

### Change Password
- Secure password change
- Current password verification
- Strong password requirements

---

## 🎯 Key Features

✅ **Secure Authentication** - Login & Registration  
✅ **Profile Management** - Edit & Update  
✅ **Photo Upload** - Profile pictures  
✅ **Password Change** - Secure updates  
✅ **Modern Dashboard** - Clean interface  
✅ **Responsive Design** - Works on all devices  

---

## 📱 URLs to Remember

| Page | URL |
|------|-----|
| Home | `http://localhost/studyspace/` |
| Login | `http://localhost/studyspace/auth/login.php` |
| Register | `http://localhost/studyspace/auth/register.php` |
| Dashboard | `http://localhost/studyspace/dashboard/` |
| Profile | `http://localhost/studyspace/profile/` |
| phpMyAdmin | `http://localhost/phpmyadmin` |

---

## ⚠️ Troubleshooting

### "Database connection failed"
- ✅ Check MySQL is running in XAMPP
- ✅ Verify database `studyspace_db` exists
- ✅ Import the SQL file again if needed

### "Cannot access page"
- ✅ Check Apache is running in XAMPP
- ✅ Verify URL starts with `http://localhost/studyspace/`
- ✅ Clear browser cache

### "File upload failed"
- ✅ Check file size (must be under 2MB)
- ✅ Use only JPG, PNG, or WebP images
- ✅ Ensure `assets/uploads/profile_photos/` folder exists

---

## 🎓 Next Steps

1. Complete your profile information
2. Upload a profile picture
3. Explore the dashboard
4. Try changing your password
5. Wait for exciting new features!

---

## 📚 Coming Soon

- 📖 **My Syllabus** - Track your academic progress
- ⏱️ **Focus Room** - Pomodoro study timer
- 📅 **Academic Calendar** - Manage assignments
- 📊 **Study Insights** - View your analytics

---

## 💡 Tips

1. **Use a strong password** - At least 8 characters
2. **Keep profile updated** - Add college and course info
3. **Upload a photo** - Personalize your profile
4. **Check back often** - New features coming soon!

---

## 🆘 Need Help?

Check the full **README.md** for:
- Detailed installation guide
- Complete feature list
- Security information
- Testing checklist
- Developer notes

---

**Happy Studying! 🎓✨**
