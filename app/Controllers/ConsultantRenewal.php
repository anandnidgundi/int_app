<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ConsultantRenewalModel;
use App\Models\ConsultantRenewalDetailsModel;
use App\Models\ConsultantRenewalQuestionsModel;
use App\Models\ConsultantSignModel;

// use NewUserModel
use App\Models\NewUserModel;

class ConsultantRenewal extends BaseController
{
     protected $renewalModel;
     protected $detailsModel;
     protected $questionsModel;
     protected $signModel;
     protected $newUserModel;

     public function __construct()
     {
          $this->renewalModel = new ConsultantRenewalModel();
          $this->detailsModel = new ConsultantRenewalDetailsModel();
          $this->questionsModel = new ConsultantRenewalQuestionsModel();
          $this->signModel = new ConsultantSignModel();
          $this->newUserModel = new NewUserModel();
     }

     public function getDoctorsAllowedForAssessment($empId = null)
     {
          $data = $this->newUserModel->getDoctorsAllowedForAssessment($empId);
          return $this->response->setStatusCode(200)->setJSON(['status' => true, 'data' => $data]);
     }

     public function getDoctorsAllowedForRenewal($empId = null)
     {
          $data = $this->newUserModel->getDoctorsAllowedForRenewal($empId);
          return $this->response->setStatusCode(200)->setJSON(['status' => true, 'data' => $data]);
     }


     public function createConsultantRenewal()
     {
          $userDetails = $this->validateAuthorization();
          $user = $userDetails['emp_code'];
          $input = $this->request->getJSON(true);
          if (empty($input)) {
               $input = $this->request->getPost();
          }

          if (empty($input['emp_code'])) {
               return $this->response->setStatusCode(400)->setJSON(['error' => 'emp_code is required']);
          }

          // prefer created_by from payload if provided, otherwise use authenticated user
          $creator =  $user;

          $renewalData = [
               'emp_code'    => $input['emp_code'] ?? null,
               'emp_name'    => $input['emp_name'] ?? null,

               'centre'      => $input['centre'] ?? null,
               'created_by'  => $creator,
               'created_dtm' => date('Y-m-d H:i:s'),
               'total_points' => isset($input['total_points']) ? (int)$input['total_points'] : 0,
               'specialty'   => $input['specialty'] ?? null,
               'timing'      => $input['timing'] ?? null,
               'year'        => $input['year'] ?? null,
               'overall_comment' => $input['overall_comment'] ?? null,
               'mobile'      => $input['mobile'] ?? null,
               'employment_type' => $input['employment_type'] ?? null,
               'doj'         => !empty($input['doj']) ? $input['doj'] : null,
               'vdc_exp'     => $input['vdc_exp'] ?? null,
               'dept'        => $input['dept'] ?? null,
               'is_submitted' => isset($input['is_submitted']) ? $input['is_submitted'] : 'N',
               'total_admin_points' => isset($input['total_admin_points']) ? (int)$input['total_admin_points'] : 0,
               'admin_emp_code' => isset($input['admin_emp_code']) ? $input['admin_emp_code'] : null,
               'admin_name' => isset($input['admin_name']) ? $input['admin_name'] : null,
          ];

          $this->renewalModel->insert($renewalData);
          $evalId = $this->renewalModel->getInsertID();

          // insert details; compute sum unless total_points was provided in payload
          $computedTotal = 0;
          $computedAdminTotal = 0;
          if (!empty($input['details']) && is_array($input['details'])) {
               foreach ($input['details'] as $d) {
                    $questionId = isset($d['question_id']) ? (int)$d['question_id'] : null;
                    $points = isset($d['points']) ? (int)$d['points'] : 0;
                    $adminPoints = isset($d['admin_points']) ? (int)$d['admin_points'] : 0;
                    $adminComments = $d['admin_comments'] ?? null;
                    $row = [
                         'renewal_id' => $evalId,
                         'question_id'   => $questionId,
                         'points'        => $points,
                         'comments'      => $d['comments'] ?? null,
                         'admin_points'  => $adminPoints,
                         'admin_comments' => $adminComments,
                         'created_dtm'   => date('Y-m-d H:i:s'),
                    ];
                    $this->detailsModel->insert($row);
                    $computedTotal += $points;
                    $computedAdminTotal += $adminPoints;
               }
          }

          // final total: prefer provided total_points, else computed
          $finalTotal = isset($input['total_points']) ? (int)$input['total_points'] : $computedTotal;
          $finalAdminTotal = isset($input['total_admin_points']) ? (int)$input['total_admin_points'] : $computedAdminTotal;

          $this->renewalModel->update($evalId, ['total_points' => $finalTotal, 'total_admin_points' => $finalAdminTotal]);

          return $this->response->setStatusCode(201)->setJSON(['id' => $evalId, 'total_points' => $finalTotal, 'total_admin_points' => $finalAdminTotal]);
     }



