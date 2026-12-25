<?php
/**
 * Diagnostic endpoint disabled in production to prevent information disclosure.
 */
http_response_code(403);
header('Content-Type: text/plain; charset=utf-8');
exit('403 Forbidden');
