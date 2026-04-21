# Kisan Bazaar AI Auto Chatbot - Integration Guide

## Overview
This chatbot provides an AI-powered customer support for Kisan Bazaar farmers marketplace. It uses OpenAI's GPT-3.5 model to generate intelligent responses to user queries.

## Files Created

### Core Files:
1. **chatbot.php** - Main chatbot UI component (floating icon + chat window)
2. **api/send_chat.php** - API endpoint that handles chat messages
3. **config/chatbot_config.php** - Configuration file for API key and settings
4. **create_chat_messages_table.sql** - Database table structure
5. **setup_chatbot_db.php** - Script to create database table

## Quick Setup Guide

### Step 1: Database Setup
The database table has already been created. If you need to recreate it:
- Run `setup_chatbot_db.php` in your browser
- OR import `create_chat_messages_table.sql` via phpMyAdmin

### Step 2: Configure OpenAI API Key
1. Open `config/chatbot_config.php`
2. Find this line:
```
php
define('OPENAI_API_KEY', 'your-api-key-here');
```
3. Replace `'your-api-key-here'` with your actual OpenAI API key

**How to get OpenAI API Key:**
1. Go to https://platform.openai.com/
2. Sign up or Log in
3. Go to API Keys section
4. Create a new Secret Key
5. Copy and paste it in the config file

### Step 3: Include Chatbot in Your Pages
Add this code to your PHP pages (before `</body>` tag):
```
php
<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once 'chatbot.php'; 
?>
```

This has already been added to `index.php`.

## Features

### 1. Floating Chatbot Icon
- Position: Bottom-right corner
- Shows 💬 emoji icon
- Green gradient background
- Click to open chat window

### 2. Chat Window
- Modern UI with Bootstrap styling
- Shows online status
- Displays user and bot messages in different colors
- Timestamp for each message

### 3. Quick Reply Suggestions
When user opens chat, they see quick question buttons:
- How do I place an order?
- What products do you have?
- How does delivery work?
- What are the payment methods?

### 4. Typing Indicator
- Shows "..." animation while AI is thinking
- Provides better user experience

### 5. Message History
- All conversations saved to database
- Can be viewed in `chat_messages` table
- Includes user_id, message, response, timestamp

### 6. Security Features
- Session-based login check (only logged-in users can chat)
- Message length validation (max 1000 characters)
- SQL injection protection using prepared statements
- Secure cURL request to OpenAI API

## Testing the Chatbot

1. Make sure you're logged in to the website
2. Open the home page (index.php)
3. You should see the 💬 icon at bottom-right
4. Click on it to open the chat window
5. Type a message or click a quick suggestion
6. Wait for AI response

## Troubleshooting

### Issue: Chat icon not appearing
**Solution:** 
- Make sure chatbot.php is included in your page
- Check if CHATBOT_ENABLED is set to true in config
- Check browser console for JavaScript errors

### Issue: Getting "Please login" error
**Solution:** 
- The chatbot requires users to be logged in
- For testing, edit chatbot.php and set `$is_logged_in = true;`

### Issue: API not responding
**Solution:**
- Check if OpenAI API key is configured correctly
- Verify you have API credits in your OpenAI account
- Check the error logs in PHP error log

### Issue: Database error
**Solution:**
- Run `setup_chatbot_db.php` to create the table
- Make sure database credentials are correct in config

## Customization

### Change Welcome Message
In `config/chatbot_config.php`:
```
php
define('WELCOME_MESSAGE', 'Your custom welcome message here');
```

### Change AI Personality
In `config/chatbot_config.php`:
```
php
define('AI_SYSTEM_PROMPT', 'Your custom instructions here');
```

### Add More Quick Suggestions
In `chatbot.php`, find the suggestions section and add more buttons:
```
html
<button class="suggestion-btn" onclick="sendQuickMessage('Your question?')">Your question?</button>
```

## Cost Estimation
- GPT-3.5-turbo is very affordable
- Approximately $0.002 per 1,000 tokens
- A typical chatbot exchange costs less than $0.01

## File Structure
```
farmers_market/
├── chatbot.php                    # Chatbot UI component
├── api/
│   └── send_chat.php             # Chat API endpoint
├── config/
│   ├── chatbot_config.php        # Chatbot configuration
│   └── database.php              # Database connection
├── create_chat_messages_table.sql # SQL for chat table
└── setup_chatbot_db.php          # DB setup script
```

## Support
For BCA Project students:
- Add comments to explain each section
- Document any custom changes you make
- Test thoroughly before submission

---
**Note:** This chatbot is for educational purposes (BCA Project). In production, consider:
- Using environment variables for API keys
- Implementing rate limiting
- Adding admin panel to view chat history
- Implementing chat history UI for users
