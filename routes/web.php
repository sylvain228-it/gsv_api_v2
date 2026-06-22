<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/check_pass', function () {
    $password = 'adminadmin';
    $hash = '$2a$10$tHuKKjveCraBMKdtq3OnluOCmx0VQ/KXMnEyzTAV58tm5oN6H/8O6';
    $hashed =  password_hash("admin", PASSWORD_BCRYPT);
    return response("pass $hashed");
    // return password_verify($password, $hash) ? 'OK' : 'NON';
});
