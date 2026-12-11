<?php

// app/src/index.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Lib\Http\Request;
use App\Lib\Http\Router;

try {
    $request = new Request();
    $router = new Router();
    $response = $router->main($request);
} catch (\Throwable $e) {
    $response = new App\Lib\Http\Response();
    $response->statusCode = 500;
    $response->content = $e->getMessage();
}
header('Content-Type: application/json');
http_response_code($response->statusCode);
echo $response->content;
