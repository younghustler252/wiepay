<?php

$method = get_request_method();

if ($method === 'POST') {
    CatalogueModule_deleteImage();
}
else {
    throw new Exception("404");
}
