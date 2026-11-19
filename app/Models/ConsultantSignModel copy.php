<?php

namespace App\Models;

use CodeIgniter\Model;

class ConsultantSignModel extends Model
{
     protected $table = 'consultant_sign';
     protected $primaryKey = 'id';
     protected $allowedFields = ['emp_code', 'file_url', 'created_dtm'];
     protected $returnType = 'array';
     protected $useTimestamps = false;

     /**
      * Insert a new sign record. If created_dtm is not provided, set it to now.
      * @param array $data
      * @return int|false insert ID or false
      */
     public function createSign(array $data)
     {
          if (empty($data['created_dtm'])) {
               $data['created_dtm'] = date('Y-m-d H:i:s');
          }
          return $this->insert($data);
     }

     /**
      * Get a sign record by its id
      * @param int $id
      * @return array|null
      */
     public function getById(int $id)
     {
          return $this->asArray()->where('id', $id)->first();
     }

     /**
      * Get sign records for an employee
      * @param string|int $empCode
      * @return array
      */
     public function getByEmpCode($empCode)
     {
          return $this->asArray()->where('emp_code', $empCode)->orderBy('created_dtm', 'DESC')->findAll();
     }

     /**
      * Delete a sign by id
      * @param int $id
      * @return bool
      */
     public function deleteById(int $id)
     {
          return (bool) $this->delete($id);
     }

     /**
      * Delete all signs for an employee
      * @param string|int $empCode
      * @return int number of rows deleted
      */
     public function deleteByEmpCode($empCode)
     {
          return $this->where('emp_code', $empCode)->delete();
     }
}