     // keep backward compatible `create()` that forwards to new method
     public function create()
     {
          return $this->createConsultantRenewal();
     }

     // GET /consultant-renewal/questions
     public function questions()
     {
          $qs = $this->questionsModel->orderBy('display_order', 'ASC')->findAll();
          return $this->response->setJSON($qs);
     }

     // get user details by emp code
     public function getEmployeeDetails($empCode)
     {
          $details = $this->newUserModel->getEmployeeDetails($empCode);
          return $this->response->setJSON($details);
     }

     // check whether the user has already submitted renewal for   year for the employee
     public function checkExistingRenewal($empCode,  $year)
     {
          $existing = $this->renewalModel
               ->where('emp_code', $empCode)
               ->where('year', $year)
               ->first();

          if ($existing) {
               return $this->response->setJSON(['exists' => true, 'renewal_id' => $existing['id']]);
          } else {
               return $this->response->setJSON(['exists' => false]);
          }
     }

     // list renewals by filter emp_code,   year
     // Accepts optional parameters for programmatic calls; falls back to request vars for HTTP calls.
     public function getSelfRenewalsListByFilter($empCode = null,   $year = null)
     {
          // GET parameters
          $empCode = $empCode ?? $this->request->getGet('emp_code');

          $year = $year ?? $this->request->getGet('year');

          log_message('error', '=== Renewal Filter ===');
          log_message('error', 'emp_code: ' . print_r($empCode, true));

          log_message('error', 'year: ' . print_r($year, true));

          $query = $this->renewalModel
               ->orderBy('created_dtm', 'DESC');

          if (!empty($empCode)) {
               $query->where('emp_code', trim($empCode));
          }



          if (!empty($year)) {
               $query->where('year', trim($year));
          }

          $renewals = $query->findAll();

          log_message(
               'error',
               'SQL: ' . $this->renewalModel->getLastQuery()
          );

          log_message(
               'error',
               'Result: ' . print_r($renewals, true)
          );

          return $this->response->setJSON([
               'status' => true,
               'filters' => [
                    'emp_code' => $empCode,

                    'year' => $year
               ],
               'data' => $renewals
          ]);
     }


     public function getRenewalListByFilter($empCode = null, $quarter = null, $year = null)
     {
          if ($empCode === null) $empCode = $this->request->getVar('emp_code');

          if ($year === null) $year = $this->request->getVar('year');

          $query = $this->renewalModel->orderBy('created_dtm', 'DESC');
          if ($empCode) {
               $query->where('emp_code', $empCode);
          }

          if ($year) {
               $query->where('year', $year);
          }

          $renewals = $query->findAll();

          // If called programmatically (with params) return array, otherwise return JSON response
          if (func_num_args() > 0) {
               return $renewals;
          }

          return $this->response->setJSON($renewals);
     }

