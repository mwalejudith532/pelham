# Pelham Clinic ECMS (Electronic Clinic Management System)

A comprehensive web-based Electronic Clinic Management System designed for Pelham Clinic in Woodlands, Lusaka, Zambia.

## 🏥 Features

### Patient Portal
- Patient registration and profile management
- Online appointment booking with real-time slot availability
- View medical records and treatment history
- Access invoices and payment history
- Contact clinic staff

### Doctor Portal
- Professional dashboard with appointment overview
- Patient management and medical records
- Treatment plan creation and management
- Prescription management
- Schedule management
- Appointment details and notes

### Receptionist Portal
- Patient check-in and registration
- Appointment scheduling and management
- Payment processing and invoice generation
- ADT (Admission, Discharge, Transfer) system
- Bed occupancy management
- Lab results upload and management
- Visitor log tracking
- Communication center
- Comprehensive reporting system

### Admin Portal
- Staff management (doctors, receptionists, pharmacists)
- System-wide reports and analytics
- Patient management
- Appointment oversight
- System settings and configuration

### Pharmacist Portal
- Prescription management
- Medication inventory
- Dispensing records

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript
- **CSS Framework**: Bootstrap 5.3
- **Icons**: Font Awesome 6
- **Charts**: Chart.js

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP (for local development)

## 🚀 Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/pelham-clinic-ecms.git
   cd pelham-clinic-ecms
   ```

2. **Configure Database**
   - Create a MySQL database named `pelham`
   - Copy `includes/config.sample.php` to `includes/config.php`
   - Update database credentials in `includes/config.php`

3. **Import Database Schema**
   ```bash
   # Run the setup scripts in order:
   mysql -u root -p pelham < databases/create-medical-tables.sql
   mysql -u root -p pelham < databases/setup-adt-system.sql
   mysql -u root -p pelham < databases/setup-lab-system.sql
   mysql -u root -p pelham < databases/setup-pharmacy-system.sql
   mysql -u root -p pelham < databases/setup-doctor-features.sql
   ```

4. **Set up file permissions**
   ```bash
   chmod 755 uploads/
   chmod 755 backups/
   ```

5. **Access the application**
   - Navigate to `http://localhost/pelham` in your browser
   - Default admin credentials will be created during setup

## 📁 Project Structure

```
pelham/
├── admin/              # Admin portal files
├── doctor/             # Doctor portal files
├── patient/            # Patient portal files
├── receptionist/       # Receptionist portal files
├── pharmacist/         # Pharmacist portal files
├── authentication/     # Login and registration
├── includes/           # Shared PHP files and functions
├── databases/          # SQL schema and setup files
├── assets/            # CSS, JS, images
├── uploads/           # User uploaded files
├── backups/           # Database backups
└── cron/              # Scheduled tasks

```

## 🔐 Security Features

- Password hashing with PHP's password_hash()
- SQL injection prevention using prepared statements
- Session management and authentication
- Role-based access control (RBAC)
- Input validation and sanitization
- CSRF protection

## 🎨 Design System

The application uses a custom design system with:
- Primary Color: Aquamarine (#7FFFD4)
- Secondary Color: Gray (#808080)
- Consistent UI components across all portals
- Responsive design for mobile and desktop
- Smooth animations and transitions

## 📊 Key Modules

### ADT System
- Patient admissions
- Bed management
- Patient transfers
- Discharge processing

### Lab Management
- Lab order creation
- Result uploads
- Patient result viewing
- Lab test catalog

### Billing System
- Automated invoice generation
- Payment processing
- Payment history tracking
- Revenue reports

### Appointment System
- Real-time slot availability
- Appointment scheduling
- Status tracking
- Reminder system

## 🔧 Configuration

### Timezone
The system is configured for Central Africa Time (CAT) - Africa/Lusaka

### File Uploads
- Maximum file size: 10MB
- Allowed types: PDF, JPG, PNG, DOCX
- Upload directory: `uploads/`

## 📝 License

This project is proprietary software developed for Pelham Clinic.

## 👥 Authors

- Development Team - Pelham Clinic ECMS

## 🆘 Support

For support, email support@pelhamclinic.co.zm or contact the IT department.

## 🔄 Version History

- **v1.0.0** (2025) - Initial release
  - Patient, Doctor, Receptionist, Admin, and Pharmacist portals
  - ADT system
  - Lab management
  - Automated billing
  - Comprehensive reporting

## 🚧 Future Enhancements

- SMS notifications
- Email integration
- Mobile app
- Telemedicine features
- Advanced analytics dashboard
- Integration with external lab systems
