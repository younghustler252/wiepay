<?php

$method = get_request_method();

if ($method === 'POST') {
    BannerModule_setStatus();
}
else {
    throw new Exception("404");
}
