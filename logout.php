<?php
// logout.php - end the session and go back to the login page
require "auth.php";

$_SESSION = [];
session_destroy();

header("Location: index.php?loggedout=1");
exit;
