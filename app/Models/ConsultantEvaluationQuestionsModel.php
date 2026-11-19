<?php

namespace App\Models;

use CodeIgniter\Model;

class ConsultantEvaluationQuestionsModel extends Model
{
     protected $table = 'consultant_evaluation_questions';
     protected $primaryKey = 'id';
     protected $allowedFields = ['question_text', 'display_order', 'is_active', 'created_dtm', 'created_by'];

     protected $returnType = 'array';
}
