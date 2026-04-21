<?php
/**
 * Kisan Bazaar AI Chatbot Configuration
 * 
 * This file contains the configuration for the AI chatbot including:
 * - OpenAI API key
 * - Database settings for chat history
 * - Chatbot behavior settings
 * 
 * @author BCA Project
 * @version 1.0
 */

// ============================================================
// CONFIGURATION SECTION - EDIT THESE VALUES
// ============================================================

/**
 * OpenAI API Key
 * 
 * How to get your API key:
 * 1. Go to https://platform.openai.com/
 * 2. Sign up or Log in to your account
 * 3. Go to API Keys section (https://platform.openai.com/api-keys)
 * 4. Create a new secret key
 * 5. Copy the key and paste it below (replace 'your-api-key-here')
 * 
 * IMPORTANT: Keep this key secret! Do not share it publicly.
 */
// Include credentials safely
if (file_exists(__DIR__ . '/credentials.php')) {
    require_once __DIR__ . '/credentials.php';
}
if (!defined('OPENAI_API_KEY')) {
    define('OPENAI_API_KEY', 'your-api-key-here');
}

/**
 * OpenAI Model
 * 
 * Available models:
 * - gpt-3.5-turbo: Fast and cheap (recommended for beginners)
 * - gpt-4: More intelligent but expensive
 * - gpt-4-turbo: Latest version with better performance
 */
define('OPENAI_MODEL', 'gpt-3.5-turbo');

/**
 * Maximum tokens for AI response
 * 
 * Controls how long the AI response can be.
 * Higher = longer responses but more API credits used.
 * 500 is a good balance for chatbot responses.
 */
define('MAX_TOKENS', 500);

/**
 * AI Personality/Instructions
 * 
 * This tells the AI how to behave. You can customize this
 * to make the chatbot more specific to your needs.
 */
define('AI_SYSTEM_PROMPT', 'You are a helpful customer support assistant for "Kisan Bazaar", a farmers marketplace. Your role is to help users with:
- Questions about ordering fresh produce
- Information about farmers and their products
- Delivery and payment related queries
- General farming and agricultural questions

Be friendly, helpful, and concise. Provide accurate information about the farmers market. If you dont know something, admit it and suggest contacting support.');

/**
 * Chat temperature
 * 
 * Controls creativity of responses:
 * - 0.0 = More focused and deterministic
 * - 0.7 = Balanced (recommended)
 * - 1.0 = More creative and varied
 */
define('AI_TEMPERATURE', 0.7);

// ============================================================
// DATABASE CONFIGURATION
// ============================================================

// Database host (usually localhost)
define('CHAT_DB_HOST', 'localhost');

// Database username
define('CHAT_DB_USER', 'root');

// Database password (empty by default for XAMPP)
define('CHAT_DB_PASS', '');

// Database name
define('CHAT_DB_NAME', 'farmers_market');

// ============================================================
// CHAT SETTINGS
// ============================================================

// Enable/disable chatbot (set to false to disable)
define('CHATBOT_ENABLED', true);

// Show welcome message on first load
define('SHOW_WELCOME_MESSAGE', true);

// Welcome message text
define('WELCOME_MESSAGE', 'Hello! Welcome to Kisan Bazaar. How can I help you today?');

// ============================================================
// HELPER FUNCTIONS
// ============================================================

/**
 * Get database connection for chat
 * 
 * Creates a new mysqli connection for chat operations.
 * 
 * @return mysqli Database connection
 */
function get_chat_db_connection() {
    $conn = new mysqli(CHAT_DB_HOST, CHAT_DB_USER, CHAT_DB_PASS, CHAT_DB_NAME);
    
    if ($conn->connect_error) {
        error_log("Chat database connection failed: " . $conn->connect_error);
        return null;
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

/**
 * Check if OpenAI API key is configured
 * 
 * @return bool True if configured, false otherwise
 */
function is_api_key_configured() {
    return defined('OPENAI_API_KEY') && OPENAI_API_KEY !== 'your-api-key-here' && !empty(OPENAI_API_KEY);
}
?>
