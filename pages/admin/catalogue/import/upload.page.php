<?php

$method = get_request_method();

if ($method === 'POST') {
    CatalogueModule_importUpload();
}
else {
    throw new Exception("404");
}
