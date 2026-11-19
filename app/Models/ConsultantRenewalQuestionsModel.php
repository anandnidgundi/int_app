<?php

namespace App\Models;

use CodeIgniter\Model;

class ConsultantRenewalQuestionsModel extends Model
{
     protected $table = 'consultant_renewal_questions';
     protected $primaryKey = 'id';
     protected $allowedFields = ['question_text', 'display_order', 'is_active', 'created_dtm', 'created_by'];

     protected $returnType = 'array';
}
