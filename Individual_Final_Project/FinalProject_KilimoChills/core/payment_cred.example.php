<?php
	// Example Paystack settings.
	// Copy this file to payment_cred.php in the same folder and paste your own keys.
	// Keys come from a Paystack account registered in Kenya
	// (Paystack dashboard > Settings > API Keys & Webhooks).
	// Test keys start with pk_test_ and sk_test_, no real money moves.

	define("PAYSTACK_PUBLIC_KEY", "");
	define("PAYSTACK_SECRET_KEY", "");

	// All prices and payments on the site are in Kenyan shillings
	define("CURRENCY", "KES");

	// Only used to show rough US dollar figures next to KES prices
	define("USD_TO_KES", 129);
?>
