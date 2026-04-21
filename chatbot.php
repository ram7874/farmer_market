<?php
/**
 * Kisan Bazaar AI Chatbot UI Component
 * Version with Quick Reply Suggestions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include chatbot configuration (suppress errors temporarily)
$chatbot_config_loaded = @include_once 'config/chatbot_config.php';

// Set defaults if config not loaded
if (!$chatbot_config_loaded || !defined('WELCOME_MESSAGE')) {
    define('WELCOME_MESSAGE', 'Hello! Welcome to Kisan Bazaar. How can I help you today?');
}
if (!$chatbot_config_loaded || !defined('CHATBOT_ENABLED')) {
    define('CHATBOT_ENABLED', true);
}

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Guest';

// Force enable for testing
$is_logged_in = true;
?>

<!-- Chatbot HTML -->
<div class="chatbot-icon" id="chatbotIcon" title="Chat with us!">
    <span style="font-size: 28px;">💬</span>
</div>

<div class="chatbot-window" id="chatbotWindow">
    <div class="chatbot-header">
        <div class="chatbot-header-info">
            <img src="assets/images/kisan.jpg" alt="Kisan Bazaar" class="chatbot-avatar">
            <div>
                <h6 class="mb-0">Kisan Bazaar Support</h6>
                <small><span class="text-success">●</span> Online</small>
            </div>
        </div>
        <button class="chatbot-close" id="chatbotClose">
            <span style="color: white; font-size: 20px;">✕</span>
        </button>
    </div>

    <div class="chatbot-messages" id="chatbotMessages"></div>

    <!-- Quick Reply Suggestions -->
    <div class="chatbot-suggestions" id="chatbotSuggestions">
        <p class="suggestion-label">Quick Questions:</p>
        <div class="suggestion-buttons">
            <button class="suggestion-btn" onclick="sendQuickMessage('How do I place an order?')">How do I place an order?</button>
            <button class="suggestion-btn" onclick="sendQuickMessage('What products do you have?')">What products do you have?</button>
            <button class="suggestion-btn" onclick="sendQuickMessage('How does delivery work?')">How does delivery work?</button>
            <button class="suggestion-btn" onclick="sendQuickMessage('What are the payment methods?')">What are the payment methods?</button>
        </div>
    </div>

    <div class="chatbot-typing" id="chatbotTyping" style="display: none;">
        <span>●</span><span>●</span><span>●</span>
    </div>

    <div class="chatbot-input-area">
        <input type="text" class="chatbot-input" id="chatbotInput" placeholder="Type your message...">
        <button class="chatbot-send" id="chatbotSend">
            <span style="font-size: 16px;">➤</span>
        </button>
    </div>
</div>

<!-- Chatbot CSS -->
<style>
.chatbot-icon {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #28a745, #20c997);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
    z-index: 9999;
    transition: all 0.3s ease;
}

.chatbot-icon:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.6);
}

.chatbot-icon.hidden {
    display: none;
}

.chatbot-window {
    position: fixed;
    bottom: 100px;
    right: 30px;
    width: 380px;
    height: 500px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    z-index: 9999;
    display: none;
    flex-direction: column;
    overflow: hidden;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
}

.chatbot-window.show {
    display: flex;
    animation: slideUp 0.3s ease;
}

@keyframes slideUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.chatbot-header {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chatbot-header-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.chatbot-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid white;
}

.chatbot-header h6 {
    font-weight: 600;
    font-size: 14px;
    margin: 0;
}

.chatbot-close {
    background: none;
    border: none;
    color: white;
    font-size: 20px;
    cursor: pointer;
    padding: 5px;
    border-radius: 50%;
}

.chatbot-close:hover {
    background: rgba(255, 255, 255, 0.2);
}

.chatbot-messages {
    flex: 1;
    padding: 15px;
    overflow-y: auto;
    background: #f8f9fa;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.chat-message {
    max-width: 80%;
    padding: 10px 14px;
    border-radius: 15px;
    font-size: 14px;
    line-height: 1.5;
    word-wrap: break-word;
}

.chat-message.user {
    align-self: flex-end;
    background: #28a745;
    color: white;
    border-bottom-right-radius: 3px;
}

.chat-message.bot {
    align-self: flex-start;
    background: white;
    color: #333;
    border-bottom-left-radius: 3px;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.chat-message .message-time {
    font-size: 10px;
    opacity: 0.7;
    margin-top: 5px;
    text-align: right;
}

/* Quick Reply Suggestions Styles */
.chatbot-suggestions {
    padding: 10px 15px;
    background: #f0f8f0;
    border-top: 1px solid #e0e0e0;
    display: none;
}

.chatbot-suggestions.show {
    display: block;
}

.suggestion-label {
    font-size: 12px;
    color: #666;
    margin: 0 0 8px 0;
}

.suggestion-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.suggestion-btn {
    background: white;
    border: 1px solid #28a745;
    color: #28a745;
    padding: 6px 10px;
    border-radius: 15px;
    font-size: 11px;
    cursor: pointer;
    transition: all 0.2s;
}

.suggestion-btn:hover {
    background: #28a745;
    color: white;
}

.chatbot-typing {
    padding: 10px 15px;
    background: white;
    border-radius: 15px;
    margin: 0 15px 10px;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
}

.chatbot-typing span {
    width: 8px;
    height: 8px;
    background: #28a745;
    border-radius: 50%;
    margin: 0 2px;
    animation: typing 1.4s infinite ease-in-out;
}

