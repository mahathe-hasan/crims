<?php
/**
 * Public admin creation has been permanently disabled for security.
 * Admin accounts must never be created through a public web endpoint.
 */
http_response_code(403);
header('Content-Type: text/plain; charset=utf-8');
exit('403 Forbidden: Admin setup endpoint is disabled.');
