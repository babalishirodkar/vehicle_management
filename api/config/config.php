<?php
$databaseUrl = getenv('DATABASE_URL');
$databaseParts = is_string($databaseUrl) && $databaseUrl !== '' ? parse_url($databaseUrl) : false;
$databasePath = is_array($databaseParts) ? ltrim((string)($databaseParts['path'] ?? ''), '/') : '';

define('DB_HOST', getenv('DB_HOST') ?: (is_array($databaseParts) ? (string)($databaseParts['host'] ?? 'localhost') : 'localhost'));
define('DB_USER', getenv('DB_USER') ?: (is_array($databaseParts) && isset($databaseParts['user']) ? rawurldecode($databaseParts['user']) : 'root'));
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : (is_array($databaseParts) && isset($databaseParts['pass']) ? rawurldecode($databaseParts['pass']) : ''));
define('DB_NAME', getenv('DB_NAME') ?: ($databasePath !== '' ? rawurldecode($databasePath) : 'vehicle_agency'));
define('DB_PORT', max(1, min(65535, (int)(getenv('DB_PORT') ?: (is_array($databaseParts) ? ($databaseParts['port'] ?? 3306) : 3306)))));

define('ALLOWED_ORIGIN', getenv('ALLOWED_ORIGIN') ?: '*');

define('JWT_SECRET', getenv('JWT_SECRET') ?: 'a7cb1f78d5686712eec54fd36c7d902f81c3ee0b484bfd88fc3a3cf28261856d');
define('JWT_TTL', 86400);
define('JWT_ISSUER', 'vehicle-agency-api');
define('JWT_AUDIENCE', 'vehicle-agency-app');
define('REFRESH_TTL_DAYS', 30);

define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_MINUTES', 15);

define('MAIL_FROM', getenv('MAIL_FROM') ?: 'no-reply@example.com');
define('UPLOAD_DIR', __DIR__ . '/../uploads');
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024);
define('GOOGLE_MAPS_API_KEY', getenv('GOOGLE_MAPS_API_KEY') ?: '');

date_default_timezone_set('UTC');