     public function getConsultantRenewalById($id)
     {
          $renewal = $this->renewalModel->find($id);
          if (!$renewal) {
               return $this->response->setStatusCode(404)->setJSON(['error' => 'Renewal not found']);
          }

          // fetch details for this renewal
          $rawDetails = $this->detailsModel->where('renewal_id', $id)->orderBy('id', 'ASC')->findAll();
          $details = [];
          if (!empty($rawDetails) && is_array($rawDetails)) {
               foreach ($rawDetails as $d) {
                    $details[] = [
                         'question_id' => isset($d['question_id']) ? (string)$d['question_id'] : null,
                         'points'      => isset($d['points']) ? (int)$d['points'] : 0,
                         'comments'    => $d['comments'] ?? '',
                         'admin_points' => isset($d['admin_points']) ? (int)$d['admin_points'] : 0,
                         'admin_comments' => $d['admin_comments'] ?? '',
                    ];
               }
          }

          // try to include emp_name if not present on the renewal record
          if (empty($renewal['emp_name']) && !empty($renewal['emp_code'])) {
               $empDetails = $this->renewalModel->getEmployeeDetails($renewal['emp_code']);
               if (is_array($empDetails) && count($empDetails) > 0) {
                    $renewal['emp_name'] = $empDetails[0]['comp_name'] ?? $empDetails[0]['emp_name'] ?? '';
               }
          }

          // get sign details for this employee if available
          $sign = $this->signModel->getByEmpCode($renewal['emp_code']);
          // get sign details for admin if available
          $adminSign = $this->signModel->getByEmpCode($renewal['admin_emp_code'] ?? null);


          // build response in the requested shape
          $resp = [
               'emp_code'   => $renewal['emp_code'] ?? null,

               'centre'     => $renewal['centre'] ?? null,
               'specialty'  => $renewal['specialty'] ?? null,
               'timing'     => $renewal['timing'] ?? null,
               'year'       => $renewal['year'] ?? null,
               'mobile'     => $renewal['mobile'] ?? null,
               'employment_type' => $renewal['employment_type'] ?? null,
               'doj'        => $renewal['doj'] ?? null,
               'vdc_exp'    => $renewal['vdc_exp'] ?? null,
               'dept'       => $renewal['dept'] ?? null,
               'is_submitted' => $renewal['is_submitted'] ?? 'N',
               'emp_name'   => $renewal['emp_name'] ?? '',
               'created_by' => $renewal['created_by'] ?? null,
               'created_dtm' => $renewal['created_dtm'] ?? null,
               'updated_by' => $renewal['updated_by'] ?? null,
               'updated_dtm' => $renewal['updated_dtm'] ?? null,
               'details'    => $details,
               'total_points' => isset($renewal['total_points']) ? (int)$renewal['total_points'] : 0,
               'total_admin_points' => isset($renewal['total_admin_points']) ? (int)$renewal['total_admin_points'] : 0,
               'admin_emp_code' => $renewal['admin_emp_code'] ?? null,
               'admin_name' => $renewal['admin_name'] ?? null,
               'sign' => !empty($sign) ? $sign[0] : null,
               'admin_sign' => !empty($adminSign) ? $adminSign[0] : null,
               'overall_comment' => $renewal['overall_comment'] ?? null
          ];

          return $this->response->setJSON($resp);
     }

