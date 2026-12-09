<?php

$method = get_request_method();

if ($method === 'POST') {
    CatalogueModule_uploadImage();
}
else {
    throw new Exception("404");
}
