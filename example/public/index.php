<?php

$app = require dirname(__DIR__) . '/bootstrap.php';
$app->handleRequest(Illuminate\Http\Request::capture());