     // update renewal and details
     public function updateConsultantRenewal($id)
     {
          $userDetails = $this->validateAuthorization();
          $user = $userDetails['emp_code'] ?? null;

          $renewal = $this->renewalModel->find($id);
          if (!$renewal) {
               return $this->response->setStatusCode(404)->setJSON(['error' => 'Renewal not found']);
          }

          $input = $this->request->getJSON(true);
          if (empty($input)) {
               $input = $this->request->getPost();
          }

          $updateData = [
               'emp_code'   => $input['emp_code'] ?? $renewal['emp_code'],
               'emp_name'   => $input['emp_name'] ?? $renewal['emp_name'],

               'centre'     => $input['centre'] ?? $renewal['centre'],
               'specialty'  => $input['specialty'] ?? $renewal['specialty'],
               'timing'     => $input['timing'] ?? $renewal['timing'],
               'overall_comment' => isset($input['overall_comment']) ? $input['overall_comment'] : ($renewal['overall_comment'] ?? null),
               'year'       => $input['year'] ?? $renewal['year'],
               'mobile'     => $input['mobile'] ?? $renewal['mobile'],
               'employment_type' => $input['employment_type'] ?? $renewal['employment_type'],
               'doj'        => isset($input['doj']) ? $input['doj'] : ($renewal['doj'] ?? null),
               'vdc_exp'    => $input['vdc_exp'] ?? $renewal['vdc_exp'],
               'dept'       => $input['dept'] ?? $renewal['dept'],
               'is_submitted' => isset($input['is_submitted']) ? $input['is_submitted'] : ($renewal['is_submitted'] ?? 'N'),
               'updated_by' => $input['updated_by'] ?? $user,
               'updated_dtm' => date('Y-m-d H:i:s'),
               'admin_emp_code' => isset($input['admin_emp_code']) ? $input['admin_emp_code'] : ($renewal['admin_emp_code'] ?? null),
               'admin_name' => isset($input['admin_name']) ? $input['admin_name'] : ($renewal['admin_name'] ?? null),
          ];

          // update renewal row
          $this->renewalModel->update($id, $updateData);

          // remove existing details (replace strategy)
          $this->detailsModel->where('renewal_id', $id)->delete();

          $computedTotal = 0;
          $computedAdminTotal = 0;
          if (!empty($input['details']) && is_array($input['details'])) {
               foreach ($input['details'] as $d) {
                    $questionId = isset($d['question_id']) ? (int)$d['question_id'] : null;
                    $points = isset($d['points']) ? (int)$d['points'] : 0;
                    $adminPoints = isset($d['admin_points']) ? (int)$d['admin_points'] : 0;
                    $adminComments = $d['admin_comments'] ?? null;
                    $row = [
                         'renewal_id' => $id,
                         'question_id'   => $questionId,
                         'points'        => $points,
                         'comments'      => $d['comments'] ?? null,
                         'admin_points'  => $adminPoints,
                         'admin_comments' => $adminComments,
                         'created_dtm'   => date('Y-m-d H:i:s'),
                    ];
                    $this->detailsModel->insert($row);
                    $computedTotal += $points;
                    $computedAdminTotal += $adminPoints;
               }
          }

          $finalTotal = isset($input['total_points']) ? (int)$input['total_points'] : $computedTotal;
          $finalAdminTotal = isset($input['total_admin_points']) ? (int)$input['total_admin_points'] : $computedAdminTotal;
          $this->renewalModel->update($id, ['total_points' => $finalTotal, 'total_admin_points' => $finalAdminTotal]);

          return $this->response->setJSON(['message' => 'Renewal updated', 'total_points' => $finalTotal, 'total_admin_points' => $finalAdminTotal]);
     }

     public function getAdminRenewalById($id)
     {
          $renewal = $this->renewalModel->find($id);
          if (!$renewal) {
               return $this->response->setStatusCode(404)->setJSON(['error' => 'Renewal not found']);
          }

          // fetch details for this renewal
          $rawDetails = $this->detailsModel->where('renewal_id', $id)->orderBy('id', 'ASC')->findAll();
          $details = [];
          if (!empty($rawDetails) && is_array($rawDetails)) {
               foreach ($rawDetails as $d) {
                    $details[] = [
                         'question_id' => isset($d['question_id']) ? (string)$d['question_id'] : null,
                         'points'      => isset($d['points']) ? (int)$d['points'] : 0,
                         'comments'    => $d['comments'] ?? '',
                         'admin_points' => isset($d['admin_points']) ? (int)$d['admin_points'] : 0,
                         'admin_comments' => $d['admin_comments'] ?? '',
                    ];
               }
          }

          // try to include emp_name if not present on the renewal record
          if (empty($renewal['emp_name']) && !empty($renewal['emp_code'])) {
               $empDetails = $this->renewalModel->getEmployeeDetails($renewal['emp_code']);
               if (is_array($empDetails) && count($empDetails) > 0) {
                    $renewal['emp_name'] = $empDetails[0]['comp_name'] ?? $empDetails[0]['emp_name'] ?? '';
               }
          }

          // build response in the requested shape
          $resp = [
               'emp_code'   => $renewal['emp_code'] ?? null,

               'centre'     => $renewal['centre'] ?? null,
               'specialty'  => $renewal['specialty'] ?? null,
               'timing'     => $renewal['timing'] ?? null,
               'year'       => $renewal['year'] ?? null,
               'mobile'     => $renewal['mobile'] ?? null,
               'employment_type' => $renewal['employment_type'] ?? null,
               'doj'        => $renewal['doj'] ?? null,
               'vdc_exp'    => $renewal['vdc_exp'] ?? null,
               'dept'       => $renewal['dept'] ?? null,
               'emp_name'   => $renewal['emp_name'] ?? null,
               'details'    => $details,
               'total_points' => $renewal['total_points'] ?? 0,
               'total_admin_points' => $renewal['total_admin_points'] ?? 0,
               'admin_emp_code' => $renewal['admin_emp_code'] ?? null,
               'admin_name' => $renewal['admin_name'] ?? null,
               'created_by' => $renewal['created_by'] ?? null,
               'created_dtm' => $renewal['created_dtm'] ?? null,
               'updated_by' => $renewal['updated_by'] ?? null,
               'updated_dtm' => $renewal['updated_dtm'] ?? null,
               'is_deleted' => $renewal['is_deleted'] ?? null,
               'is_submitted' => $renewal['is_submitted'] ?? null,
               'overall_comment' => $renewal['overall_comment'] ?? null,
          ];

          return $this->response->setJSON($resp);
     }

