<?php
// Simple redirect to force viewing the new login page
header('Location: authentication/login.php?v=' . time());
exit;
?>