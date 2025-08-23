<?php
$stored_hash = '$2y$10$s68EqkkFrajwDNBjUXhcBewQAcy./mj/rHbuWV8qHfAUfEykw5kZK';
$password = '123';
echo password_verify($password, $stored_hash) ? "Correcto" : "Incorrecto";
?>