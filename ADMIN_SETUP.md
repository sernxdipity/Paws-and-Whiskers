# Paws & Whiskers — Administrator Setup Guide

## Initial Administrator Account Setup

The submitted database contains no preconfigured user accounts
or passwords for security reasons.

To create an administrator account:

1. Import `Database/paws_whiskers.sql` into the
   `paws_whiskers` MySQL database.

2. Configure `config/db_connect.php` using
   `config/db_connect.example.php` as a reference.

3. Start Apache and MySQL.

4. Open the website's `register.php` page.

5. Register a new account using an email address and
   a strong password of your choice.

6. Open phpMyAdmin and select the `paws_whiskers`
   database.

7. Open the SQL tab and execute the following query,
   replacing the email address with the account
   registered in Step 5:

   UPDATE users
   SET Role = 'Admin'
   WHERE Email = 'your-email@example.com'
     AND Role = 'Customer';

8. Verify that the account has the Admin role:

   SELECT UserID, FullName, Email, Role
   FROM users
   WHERE Email = 'your-email@example.com';

9. Open `admin_login.php` and log in using the
   email address and password created in Step 5.

## Security Notes

- Public registration creates Customer accounts only.
- Administrator access is restricted by backend role checks.
- Administrator passwords are stored as password hashes.
- Administrator role assignment must be performed by
  someone with authorized database access.
- No default administrator credentials are included.