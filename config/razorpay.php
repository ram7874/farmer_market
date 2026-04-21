<?php
/**
 * Razorpay Configuration for Farmers Market
 * 
 * IMPORTANT: Replace the keys below with your actual Razorpay keys
 * Get your keys from: https://dashboard.razorpay.com/app/keys
 * 
 * Security Note: This file should NEVER be exposed in public directory
 * The secret key stays on server, only key is used in frontend
 */

// Razorpay API Key ID (starts with rzp_)
// Replace with your actual Key ID from Razorpay Dashboard
$razorpay_key_id = 'rzp_test_SKMIWeFOWO2pxU';

// Razorpay API Key Secret (starts with rzp_)
// This should NEVER be exposed in frontend - only used server-side
$razorpay_key_secret = 'Yhye0p4yf05rDuyrub6gbaei';

// Environment: set to true for production, false for test mode
$razorpay_test_mode = true;

// API Endpoint
if ($razorpay_test_mode) {
    $razorpay_api_url = 'https://api.razorpay.com/v1/';
} else {
    $razorpay_api_url = 'https://api.razorpay.com/v1/';
}

/**
 * Get Razorpay Key ID (for frontend use)
 */
function get_razorpay_key_id() {
    global $razorpay_key_id;
    return $razorpay_key_id;
}

/**
 * Get Razorpay Key Secret (for server-side use only)
 */
function get_razorpay_key_secret() {
    global $razorpay_key_secret;
    return $razorpay_key_secret;
}

/**
 * Get Razorpay API URL
 */
function get_razorpay_api_url() {
    global $razorpay_api_url;
    return $razorpay_api_url;
}
?>
