<?php
$passText = "Meilleur123";
// $hashedPass = bcrypt($passText, '$2y$10$' . bin2hex(random_bytes(22)));
$hashedPass = password_hash($passText, PASSWORD_BCRYPT);
var_dump($hashedPass);
