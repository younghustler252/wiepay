<?php

$method = get_request_method();

if ($method === 'POST') {
    BannerModule_update();
}
else {
    throw new Exception("404");
}
