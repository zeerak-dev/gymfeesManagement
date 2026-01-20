# Gym Fees Management System

A web-based gym membership and fee management system built with PHP and MySQL.
https://jzlogics.com/Gym


## Features

- Member registration with photo upload
- Payment tracking and history
- Custom date payment scheduling
- Gender-based member categorization
- Member search and filtering
- Export data to CSV
- PIN-protected administrative actions
- Responsive design for mobile and desktop

## Requirements

- PHP 7.0 or higher
- MySQL 5.6 or higher
- Web server (Apache/Nginx)
- GD library for image handling

## Installation

1. Clone this repository:
   ```bash
   git clone <your-repository-url>
   ```

2. Create a MySQL database and import the schema:
   ```bash
   mysql -u username -p database_name < database_setup.sql
   ```

3. Create a `config.php` file based on this template:
   ```php
   <?php
   // Database configuration
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   define('DB_NAME', 'your_database');
   
   // Admin PIN for sensitive operations
   define('ADMIN_PIN', 'your_secure_pin');
   ?>
   ```

4. Create a `db_connect.php` file based on this template:
   ```php
   <?php
   require_once 'config.php';
   
   $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
   
   if ($conn->connect_error) {
       die("Connection failed: " . $conn->connect_error);
   }
   ?>
   ```

5. Create an `uploads` directory for member photos:
   ```bash
   mkdir uploads
   chmod 755 uploads
   ```

6. Access the application through your web browser.

## Database Updates

Run these SQL files in order if updating from an older version:
- `database_update.sql`
- `database_update_photo.sql`
- `database_update_payment.sql`
- `database_update_gender_history.sql`
- `database_update_custom_date.sql`

## Security Notes

- Never commit `config.php` or `db_connect.php` to version control
- Change the default admin PIN immediately
- Use HTTPS in production
- Keep uploaded photos directory outside web root if possible
- Regularly backup your database

## File Structure

- `index.php` - Main dashboard
- `login.php` - Authentication
- `save_member.php` - Add/edit members
- `view_member.php` - View member details
- `edit_member.php` - Edit member information
- `delete_member.php` - Remove members
- `mark_paid.php` - Record payments
- `history.php` - Payment history
- `export_csv.php` - Data export
- `style.css` - Stylesheet

## License

[Add your license here]

## Support

[Add your contact/support information here]
