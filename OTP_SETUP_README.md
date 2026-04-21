# 🔐 OTP-Based Password Reset System - Setup Guide

## Overview
This OTP-based password reset system provides a secure way for users to reset their passwords using a 6-digit OTP sent via email or SMS.

## 📁 Files Created/Modified

### Database
- `create_password_reset_otp_table.sql` - Creates the OTP storage table

### Backend API Files
- `send_otp.php` - Generates and sends 6-digit OTP
- `verify_otp.php` - Validates OTP with brute-force protection

### Frontend Pages
- `forgot-password.php` - Modified to request OTP
- `verify-otp.php` - New page for OTP verification
- `reset-password.php` - Modified to work with OTP verification

### Language Files
- `lang/en.php` - Added OTP-related translations

## 🗄️ Database Setup

### Step 1: Create the OTP Table
Run this SQL command in your MySQL database:

```sql
-- Create password_reset_otp table for OTP-based forgot password functionality
CREATE TABLE IF NOT EXISTS password_reset_otp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    otp_type ENUM('email', 'sms') DEFAULT 'email',
    expires_at DATETIME NOT NULL,
    attempts INT DEFAULT 0,
    verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_otp_code (otp_code),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Or import the file:
```bash
mysql -u root -p farmers_market < create_password_reset_otp_table.sql
```

## 🔧 Configuration

### Email Setup (PHPMailer)
To enable email OTP delivery, install PHPMailer:

```bash
composer require phpmailer/phpmailer
```

Then update `send_otp.php`:
1. Uncomment the PHPMailer code block
2. Configure your SMTP settings:
   - Host: Your SMTP server (e.g., smtp.gmail.com)
   - Username: Your email address
   - Password: Your app-specific password
   - Port: 587 (TLS) or 465 (SSL)

### SMS Setup
To enable SMS OTP delivery, integrate with an SMS gateway like:
- Twilio
- MSG91
- Fast2SMS
- Textlocal

Update the `sendOTPSMS()` function in `send_otp.php` with your SMS provider's API.

## 🚀 How It Works

### Flow Diagram:
```
1. User clicks "Forgot Password"
   ↓
2. Enters email/mobile on forgot-password.php
   ↓
3. Clicks "Send OTP"
   ↓
4. send_otp.php generates 6-digit OTP
   - Stores in database with 5-min expiry
   - Sends via email/SMS
   ↓
5. User redirected to verify-otp.php
   ↓
6. User enters 6-digit OTP
   ↓
7. verify_otp.php validates:
   - Checks expiry (5 minutes)
   - Matches with database
   - Prevents brute-force (max 3 attempts)
   ↓
8. On success, user redirected to reset-password.php
   ↓
9. User sets new password
   ↓
10. Password hashed with password_hash()
    ↓
11. All OTP data cleared, user can login
```

## 🛡️ Security Features

### 1. OTP Security
- **6-digit numeric OTP** - Easy to enter, hard to guess (1 in 1,000,000 chance)
- **5-minute expiry** - OTP becomes invalid after timeout
- **Single use** - OTP cannot be reused once verified
- **Auto-cleanup** - Expired OTPs are deleted from database

### 2. Brute-Force Protection
- **Max 3 attempts** per OTP
- After 3 failed attempts, OTP is invalidated
- User must request new OTP

### 3. Rate Limiting
- **60-second cooldown** between OTP requests
- Prevents spam and abuse

### 4. Session Security
- OTP verification stored in session
- **10-minute window** to reset password after verification
- All sessions cleared after successful password reset

### 5. Password Security
- **password_hash()** with bcrypt algorithm
- Minimum 8 characters required
- Secure comparison to prevent timing attacks

## 📝 API Endpoints

### 1. Send OTP
**Endpoint:** `POST send_otp.php`

**Request:**
```json
{
    "identifier": "user@example.com",
    "type": "email"
}
```

**Response:**
```json
{
    "success": true,
    "message": "OTP sent successfully",
    "expires_in": 300
}
```

### 2. Verify OTP
**Endpoint:** `POST verify_otp.php`

**Request:**
```json
{
    "otp": "123456"
}
```

**Response:**
```json
{
    "success": true,
    "message": "OTP verified successfully",
    "redirect": "reset-password.php"
}
```

## 🧪 Testing

### Development Mode
In development, OTPs are logged to files:
- `otp_log.txt` - Email OTPs
- `otp_sms_log.txt` - SMS OTPs

Check these files to see the generated OTPs during testing.

### Test Flow:
1. Go to `forgot-password.php`
2. Enter a registered email
3. Click "Send OTP"
4. Check `otp_log.txt` for the OTP
5. Enter OTP on `verify-otp.php`
6. Set new password on `reset-password.php`

## 🌐 Language Support

The system supports multiple languages. Add translations to:
- `lang/en.php` (English)
- `lang/hi.php` (Hindi)
- `lang/gu.php` (Gujarati)
- `lang/mr.php` (Marathi)

Key translation keys:
- `enter_email_or_mobile`
- `send_otp`
- `verify_otp`
- `otp_sent_to`
- `resend_otp`

## ⚠️ Production Checklist

Before deploying to production:

- [ ] Install and configure PHPMailer for email
- [ ] Set up SMS gateway for mobile OTP
- [ ] Enable HTTPS for all pages
- [ ] Remove or secure `otp_log.txt` and `otp_sms_log.txt`
- [ ] Set up proper error logging (not display)
- [ ] Configure rate limiting at server level (nginx/apache)
- [ ] Add CAPTCHA for additional security
- [ ] Test with multiple users and edge cases
- [ ] Set up monitoring for failed OTP attempts

## 🐛 Troubleshooting

### OTP Not Received
- Check `otp_log.txt` for generated OTP
- Verify email/SMS configuration
- Check spam/junk folders
- Ensure user exists in database

### "Session Expired" Error
- OTP must be verified within 5 minutes
- Password must be reset within 10 minutes of verification
- Check server time is correct

### "Too Many Attempts" Error
- Wait for OTP to expire (5 minutes)
- Request new OTP after cooldown (60 seconds)

### Database Errors
- Ensure `password_reset_otp` table exists
- Check foreign key constraint with `users` table
- Verify database user has proper permissions

## 📞 Support

For issues or questions:
1. Check the error logs
2. Review the browser console for JavaScript errors
3. Verify database connectivity
4. Ensure all files are properly uploaded

## 🔒 Security Best Practices

1. **Never expose OTP in API responses** (except in development)
2. **Use HTTPS** for all password reset pages
3. **Implement account lockout** after multiple failed reset attempts
4. **Log all password reset attempts** for audit
5. **Notify users** when password is changed
6. **Invalidate all sessions** when password is reset
7. **Use strong password requirements**
8. **Regular security audits** of the codebase

---

**Note:** This system is designed for educational and small-scale use. For enterprise applications, consider additional security measures like 2FA, hardware tokens, or integration with identity providers.
