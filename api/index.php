<?php

// Vercel terminates HTTPS before forwarding the request to PHP.
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;

require __DIR__.'/../public/index.php';
