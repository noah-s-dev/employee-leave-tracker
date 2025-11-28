# 🏢 Employee Leave Tracker CMS

A comprehensive and professional Employee Leave Management System built with modern web technologies. This system provides an efficient way for organizations to manage employee leave requests, approvals, and tracking.

## 🚀 Technologies Used

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Styling**: Custom CSS with modern design principles
- **Authentication**: Secure session management
- **Security**: Password hashing, SQL injection prevention
- **Responsive Design**: Mobile-first approach
- **Icons**: Font Awesome 6.0+

## 📋 Project Overview

The Employee Leave Tracker CMS is a web-based application designed to streamline the process of managing employee leave requests within an organization. It provides a user-friendly interface for employees to submit leave requests and for managers to review and approve them.

The system features a robust role-based access control system, comprehensive leave balance tracking, and detailed reporting capabilities. Built with security and scalability in mind, it's suitable for small to medium-sized organizations looking to digitize their leave management processes.

## ✨ Key Features

### 🔐 Authentication & Security
- Secure user authentication system
- Role-based access control
- Password hashing and security
- Session management
- SQL injection prevention

### 👥 User Management
- Employee and manager roles
- User profile management
- Department-based organization
- Secure login/logout system

### 📅 Leave Management
- Multiple leave types (Annual, Sick, Personal, etc.)
- Leave request submission
- Manager approval workflow
- Leave balance tracking
- Overlapping request prevention

### 📊 Dashboard & Reporting
- Real-time leave statistics
- Employee leave overview
- Department-wise reporting
- Leave utilization analytics
- Custom date range filtering

### 📱 User Experience
- Responsive design for all devices
- Modern, professional interface
- Intuitive navigation
- Real-time form validation
- Mobile-friendly interface

## 👤 User Roles

### 👨‍💼 **Manager Role**
- **Dashboard Access**: View team overview and statistics
- **Leave Approval**: Review and approve/reject leave requests
- **Team Management**: Monitor team leave balances
- **Reporting**: Generate comprehensive leave reports
- **Employee Overview**: Track team performance and leave patterns

### 👷 **Employee Role**
- **Leave Application**: Submit new leave requests
- **Balance Tracking**: View personal leave balances
- **Request History**: Track request status and history
- **Profile Management**: Update personal information
- **Dashboard**: View personal leave statistics

## 🏗️ Project Structure

```
employee-leave-tracker/
├── 📁 assets/                 # Static assets
│   ├── 📁 css/               # Stylesheets
│   ├── 📁 js/                # JavaScript files
│   └── 📁 images/            # Image assets
├── 📁 config/                 # Configuration files
│   ├── config.php            # Main configuration
│   └── database.php          # Database settings
├── 📁 includes/               # PHP class files
│   ├── User.php              # User management
│   ├── LeaveRequest.php      # Leave request handling
│   ├── LeaveType.php         # Leave type management
│   └── LeaveBalance.php      # Leave balance tracking
├── 📁 pages/                  # Application pages
│   ├── 📁 auth/              # Authentication pages
│   ├── 📁 employee/          # Employee interface
│   └── 📁 manager/           # Manager interface
├── 📁 sql/                    # Database scripts
│   └── setup.sql             # Database setup
├── index.php                  # Main entry point
└── README.md                  # This file
```

## 🛠️ Setup Instructions

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (optional, for dependency management)

### Installation Steps

1. **Clone or Download the Project**
   ```bash
   git clone https://github.com/noah-s-dev/employee-leave-tracker.git
   cd employee-leave-tracker
   ```

2. **Database Setup**
   - Create a new MySQL database
   - Import the `sql/setup.sql` file
   - Update database credentials in `config/database.php`

3. **Configuration**
   - Update database connection details in `config/database.php`
   - Set application URL in `config/config.php`:
     - Update `APP_URL` constant to match your setup (e.g., `http://localhost/employee-leave-tracker`)
     - The application will use this URL for all redirects

4. **Web Server Configuration**
   - Point your web server to the project directory
   - Ensure PHP has write permissions for logs
   - Configure URL rewriting if needed
   - Access the application at: `http://localhost/employee-leave-tracker` (or your configured URL)

5. **Initial Setup**
   - Access the application through your web browser at the configured URL
   - Login with default credentials:
     - **Manager**: admin / password123
     - **Employee**: john.doe / password123

### Default Credentials
- **Admin User**: admin@company.com / password123
- **Employee User**: john.doe@company.com / password123

## 📖 Usage

### For Employees
1. **Login** to your account
2. **View Dashboard** to see leave balance and recent requests
3. **Apply for Leave** by filling out the leave request form
4. **Track Status** of your submitted requests
5. **View History** of all your leave requests

### For Managers
1. **Login** with manager credentials
2. **Review Pending Requests** from team members
3. **Approve/Reject** leave requests with comments
4. **Monitor Team Overview** and leave patterns
5. **Generate Reports** for analysis and planning

### System Features
- **Leave Balance Tracking**: Automatic calculation of remaining days
- **Request Workflow**: Streamlined approval process
- **Conflict Detection**: Prevents overlapping leave requests
- **Reporting**: Comprehensive analytics and insights
- **Mobile Responsive**: Works on all devices and screen sizes

## 🎯 Intended Use

This Employee Leave Tracker CMS is designed for:

### 🏢 **Organizations**
- Small to medium-sized businesses
- Companies looking to digitize leave management
- Organizations with 10-500 employees
- Businesses requiring structured leave policies

### 💼 **Use Cases**
- **HR Departments**: Streamline leave management processes
- **Team Leaders**: Efficiently manage team leave requests
- **Employees**: Easy leave application and tracking
- **Administrators**: Comprehensive system oversight

### 🌟 **Benefits**
- **Efficiency**: Reduce manual paperwork and processing time
- **Transparency**: Clear visibility into leave balances and requests
- **Compliance**: Maintain consistent leave policies
- **Analytics**: Data-driven insights for workforce planning
- **Accessibility**: 24/7 access from any device

## 📄 License

**License for RiverTheme**

**RiverTheme** makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).

---