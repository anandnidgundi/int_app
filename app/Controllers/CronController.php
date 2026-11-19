<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\CronPunchModel;
use Config\Database;

class CronController extends BaseController
{
     public function syncPunches()
     {
          $cronModel = new CronPunchModel();

          $defaultDB   = Database::connect(); // employees + cron_punch_list
          $secondaryDB = Database::connect('secondary');

          // Get employee codes
          $employeeCodes = $defaultDB->table('employees')
               ->select('employee_code')
               ->get()
               ->getResultArray();

          $employeeCodes = array_column($employeeCodes, 'employee_code');

          if (empty($employeeCodes)) {
               return $this->response->setJSON([
                    'status' => false,
                    'message' => 'No employees found.'
               ]);
          }

          // Last synced record
          $lastRecord = $cronModel
               ->orderBy('LogDate', 'DESC')
               ->orderBy('id', 'DESC')
               ->first();

          $builder = $secondaryDB->table('new_punch_list');

          if (!empty($lastRecord)) {
               $builder->groupStart()
                    ->where('LogDate >', $lastRecord['LogDate'])
                    ->orGroupStart()
                    ->where('LogDate', $lastRecord['LogDate'])
                    ->where('id >', $lastRecord['id'])
                    ->groupEnd()
                    ->groupEnd();
          }

          // Only employees existing in employees table
          $builder->whereIn('UserId', $employeeCodes);

          $records = $builder
               ->orderBy('LogDate', 'ASC')
               ->orderBy('id', 'ASC')
               ->get()
               ->getResultArray();

          if (empty($records)) {
               return $this->response->setJSON([
                    'status' => true,
                    'message' => 'No new records found.'
               ]);
          }

          foreach ($records as &$row) {
               $row['fetched_on'] = date('Y-m-d H:i:s');
          }

          unset($row);

          $cronModel->insertBatch($records);

          return $this->response->setJSON([
               'status'   => true,
               'inserted' => count($records),
               'message'  => 'Records synchronized successfully.'
          ]);
     }
}
