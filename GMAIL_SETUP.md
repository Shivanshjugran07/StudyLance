# Gmail SMTP Setup Guide for StudyLance

## Overview
This guide will help you configure Gmail SMTP settings to send email notifications when freelancers are hired.

## Step 1: Enable 2-Factor Authentication
1. Go to your Google Account: https://myaccount.google.com/
2. Click on "Security"
3. Enable "2-Step Verification" if not already enabled

## Step 2: Create App Password
1. After enabling 2FA, go to: https://myaccount.google.com/apppasswords
2. Select "Mail" from the app dropdown
3. Select "Other (Custom name)" and type "StudyLance"
4. Click "Generate"
5. Copy the 16-character password (this is your App Password)

## Step 3: Update Email Configuration
1. Open `email_config.php` in your project
2. Update these lines with your credentials:

```php
define('EMAIL_USERNAME', 'your-actual-gmail@gmail.com');     // Your Gmail address
define('EMAIL_PASSWORD', 'your-16-character-app-password');  // Your App Password
define('EMAIL_FROM', 'your-actual-gmail@gmail.com');        // Same as username
```

## Step 4: Test the Configuration
1. Make sure XAMPP Apache is running
2. Access your StudyLance application
3. Test by accepting a proposal as a client
4. Check both client and freelancer emails

## Important Notes
- **Never use your regular Gmail password** - always use App Passwords
- App Passwords work only with 2-Factor Authentication enabled
- Keep your App Password secure and don't share it
- If you change your Gmail password, you'll need to generate a new App Password

## Troubleshooting
- **Emails not sending**: Check if you're using the correct App Password
- **Authentication failed**: Ensure 2FA is enabled and App Password is correct
- **Connection timeout**: Check if your firewall allows SMTP connections
- **Spam folder**: Check spam/junk folders if emails aren't in inbox

## Email Notifications Included
1. **Client Notification**: When they successfully hire a freelancer
2. **Freelancer Notification**: When their proposal is accepted
3. Both emails include project details and contact information

## Security Best Practices
- Use a dedicated Gmail account for the application
- Regularly rotate App Passwords
- Monitor email sending activity
- Enable email forwarding to your main account if needed
