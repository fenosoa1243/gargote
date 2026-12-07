<?php
require 'vendor/autoload.php';

Flight::route('/', function () {
    echo 'Hello Flight !';
});

Flight::route('/bonjour/@nom', function ($nom) {
    echo "Bonjour $nom !";
});

Flight::start();