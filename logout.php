<?php
session_start();

// Unset all of the session variables
session_unset();

// Destroy the session completely
session_destroy();

// Redirect the user back to the gateway/login page
header("Location: gateway.php");
exit();
?>