     // function for delete renewal - soft delete by setting is_deleted flag
     public function deleteConsultantRenewal($id)
     {
          $renewal = $this->renewalModel->find($id);
          if (!$renewal) {
               return $this->response->setStatusCode(404)->setJSON(['error' => 'Renewal not found']);
          }

          $this->renewalModel->update($id, ['is_deleted' => 'Y']);
          return $this->response->setJSON(['message' => 'Renewal deleted successfully']);
     }

     public function getLabAdminDashboardData()
     {
          $userDetails = $this->validateAuthorization();
          $user = $userDetails['emp_code'];
          // get request parameters for   year

          $year = $this->request->getVar('year');
          $consultantCode = $this->request->getVar('emp_code');

          // fetch details for this renewal (programmatic call returns array)
          $renewals = $this->getSelfRenewalsListByFilter($consultantCode,   $year);

          // fetch list of consultants having emp_type 'CONSULTANT' and is_assessment 'Y' and Active_Inactive 'Active' from employees table
          $consultants = $this->renewalModel->getConsultantsList();
          $totalConsultants = count($consultants);

          // compute simple metrics for dashboard
          $totalRenewals = is_array($renewals) ? count($renewals) : 0;
          $submittedCount = 0;
          $sumPoints = 0;
          $sumAdminPoints = 0;
          $completedAdminCount = 0; // submissions with admin points
          $pendingAdminCount = 0;   // submissions submitted but without admin points
          if ($totalRenewals > 0) {
               foreach ($renewals as $ev) {
                    $isSubmitted = isset($ev['is_submitted']) && $ev['is_submitted'] === 'Y';
                    if ($isSubmitted) {
                         $submittedCount++;
                         $adminPts = isset($ev['total_admin_points']) ? (int)$ev['total_admin_points'] : 0;
                         if ($adminPts > 0) {
                              $completedAdminCount++;
                         } else {
                              $pendingAdminCount++;
                         }
                    }
                    $sumPoints += isset($ev['total_points']) ? (int)$ev['total_points'] : 0;
                    $sumAdminPoints += isset($ev['total_admin_points']) ? (int)$ev['total_admin_points'] : 0;
               }
          }
          $draftCount = $totalRenewals - $submittedCount;
          // averages removed - not required for dashboard
          $pendingSelfAssessment = max(0, $totalConsultants - $submittedCount);

          return $this->response->setJSON([
               'consultantsList' => $consultants,
               'totalConsultants' => $totalConsultants,
               'renewalsList' => $renewals,
               'metrics' => [
                    'totalRenewals' => $totalRenewals,
                    'submittedCount' => $submittedCount,
                    'draftCount' => $draftCount,
                    'completedAdminCount' => $completedAdminCount,
                    'pendingAdminCount' => $pendingAdminCount,
                    'pendingSelfAssessment' => $pendingSelfAssessment,
               ]
          ]);
     }

