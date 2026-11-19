<?php

namespace App\Models;

use CodeIgniter\Model;

class ConsultantEvaluationDetailsModel extends Model
{
     protected $table = 'consultant_evaluation_details';
     protected $primaryKey = 'id';
     protected $allowedFields = ['evaluation_id', 'question_id', 'points', 'comments', 'admin_points', 'admin_comments', 'created_dtm'];

     protected $returnType = 'array';

     public function getByEvaluationId($evaluationId)
     {
          return $this->where('evaluation_id', $evaluationId)->findAll();
     }
}
