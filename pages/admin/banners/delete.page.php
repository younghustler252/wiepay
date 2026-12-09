<?php

$method = get_request_method();

if ($method === 'POST') {
    BannerModule_delete();
}
else {
    throw new Exception("404");
}