     // list consultant signs
     public function getConsultantSigns()
     {
          $authResult = $this->validateAuthorization();
          // If validateAuthorization returned a Response (error), forward it.
          if ($authResult instanceof \CodeIgniter\HTTP\ResponseInterface) {
               return $authResult;
          }

          $signs = $this->signModel->orderBy('created_dtm', 'DESC')->findAll();
          // normalize file_url to absolute path if stored as filename; use base_url() helper to ensure proper slashes
          foreach ($signs as &$s) {
               if (!empty($s['file_url']) && strpos($s['file_url'], 'http') !== 0) {
                    $s['file_url'] = base_url('uploads/signs/' . ltrim($s['file_url'], '/'));
               }
          }

          // ensure CORS headers are present on this response
          $this->response->setHeader('Access-Control-Allow-Origin', '*');
          $this->response->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS, PUT, DELETE');
          $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept');

          return $this->response->setJSON($signs);
     }

     // Serve a sign image file with CORS headers so frontend can fetch image blobs
     public function getSignFile($fileName = null)
     {
          if (empty($fileName)) {
               return $this->response->setStatusCode(400)->setJSON(['error' => 'filename required']);
          }
          // sanitize filename to prevent directory traversal
          $fileName = basename(rawurldecode($fileName));
          $filePath = FCPATH . 'uploads/signs/' . $fileName;
          if (!file_exists($filePath) || !is_file($filePath)) {
               return $this->response->setStatusCode(404)->setJSON(['error' => 'file not found']);
          }
          $mime = mime_content_type($filePath) ?? 'application/octet-stream';
          $this->response->setHeader('Access-Control-Allow-Origin', '*');
          $this->response->setHeader('Access-Control-Allow-Methods', 'GET, OPTIONS');
          $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept');
          return $this->response->setHeader('Content-Type', $mime)->setBody(file_get_contents($filePath));
     }

     // upload a consultant sign (multipart/form-data: emp_code, file)
     public function createConsultantSign()
     {
          $userDetails = $this->validateAuthorization();
          $user = $userDetails['emp_code'] ?? null;

          $empCode = $this->request->getPost('emp_code');
          $file = $this->request->getFile('file');
          if (empty($empCode) || !$file || !$file->isValid()) {
               return $this->response->setStatusCode(400)->setJSON(['error' => 'emp_code and file are required']);
          }

          // validate mime
          $allowed = ['image/jpeg', 'image/png'];
          if (!in_array($file->getClientMimeType(), $allowed)) {
               return $this->response->setStatusCode(400)->setJSON(['error' => 'Only JPG/JPEG/PNG files allowed']);
          }

          $uploadPath = FCPATH . 'uploads/signs/';
          if (!is_dir($uploadPath)) mkdir($uploadPath, 0777, true);

          $fileName = $file->getRandomName();
          if (!$file->move($uploadPath, $fileName)) {
               return $this->response->setStatusCode(500)->setJSON(['error' => 'Failed to move uploaded file']);
          }

          $fileUrl = base_url('uploads/signs/' . $fileName);

          $data = [
               'emp_code' => $empCode,
               'file_url' => $fileName,
               'created_dtm' => date('Y-m-d H:i:s'),
          ];

          $insertId = $this->signModel->createSign($data);
          return $this->response->setStatusCode(201)->setJSON(['message' => 'Sign uploaded', 'id' => $insertId, 'file_url' => $fileUrl]);
     }

     // delete a consultant sign
     public function deleteConsultantSign($id)
     {
          $this->validateAuthorization();
          $sign = $this->signModel->find($id);
          if (!$sign) return $this->response->setStatusCode(404)->setJSON(['error' => 'Sign not found']);
          // remove file if present
          $uploadPath = FCPATH . 'uploads/signs/';
          $fileName = $sign['file_url'] ?? '';
          $filePath = $uploadPath . $fileName;
          if ($fileName && file_exists($filePath)) {
               @unlink($filePath);
          }
          $this->signModel->delete($id);
          return $this->response->setJSON(['message' => 'Deleted']);
     }
}
