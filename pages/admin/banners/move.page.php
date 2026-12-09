<?php

$method = get_request_method();

if ($method === 'POST') {
    BannerModule_move();
}
else {
    throw new Exception("404");
}
