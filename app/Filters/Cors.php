<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class Cors implements FilterInterface
{
     /**
      * Safely get Origin header from the request across CI versions.
      */
     protected function getRequestOrigin($request): string
     {
          try {
               if (is_object($request)) {
                    if (method_exists($request, 'getHeaderLine')) {
                         return (string) $request->getHeaderLine('Origin');
                    }
                    if (method_exists($request, 'getHeader')) {
                         $h = $request->getHeader('Origin');
                         if ($h) {
                              if (method_exists($h, 'getValue')) return (string) $h->getValue();
                              if (method_exists($h, 'getValueString')) return (string) $h->getValueString();
                              return (string) $h;
                         }
                    }
               }
          } catch (\Throwable $e) {
               // ignore and fallback to server variable
          }
          return isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
     }
     public function before(RequestInterface $request, $arguments = null)
     {
          // Specify allowed origins
          $allowedOrigins = [
               'http://localhost:3000',
               'http://localhost:3001',
               'http://localhost:4000',
               'https://checklist.vdcapp.in',
               'http://192.168.10.68:4000',
               'http://192.168.10.68:3000',
               'http://192.168.61.9:3000',
          ];

          // Check the request origin
          $origin = $this->getRequestOrigin($request);

          // Set headers if the origin is allowed
          if (in_array($origin, $allowedOrigins)) {
               header("Access-Control-Allow-Origin: $origin");
               header("Access-Control-Allow-Credentials: true");
          }

          header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Requested-Method, Authorization");
          header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PATCH, PUT, DELETE");
          header("Access-Control-Expose-Headers: Content-Disposition, Content-Type, Content-Length");
          header('Access-Control-Max-Age: 86400');

          if ($_SERVER['REQUEST_METHOD'] == "OPTIONS") {
               header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PATCH, PUT, DELETE");
               header("Access-Control-Expose-Headers: Content-Disposition, Content-Type, Content-Length");
               header('Access-Control-Max-Age: 86400');
               header('Content-Length: 0');
               header('Content-Type: text/plain; charset=UTF-8');
               exit();
          }
     }

     public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
     {
          // Specify allowed origins
          $allowedOrigins = [
               'http://localhost:3000',
               'http://localhost:3001',
               'http://localhost:4000',
               'https://checklist.vdcapp.in',
               'http://192.168.61.9:4000',
               'http://192.168.61.9:3000',
          ];

          // Check the request origin
          $origin = $this->getRequestOrigin($request);

          // Set CORS headers on response
          if (in_array($origin, $allowedOrigins)) {
               $response->setHeader('Access-Control-Allow-Origin', $origin);
               $response->setHeader('Access-Control-Allow-Credentials', 'true');
          }

          $response->setHeader('Access-Control-Allow-Headers', 'X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Requested-Method, Authorization');
          $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS, PATCH, PUT, DELETE');
          $response->setHeader('Access-Control-Expose-Headers', 'Content-Disposition, Content-Type, Content-Length');

          return $response;
     }
}
