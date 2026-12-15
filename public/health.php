<?php
// Endpoint health-check ringan (0 query database, 0 session) untuk keep-alive UptimeRobot
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
http_response_code(200);
echo 'ok';
