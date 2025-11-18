# 🚔 Crime Management Database System

A modern, Gen-Z styled full-stack web application for managing crime records, officers, suspects, victims, and case details. Built with PHP, MySQL, and modern web technologies.

## ✨ Features

- 🔐 **Secure Authentication** - Role-based access control (Admin, Officer, Public)
- 📊 **Interactive Dashboard** - Real-time statistics with Chart.js visualizations
- 🔍 **Advanced Search & Filter** - Find crimes by type, location, status, and severity
- 👮 **Officer Management** - Track officer assignments and workload
- 🕵️ **Suspect & Victim Records** - Comprehensive database with detailed information
- ⚖️ **Case Tracking** - Monitor court proceedings from report to verdict
- 📁 **Document Upload** - Store evidence files and court documents
- 💬 **Feedback System** - Public feedback submission and management
- 📝 **Audit Trail** - Complete logging of all system activities
- 🌓 **Dark Mode** - Toggle between light and dark themes
- 📱 **Responsive Design** - Mobile-friendly interface
- 🎨 **Modern UI** - Gen-Z aesthetic with gradients, glassmorphism, and smooth animations

## 🛠️ Tech Stack

### Frontend
- HTML5
- CSS3 (Custom variables, gradients, animations)
- JavaScript (Vanilla ES6+)
- Chart.js 4.4.0 for data visualization
- Font Awesome 6.4.0 for icons
- Google Fonts (Poppins)

### Backend
- PHP 8+
- MySQL 8.0+

### Server
- Apache (XAMPP compatible)

## 📋 Requirements

- XAMPP (or similar LAMP/WAMP stack)
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Modern web browser (Chrome, Firefox, Edge, Safari)

## 🚀 Installation

### 1. Clone or Download

```bash
# Clone the repository or extract the ZIP file
cd C:\xampp\htdocs\
```

### 2. Database Setup

1. Start XAMPP and ensure Apache and MySQL are running
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Import the database:
   - Click "New" to create a database or use the SQL tab
   - Open `crime_db.sql` file
   - Execute the SQL script

Alternatively, run from command line:
```bash
mysql -u root -p < crime_db.sql
```

### 3. Configure Database Connection

The database connection is already configured in `includes/db_connect.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'crime_db');
```

Update these values if your MySQL configuration is different.

### 4. Set Permissions

Ensure the `uploads/` directory has write permissions:
```bash
chmod 755 uploads/
```

### 5. Access the Application

Open your browser and navigate to:
```
http://localhost/crime_management/
```

## 👤 Demo Credentials

### Admin Account
- **Username:** `admin`
- **Password:** `password123`
- **Access:** Full system access

### Officer Account
- **Username:** `officer1`
- **Password:** `password123`
- **Access:** Crime, suspect, victim, case management

### Public Account
- **Username:** `public`
- **Password:** `password123`
- **Access:** Dashboard view and feedback submission

## 📁 Project Structure

```
crime_management/
├── assets/
│   ├── css/
│   │   └── style.css          # Main stylesheet
│   ├── js/
│   │   ├── main.js            # Core JavaScript
│   │   └── dashboard.js       # Dashboard charts
│   └── images/                # Image assets
├── includes/
│   ├── db_connect.php         # Database connection
│   ├── auth.php               # Authentication functions
│   ├── header.php             # Common header
│   └── footer.php             # Common footer
├── pages/
│   ├── crime.php              # Crime management
│   ├── officer.php            # Officer management
│   ├── suspect.php            # Suspect management
│   ├── victim.php             # Victim management
│   ├── case_details.php       # Case management
│   └── feedback.php           # Feedback system
├── uploads/                   # File uploads directory
├── index.php                  # Landing page
├── login.php                  # Login page
├── logout.php                 # Logout handler
├── dashboard.php              # Main dashboard
├── crime_db.sql               # Database schema
└── README.md                  # This file
```

## 🗄️ Database Schema

### Main Tables

