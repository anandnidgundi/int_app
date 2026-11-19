<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class ProxyImage extends Controller
{
     public function image()
     {
          // Allow cross-origin access for this proxy
          header('Access-Control-Allow-Origin: *');
          header('Access-Control-Allow-Methods: GET');

          $file = $this->request->getGet('file');
          if (!$file) {
               return $this->response->setStatusCode(400, 'Missing file parameter');
          }
          // sanitize to basename to avoid directory traversal
          $file = basename($file);
          $path = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'signs' . DIRECTORY_SEPARATOR . $file;
          if (!is_file($path) || !file_exists($path)) {
               return $this->response->setStatusCode(404, 'File not found');
          }

          $mime = mime_content_type($path) ?: 'application/octet-stream';
          header('Content-Type: ' . $mime);
          // output the file
          readfile($path);
          exit;
     }
}
