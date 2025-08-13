<?php

require_once __DIR__ . '/Env.php';

/**
 * Application Configuration
 * Centralized configuration management using environment variables
 */
class Config {
    private static $config = [];
    private static $loaded = false;

    /**
     * Load configuration from environment variables
     */
    public static function load() {
        if (self::$loaded) {
            return;
        }

        // Load environment variables first
        Env::load();

        // Application settings
        self::$config = [
            'app' => [
                'env' => Env::get('APP_ENV', 'development'),
                'debug' => Env::getBool('APP_DEBUG', true),
                'url' => Env::get('APP_URL', 'http://localhost:8080'),
                'key' => Env::get('APP_KEY', 'dev-secret-key-change-in-production'),
            ],

            'database' => [
                'host' => Env::get('DB_HOST', 'db'),
                'name' => Env::get('DB_NAME', 'test_db'),
                'user' => Env::get('DB_USER', 'testuser'),
                'pass' => Env::get('DB_PASS', 'testpass'),
                'charset' => Env::get('DB_CHARSET', 'utf8'),
            ],

            'security' => [
                'session_lifetime' => Env::getInt('SESSION_LIFETIME', 120),
                'csrf_token_lifetime' => Env::getInt('CSRF_TOKEN_LIFETIME', 3600),
            ],

            'api' => [
                'rate_limit' => Env::getInt('API_RATE_LIMIT', 100),
                'rate_window' => Env::getInt('API_RATE_WINDOW', 3600),
            ],

            'upload' => [
                'max_size' => Env::getInt('MAX_UPLOAD_SIZE', 10485760), // 10MB
                'allowed_extensions' => explode(',', Env::get('ALLOWED_EXTENSIONS', 'jpg,jpeg,png,gif,webp')),
            ],

            'cache' => [
                'driver' => Env::get('CACHE_DRIVER', 'file'),
                'lifetime' => Env::getInt('CACHE_LIFETIME', 3600),
            ],

            'logging' => [
                'level' => Env::get('LOG_LEVEL', 'info'),
                'file' => Env::get('LOG_FILE', '/var/log/app.log'),
            ],
        ];

        self::$loaded = true;
    }

    /**
     * Get configuration value using dot notation
     * Example: Config::get('database.host') or Config::get('app.debug')
     */
    public static function get($key, $default = null) {
        if (!self::$loaded) {
            self::load();
        }

        $keys = explode('.', $key);
        $value = self::$config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * Set configuration value
     */
    public static function set($key, $value) {
        if (!self::$loaded) {
            self::load();
        }

        $keys = explode('.', $key);
        $config = &self::$config;

        foreach ($keys as $k) {
            if (!isset($config[$k])) {
                $config[$k] = [];
            }
            $config = &$config[$k];
        }

        $config = $value;
    }

    /**
     * Check if configuration key exists
     */
    public static function has($key) {
        return self::get($key) !== null;
    }

    /**
     * Get all configuration
     */
    public static function all() {
        if (!self::$loaded) {
            self::load();
        }
        return self::$config;
    }

    /**
     * Check if application is in debug mode
     */
    public static function isDebug() {
        return self::get('app.debug', false);
    }

    /**
     * Check if application is in production
     */
    public static function isProduction() {
        return self::get('app.env') === 'production';
    }

    /**
     * Check if application is in development
     */
    public static function isDevelopment() {
        return self::get('app.env') === 'development';
    }
}