- **users** - System user accounts
- **officer** - Police officer records
- **crime** - Crime incident reports
- **suspect** - Suspect information
- **victim** - Victim records
- **case_details** - Court case information
- **crime_participants** - Bridge table (many-to-many)
- **audit_log** - System activity logs
- **feedback** - User feedback submissions

### Key Features

- Foreign key constraints for data integrity
- Indexes for optimized queries
- Auto-increment primary keys
- Timestamp tracking (created_at, updated_at)
- Dashboard statistics view

## 🎯 Key Functionalities

### 1. Crime Management
- Add new crime reports with auto-officer assignment
- Update crime status and details
- Upload evidence files
- Search and filter by multiple criteria
- View complete crime history

### 2. Officer Management (Admin Only)
- Add/edit/delete officers
- Track assigned cases per officer
- Monitor officer status (active, inactive, on leave)
- Auto-assignment based on workload

### 3. Suspect & Victim Management
- Comprehensive personal information
- Physical descriptions and criminal history
- Status tracking (at large, in custody, cleared)
- Link to multiple crimes

### 4. Case Details
- Court information and proceedings
- Judge, prosecutor, and attorney details
- Hearing dates and verdicts
- Sentence information
- Case notes

### 5. Dashboard Analytics
- Total crimes, active cases, solved cases
- Crime by type (pie chart)
- Crime by status (bar chart)
- Monthly trend analysis (line chart)
- Crime severity distribution (polar area chart)
- Recent crimes table

### 6. Audit Trail
- All CRUD operations logged
- User role and timestamp tracking
- IP address recording
- Action descriptions

## 🎨 UI/UX Features

- **Modern Design** - Clean, minimalist interface with Gen-Z aesthetics
- **Glassmorphism** - Frosted glass effects on cards and modals
- **Gradient Accents** - Vibrant color gradients throughout
- **Smooth Animations** - Transitions and hover effects
- **Dark Mode** - Eye-friendly dark theme with persistent preference
- **Responsive Layout** - Adapts to all screen sizes
- **Interactive Charts** - Hover tooltips and animations
- **Modal Dialogs** - Smooth slide-in modals for forms
- **Toast Notifications** - Non-intrusive success/error messages

## 🔒 Security Features

- Password hashing with `password_hash()`
- SQL injection prevention with prepared statements
- Input sanitization and validation
- Session management with timeout
- Role-based access control
- CSRF protection ready (can be enhanced)

## 🚧 Future Enhancements

- [ ] Advanced reporting and PDF export
- [ ] Email notifications
- [ ] Real-time updates with WebSockets
- [ ] Mobile app version
- [ ] Multi-language support
- [ ] Advanced analytics with ML predictions
- [ ] Integration with external APIs
- [ ] Two-factor authentication
- [ ] Geolocation mapping of crimes

## 🐛 Troubleshooting

### Database Connection Error
- Verify MySQL is running in XAMPP
- Check database credentials in `db_connect.php`
- Ensure `crime_db` database exists

### File Upload Issues
- Check `uploads/` directory exists
- Verify write permissions on `uploads/`
- Check PHP upload limits in `php.ini`

### Charts Not Displaying
- Ensure internet connection (Chart.js CDN)
- Check browser console for JavaScript errors
- Verify data is being passed to JavaScript

### Login Issues
- Clear browser cache and cookies
- Verify user exists in database
- Check session configuration in PHP

## 📝 License

This project is created for educational purposes as a DBMS mini project.

## 👨‍💻 Developer Notes

- Built with modern PHP practices
- Follows MVC-inspired architecture
- Uses prepared statements for all queries
- Implements proper error handling
- Includes comprehensive comments
- Optimized for XAMPP environment

## 📞 Support

For issues or questions:
1. Check the troubleshooting section
2. Review the code comments
3. Verify your XAMPP configuration
4. Check PHP and MySQL error logs

## 🎓 Educational Purpose

This project demonstrates:
- Database design and normalization
- CRUD operations
- User authentication
- Role-based access control
- Data visualization
- Modern web development practices
- Responsive design principles

---

**Built with ❤️ for DBMS Mini Project**

*Modern Crime Management for Efficient Law Enforcement*
