<?php 

class UrlFilter{
   
    public array $routes = [];

    public function __construct(array $routes){
        $this->routes = $routes;
    }

    public function addRoute(string $uri, string $class, string $method, array $methods){
        $this->routes[] = [
            'uri' => $uri,
            'method' => $method,
            'methods' => $methods,
            'class' => $class,
        ];
    }

}