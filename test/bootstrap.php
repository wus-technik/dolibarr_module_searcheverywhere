<?php
/**
 * PHPUnit-Bootstrap für searcheverywhere. Suite "unit": ohne Datenbank, die Tests binden ihre Dateien selbst ein.
 */

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

require __DIR__.'/../dev/tools/vendor/autoload.php';
