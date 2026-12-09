<?php

$method = get_request_method();

if ($method === 'GET') {
    BannerModule_image();
}
else {
    throw new Exception("404");
}
