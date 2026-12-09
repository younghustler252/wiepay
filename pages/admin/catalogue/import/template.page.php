<?php

$method = get_request_method();

if ($method === 'GET') {
    CatalogueModule_importTemplate();
}
else {
    throw new Exception("404");
}
