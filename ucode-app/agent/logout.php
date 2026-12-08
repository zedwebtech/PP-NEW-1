<?php
require_once __DIR__ . '/auth.php';
agent_logout();
header('Location: login.php');
exit;
