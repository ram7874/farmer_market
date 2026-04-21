# Kisan Bazaar AI Auto Chatbot Help Box - Implementation Plan

## Project Analysis Summary

### Existing Codebase Patterns:
- Database: MySQL with mysqli extension (DB: `farmers_market`)
- Authentication: Session-based (`$_SESSION['user_id']`, `$_SESSION['user_type']`)
- API Pattern: JSON responses with proper headers, POST method validation
- UI Framework: Bootstrap 5 + Font Awesome 6
- Coding Style: Beginner-friendly with comments

### Information Gathered:

1. **config/database.php**: 
   - Host: localhost, DB: farmers_market, User: root, Password: empty
   - Uses mysqli with UTF-8 charset

2. **config/header.php**:
   - Includes Bootstrap 5 CSS, Font Awesome, custom style.css
   - jQuery is NOT included (will use vanilla JS)

3. **config/footer.php**:
   - Includes Bootstrap 5 JS bundle
   - Has existing AJAX patterns for cart functionality

4. **login.php**:
   - Session start at top
   - Redirects if already logged in
   - Shows user_id in session after login

5. **API Pattern (api/add-to-cart.php)**:
   - session_start() at top
   - Include database and functions
   - Header: Content-Type: application/json
   - POST method validation
   - Return JSON response

---

## Implementation Plan

### Files to Create:

1. **chatbot.php** - Chatbot UI component (to be included in footer)
2. **api/send_chat.php** - API endpoint for processing chat messages
3. **config/chatbot_config.php** - Configuration for API key and settings

### Database Changes:

1. Create `chat_messages` table for storing chat history

### Modifications to Existing Files:

1. **config/footer.php** - Include chatbot UI component

---

## Detailed Step-by-Step Plan:

### Step 1: Create Database Table SQL
- File: `create_chat_messages_table.sql`
- Table: `chat_messages`
- Fields: id, user_id, message, response, created_at

### Step 2: Create Chatbot Configuration
- File: `config/chatbot_config.php`
- OpenAI API key configuration
- Database connection for chat

### Step 3: Create Chatbot UI
- File: `chatbot.php`
- Floating chatbot icon (bottom-right)
- Modern chat window with Bootstrap
- Message display area
- Typing indicator
- JavaScript for AJAX calls

### Step 4: Create Chat API Endpoint
- File: `api/send_chat.php`
- Session login check
- Validate input
- Call OpenAI API using cURL
- Save to database
- Return JSON response

### Step 5: Modify Footer to Include Chatbot
- Edit: `config/footer.php`
- Include chatbot.php before closing body tag

### Step 6: Create Integration Guide
- README_CHATBOT.md
- Step-by-step setup instructions
- OpenAI API key获取指南
- Testing instructions

---

## Followup Steps After Implementation:

1. Test the chatbot with a sample message
2. Verify database entries are created
3. Check OpenAI API is called correctly
4. Test with non-logged-in user (should block)
5. Verify typing indicator shows during API call
