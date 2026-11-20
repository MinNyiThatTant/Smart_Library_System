
<?php

$password = "staff12345";

$hash = password_hash($password, PASSWORD_BCRYPT);

echo "New Password: " . $password . "<br>";
echo "New Hash: " . $hash;

?>
