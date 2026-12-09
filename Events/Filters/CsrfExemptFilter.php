<?php 

// A gateway posting a webhook carries no session and no token, so a module that
// adds one needs a way to opt its route out without touching Core.
class CsrfExemptFilter{

    public array $uris = [];

    public function __construct(array $uris){
        $this->uris = $uris;
    }

    public function exempt(string $uri){
        $this->uris[] = $uri;
    }

    public function covers(string $uri){
        return in_array($uri, $this->uris);
    }

}
