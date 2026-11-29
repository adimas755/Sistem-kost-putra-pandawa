<?php
require_once __DIR__ . '/../config.php';

// Destroy session
session_unset();
session_destroy();

// Redirect ke landing page
header("Location: " . BASE_URL . "/");
exit();
