<?php
// Language configuration and translation functions

// Supported languages
$supported_languages = [
    'en' => ['name' => 'English', 'code' => 'en', 'flag' => '🇺🇸'],
    'hi' => ['name' => 'हिंदी', 'code' => 'hi', 'flag' => '🇮🇳'],
    'gu' => ['name' => 'ગુજરાતી', 'code' => 'gu', 'flag' => '🇮🇳'],
    'mr' => ['name' => 'मराठी', 'code' => 'mr', 'flag' => '🇮🇳']
];

// Default language
$default_language = 'en';

// Get current language from session or cookie
function get_current_language() {
    global $default_language;
    
    // Check if language is set in session
    if (isset($_SESSION['language'])) {
        return $_SESSION['language'];
    }
    
    // Check if language is set in cookie
    if (isset($_COOKIE['language'])) {
        return $_COOKIE['language'];
    }
    
    // Return default language
    return $default_language;
}

// Set language preference
function set_language($language_code) {
    global $supported_languages;
    
    // Validate language code
    if (array_key_exists($language_code, $supported_languages)) {
        $_SESSION['language'] = $language_code;
        setcookie('language', $language_code, time() + (30 * 24 * 60 * 60), '/'); // 30 days
        return true;
    }
    
    return false;
}

// Handle language change request
if (isset($_GET['lang']) && set_language($_GET['lang'])) {
    // Redirect back to same page without language parameter
    $current_url = strtok($_SERVER['REQUEST_URI'], '?');
    header('Location: ' . $current_url);
    exit();
}

// Translation function
function __($key, $params = []) {
    static $translations = null;
    
    // Load translations if not loaded
    if ($translations === null) {
        $current_language = get_current_language();
        $lang_file = __DIR__ . '/../lang/' . $current_language . '.php';
        
        if (file_exists($lang_file)) {
            $translations = include $lang_file;
        } else {
            // Fallback to English
            $translations = include __DIR__ . '/../lang/en.php';
        }
    }
    
    // Return translation or key if not found
    if (isset($translations[$key])) {
        $translation = $translations[$key];
        
        // Replace parameters if provided
        foreach ($params as $param => $value) {
            $translation = str_replace(':' . $param, $value, $translation);
        }
        
        return $translation;
    }
    
    return $key;
}

// Short alias for translation function
function t($key, $params = []) {
    return __($key, $params);
}
?>
