<?php

namespace App\Models;

use CodeIgniter\Model;

class SpecialityModel extends Model
{
     // Table name in database (singular as shown in screenshot)
     protected $table = 'speciality';
     protected $primaryKey = 'id';
     protected $useAutoIncrement = true;
     protected $returnType = 'array';
     protected $useSoftDeletes = false;
     // Column name for the speciality value is 'speciality' in the DB
     protected $allowedFields = ['speciality'];
     protected $useTimestamps = false;
     // Only validate the speciality field (table has only id and speciality columns)
     protected $validationRules = [
          'speciality' => 'required|string',
     ];
     protected $validationMessages = [];
     protected $skipValidation = false;
}
