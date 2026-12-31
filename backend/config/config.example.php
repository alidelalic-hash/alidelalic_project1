<?php
/*
 * Configuration TEMPLATE.
 *
 * 1. Copy this file to config.php (same folder).
 * 2. Put your own values into config.php.
 *
 * config.php is listed in .gitignore and must NEVER be committed,
 * because it contains secrets (database password, JWT secret, API keys).
 * This example file IS committed so everybody knows which settings exist.
 */
class Config
{
    public static function DB_HOST()     { return self::get_env('DB_HOST', '127.0.0.1'); }
    public static function DB_PORT()     { return self::get_env('DB_PORT', 3306); }
    public static function DB_NAME()     { return self::get_env('DB_NAME', 'database_name'); }
    public static function DB_USER()     { return self::get_env('DB_USER', 'username'); }
    public static function DB_PASSWORD() { return self::get_env('DB_PASSWORD', ''); }
    public static function JWT_SECRET()   { return self::get_env('JWT_SECRET', ''); }
    public static function JWT_ISSUER()   { return self::get_env('JWT_ISSUER', 'CVer'); }
    public static function JWT_TTL()      { return (int) self::get_env('JWT_TTL', 3600); }
    public static function GITHUB_CLIENT_ID() { return self::get_env('GITHUB_CLIENT_ID', ''); }
    public static function GITHUB_CLIENT_SECRET() { return self::get_env('GITHUB_CLIENT_SECRET', ''); }
    public static function GITHUB_REDIRECT_URI() { return self::get_env('GITHUB_REDIRECT_URI', ''); }

    /**
     * Environment variables (set on the server) win over the default values above.
     */
    public static function get_env($name, $default)
    {
        $value = getenv($name);
        return ($value !== false && trim($value) !== '') ? $value : $default;
    }
}