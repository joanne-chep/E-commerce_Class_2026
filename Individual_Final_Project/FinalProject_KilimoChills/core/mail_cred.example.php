<?php
	// Example email settings.
	// Copy this file to mail_cred.php in the same folder and fill in your own details.
	// Leave SMTP_HOST empty to use the server's PHP mail().
	// Every email is also saved and can be read in Admin > Emails sent.
	// For Gmail: SMTP_HOST "smtp.gmail.com", SMTP_PORT 587, SMTP_SECURE "tls",
	// SMTP_USER your Gmail address, SMTP_PASS a Gmail App password.

	define("MAIL_FROM", "");
	define("MAIL_FROM_NAME", "KilimoChills Solution");

	define("SMTP_HOST", "");     // empty = use PHP mail()
	define("SMTP_PORT", 587);    // 587 for "tls", 465 for "ssl"
	define("SMTP_SECURE", "");   // "tls", "ssl" or ""
	define("SMTP_USER", "");
	define("SMTP_PASS", "");

	// Who gets an email when a new application, booking or message arrives
	// (separate several addresses with commas). Leave empty to skip.
	define("ADMIN_NOTIFY_EMAILS", "");
?>
