<?php
require __DIR__ . '/../includes/functions.php';
if (!logged_in()) json_out(['ok' => false], 401);
json_out(['ok' => true] + counts());