.chatbot-typing span:nth-child(1) { animation-delay: 0s; }
.chatbot-typing span:nth-child(2) { animation-delay: 0.2s; }
.chatbot-typing span:nth-child(3) { animation-delay: 0.4s; }

@keyframes typing {
    0%, 60%, 100% { transform: translateY(0); opacity: 0.6; }
    30% { transform: translateY(-5px); opacity: 1; }
}

.chatbot-input-area {
    padding: 15px;
    background: white;
    border-top: 1px solid #eee;
    display: flex;
    gap: 10px;
}

.chatbot-input {
    flex: 1;
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 25px;
    font-size: 14px;
    outline: none;
}

.chatbot-input:focus {
    border-color: #28a745;
}

.chatbot-send {
    width: 45px;
    height: 45px;
    border: none;
    background: #28a745;
    color: white;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.chatbot-send:hover {
    background: #218838;
}

.chatbot-messages::-webkit-scrollbar {
    width: 6px;
}

.chatbot-messages::-webkit-scrollbar-track {
    background: #f1f1f1;
}

.chatbot-messages::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 3px;
}

.chatbot-error {
    background: #dc3545;
    color: white;
    padding: 10px;
    border-radius: 10px;
    text-align: center;
    font-size: 13px;
    margin: 10px;
}

@media (max-width: 480px) {
    .chatbot-window {
        width: calc(100% - 20px);
        right: 10px;
        bottom: 90px;
        height: calc(100vh - 150px);
    }
    
    .chatbot-icon {
        bottom: 20px;
        right: 20px;
    }
}
</style>

<!-- Chatbot JavaScript -->
<script>
(function() {
    // Wait for DOM to be ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initChatbot);
    } else {
        initChatbot();
    }

    function initChatbot() {
        // Get DOM elements
        var chatbotIcon = document.getElementById('chatbotIcon');
        var chatbotWindow = document.getElementById('chatbotWindow');
        var chatbotClose = document.getElementById('chatbotClose');
        var chatbotMessages = document.getElementById('chatbotMessages');
        var chatbotInput = document.getElementById('chatbotInput');
        var chatbotSend = document.getElementById('chatbotSend');
        var chatbotTyping = document.getElementById('chatbotTyping');
        var chatbotSuggestions = document.getElementById('chatbotSuggestions');

        // Check if elements exist
        if (!chatbotIcon || !chatbotWindow) {
            console.log('Chatbot: Elements not found in DOM');
            return;
        }

        console.log('Chatbot: Initializing...');

        // Welcome message
        var welcomeText = 'Hello! Welcome to Kisan Bazaar. How can I help you today?';

        // Toggle chat window
        chatbotIcon.onclick = function() {
            chatbotWindow.classList.add('show');
            chatbotIcon.classList.add('hidden');
            chatbotInput.focus();
            
            if (chatbotMessages.children.length === 0) {
                addMessage(welcomeText, 'bot');
                // Show suggestions after welcome message
                setTimeout(function() {
                    chatbotSuggestions.classList.add('show');
                }, 500);
            }
        };

        // Close chat window
        chatbotClose.onclick = function() {
            chatbotWindow.classList.remove('show');
            chatbotIcon.classList.remove('hidden');
        };

        // Send message on button click
        chatbotSend.onclick = sendMessage;

        // Send message on Enter key
        chatbotInput.onkeypress = function(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        };

        // Add message to chat
        function addMessage(text, sender) {
            var messageDiv = document.createElement('div');
            messageDiv.className = 'chat-message ' + sender;
            
            var now = new Date();
            var timeString = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            
            messageDiv.innerHTML = text + '<div class="message-time">' + timeString + '</div>';
            
            chatbotMessages.appendChild(messageDiv);
            chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }

        // Show typing indicator
        function showTyping() {
            chatbotTyping.style.display = 'flex';
            chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }

        // Hide typing indicator
        function hideTyping() {
            chatbotTyping.style.display = 'none';
        }

        // Hide suggestions
        function hideSuggestions() {
            chatbotSuggestions.classList.remove('show');
        }

        // Send message to server
        function sendMessage() {
            var message = chatbotInput.value.trim();
            
            if (!message) {
                return;
            }

            // Hide suggestions after user sends a message
            hideSuggestions();

            // Disable input while sending
            chatbotInput.disabled = true;
            chatbotSend.disabled = true;

            // Add user message to chat
            addMessage(message, 'user');
            chatbotInput.value = '';

            // Show typing indicator
            showTyping();

            // Send AJAX request
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'api/send_chat.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    hideTyping();
                    
                    if (xhr.status === 200) {
                        try {
                            var data = JSON.parse(xhr.responseText);
                            if (data.success) {
                                addMessage(data.response, 'bot');
                            } else {
                                showError(data.message || 'Sorry, something went wrong.');
                            }
                        } catch(e) {
                            showError('Invalid response from server.');
                        }
                    } else {
                        showError('Network error. Please try again.');
                    }
                    
                    // Re-enable input
                    chatbotInput.disabled = false;
                    chatbotSend.disabled = false;
                    chatbotInput.focus();
                }
            };
            
            xhr.send('message=' + encodeURIComponent(message));
        }

        // Show error message
        function showError(msg) {
            var errorDiv = document.createElement('div');
            errorDiv.className = 'chatbot-error';
            errorDiv.textContent = msg;
            chatbotMessages.appendChild(errorDiv);
            chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }

        // Make sendQuickMessage available globally
        window.sendQuickMessage = function(message) {
            chatbotInput.value = message;
            sendMessage();
        };
    }
})();
</script>
