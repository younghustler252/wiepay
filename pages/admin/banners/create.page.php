<?php

$method = get_request_method();

if ($method === 'POST') {
    BannerModule_create();
}
else {
    throw new Exception("404");
}
