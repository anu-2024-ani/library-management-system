<?php
require_once __DIR__ . '/config.php';

// OpenRouter API key. NEVER hard-code it: set OPENROUTER_API_KEY in config/local.php (gitignored)
// or as an environment variable. Leave it empty to run the assistant in offline FAQ mode only.
if (!defined('OPENROUTER_API_KEY')) define('OPENROUTER_API_KEY', cfg('OPENROUTER_API_KEY', ''));
// Define the API URL for OpenRouter chat completions
if (!defined('OPENROUTER_API_URL')) define('OPENROUTER_API_URL', 'https://openrouter.ai/api/v1/chat/completions');
// Define the AI model to use for online responses
if (!defined('OPENROUTER_MODEL')) define('OPENROUTER_MODEL', cfg('OPENROUTER_MODEL', 'openai/gpt-oss-20b:free'));
// Define the default AI mode (offline for FAQ-based responses)
if (!defined('AI_MODE_DEFAULT')) define('AI_MODE_DEFAULT', 'offline');
