<?php
function checkInternetConnectivity()
{
    $connected = @fsockopen("www.google.com", 80);
    if ($connected) {
        fclose($connected);
        echo "yes";
    } else {
        echo 'no';
    }
}
checkInternetConnectivity();
