<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Cross-Origin Resource Sharing (CORS) Configuration
 *
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
 */
class Cors extends BaseConfig
{
     /**
      * The default CORS configuration.
      *
      * @var array{
      *      allowedOrigins: list<string>,
      *      allowedOriginsPatterns: list<string>,
      *      supportsCredentials: bool,
      *      allowedHeaders: list<string>,
      *      exposedHeaders: list<string>,
      *      allowedMethods: list<string>,
      *      maxAge: int,
      *  }
      */
     public array $default = [
          'allowedOrigins' => [
               'http://localhost:3000',
               'http://localhost:3001',
               'http://192.168.61.9:3000',
               'http://192.168.61.9:3001',
               'https://hrms.vdcapp.in'
          ],
          'allowedOriginsPatterns' => [],
          'supportsCredentials' => true,
          'allowedHeaders' => ['Authorization', 'Content-Type', 'X-Requested-With', 'Accept', 'Origin'],
          'exposedHeaders' => [],
          'allowedMethods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
          'maxAge' => 7200,
     ];
}
