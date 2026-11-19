<?php

namespace App\Models;

use CodeIgniter\Model;

class ConsultantEvaluationModel extends Model
{
     protected $table = 'consultant_evaluation';
     protected $primaryKey = 'id';
     protected $allowedFields = [
          'emp_code',
          'emp_name',
          'quarter',
          'centre',
          'created_by',
          'created_dtm',
          'updated_by',
          'updated_dtm',
          'total_points',
          'total_admin_points',
          'admin_emp_code',
          'admin_name',
          'specialty',
          'timing',
          'year',
          'mobile',
          'employment_type',
          'doj',
          'vdc_exp',
          'dept',
          'overall_comment',
          'is_submitted',
          'is_deleted',
     ];

     protected $returnType = 'array';

     public function getEvaluation($id)
     {
          return $this->find($id);
     }

     public function getEvaluationWithDetails($id)
     {
          $detailModel = new ConsultantEvaluationDetailsModel();
          $questionsModel = new ConsultantEvaluationQuestionsModel();

          $evaluation = $this->find($id);
          if (!$evaluation) {
               return null;
          }

          $details = $detailModel->where('evaluation_id', $id)->findAll();
          foreach ($details as &$d) {
               $q = $questionsModel->find($d['question_id']);
               $d['question'] = $q ?: null;
          }

          $evaluation['details'] = $details;
          return $evaluation;
     }

     public function getEmployeeDetails($empCode)
     {
          $traveldb = \Config\Database::connect('travelapp');
          $defaultdb = \Config\Database::connect();
          // Use the default DB's `employees` table as the primary table so the query runs
          // under the default DB user (which has permission for that DB). Join the
          // travelapp `new_emp_master` table via a fully-qualified name.
          $defaultEmployeesTable = 'employees';
          $traveldbName = $traveldb->database;
          $builder = $defaultdb->table($defaultEmployeesTable . ' e');
          $builder->join($traveldbName . '.new_emp_master c', 'c.emp_code = e.employee_code', 'left');
          // select all columns from employees and new_emp_master
          $builder->select('e.*, c.*');
          // match emp_code in either table to be robust if a record exists only in one
          $builder->where("e.employee_code = '{$empCode}' OR c.emp_code = '{$empCode}'");
          $query = $builder->get();
          return $query->getResultArray();
     }

     public function getConsultantsList()
     {
          // fetch list of consultants having emp_type 'DOCTOR' and is_assessment 'Y' and Active_Inactive 'Active' from employees table

          $travelDB = \Config\Database::connect('travelapp');
          $defaultDB = \Config\Database::connect();
          // fetch list from employees table in defaultDB
          $builder = $defaultDB->table('employees as e');
          $builder->select('e.*');
          $builder->where('e.emp_type', 'DOCTOR');
          $builder->where('e.is_assessment', 'Y');
          $builder->where('e.Active_Inactive', 'Active');

          return $builder->get()->getResultArray();
     }
}
