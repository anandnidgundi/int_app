<?php

namespace App\Models;

use CodeIgniter\Model;

class CronPunchModel extends Model
{
     protected $table      = 'cron_punch_list';
     protected $primaryKey = 'id';

     protected $returnType = 'array';

     protected $allowedFields = [
          'id',
          'LogDate',
          'DeviceId',
          'Direction',
          'UserId',
          'status',
          'status1',
          'vdc_status',
          'lab_sts',
          'vdc_status1',
          'status2',
          'it_sts',
          'fetched_on'
     ];

     /**
      * Get all punches
      */
     public function getAllPunches()
     {
          return $this->orderBy('LogDate', 'ASC')->findAll();
     }

     /**
      * Get punches by date
      */
     public function getPunchByDate($date)
     {
          return $this->where('DATE(LogDate)', $date)->findAll();
     }

     /**
      * Get punches by user
      */
     public function getPunchByUser($userId)
     {
          return $this->where('UserId', $userId)
               ->orderBy('LogDate', 'ASC')
               ->findAll();
     }

     /**
      * Get pending VDC records
      */
     public function getPendingVdc()
     {
          return $this->where('vdc_status', 0)->findAll();
     }

     /**
      * Update VDC Status
      */
     public function updateVdcStatus($id, $status = 1)
     {
          return $this->update($id, [
               'vdc_status' => $status
          ]);
     }

     /**
      * Update Lab Status
      */
     public function updateLabStatus($id, $status = 1)
     {
          return $this->update($id, [
               'lab_sts' => $status
          ]);
     }

     /**
      * Update IT Status
      */
     public function updateITStatus($id, $status = 1)
     {
          return $this->update($id, [
               'it_sts' => $status
          ]);
     }

     /**
      * Update multiple fields
      */
     public function updateStatus($id, array $data)
     {
          return $this->update($id, $data);
     }

     /**
      * Check duplicate punch
      */
     public function isDuplicatePunch($deviceId, $userId, $logDate)
     {
          return $this->where([
               'DeviceId' => $deviceId,
               'UserId'   => $userId,
               'LogDate'  => $logDate
          ])
               ->countAllResults();
     }

     /**
      * Get last punch
      */
     public function getLastPunch()
     {
          return $this->orderBy('LogDate', 'DESC')
               ->first();
     }

     /**
      * Get record by ID
      */
     public function getById($id)
     {
          return $this->find($id);
     }
}
