<?php

namespace App\Models;

use CodeIgniter\Model;

class ConsultantRenewalDetailsModel extends Model
{
     protected $table = 'consultant_renewal_details';
     protected $primaryKey = 'id';
     protected $allowedFields = ['renewal_id', 'question_id', 'points', 'comments', 'admin_points', 'admin_comments', 'created_dtm'];

     protected $returnType = 'array';

     public function getByRenewalId($renewalId)
     {
          return $this->where('renewal_id', $renewalId)->findAll();
     }
}
