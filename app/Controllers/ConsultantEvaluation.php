<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ConsultantEvaluationModel;
use App\Models\ConsultantEvaluationDetailsModel;
use App\Models\ConsultantEvaluationQuestionsModel;
use App\Models\ConsultantSignModel;
// use NewUserModel
use App\Models\NewUserModel;

class ConsultantEvaluation extends BaseController
{
     protected $evaluationModel;
     protected $detailsModel;
     protected $questionsModel;
     protected $signModel;
     protected $newUserModel;

     public function __construct()
     {
          $this->evaluationModel = new ConsultantEvaluationModel();
          $this->detailsModel = new ConsultantEvaluationDetailsModel();
          $this->questionsModel = new ConsultantEvaluationQuestionsModel();
          $this->signModel = new ConsultantSignModel();
          $this->newUserModel = new NewUserModel();
     }


     public function createConsultantEvaluation()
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

          $evaluationData = [
               'emp_code'    => $input['emp_code'] ?? null,
               'emp_name'    => $input['emp_name'] ?? null,
               'quarter'     => $input['quarter'] ?? null,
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

          $this->evaluationModel->insert($evaluationData);
          $evalId = $this->evaluationModel->getInsertID();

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
                         'evaluation_id' => $evalId,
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

          $this->evaluationModel->update($evalId, ['total_points' => $finalTotal, 'total_admin_points' => $finalAdminTotal]);

          return $this->response->setStatusCode(201)->setJSON(['id' => $evalId, 'total_points' => $finalTotal, 'total_admin_points' => $finalAdminTotal]);
     }



     // keep backward compatible `create()` that forwards to new method
     public function create()
     {
          return $this->createConsultantEvaluation();
     }

     // GET /consultant-evaluation/questions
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

     // check whether the user has already submitted evaluation for the quarter and year for the employee
     public function checkExistingEvaluation($empCode, $quarter, $year)
     {
          $existing = $this->evaluationModel
               ->where('emp_code', $empCode)
               ->where('quarter', $quarter)
               ->where('year', $year)
               ->first();

          if ($existing) {
               return $this->response->setJSON(['exists' => true, 'evaluation_id' => $existing['id']]);
          } else {
               return $this->response->setJSON(['exists' => false]);
          }
     }

     // list evaluations by filter emp_code, quarter, year
     // Accepts optional parameters for programmatic calls; falls back to request vars for HTTP calls.
     public function getEvaluationsListByFilter($empCode = null, $quarter = null, $year = null)
     {
          if ($empCode === null) $empCode = $this->request->getVar('emp_code');
          if ($quarter === null) $quarter = $this->request->getVar('quarter');
          if ($year === null) $year = $this->request->getVar('year');

          $query = $this->evaluationModel->orderBy('created_dtm', 'DESC');
          if ($empCode) {
               $query->where('emp_code', $empCode);
          }
          if ($quarter) {
               $query->where('quarter', $quarter);
          }
          if ($year) {
               $query->where('year', $year);
          }

          $evaluations = $query->findAll();

          // If called programmatically (with params) return array, otherwise return JSON response
          if (func_num_args() > 0) {
               return $evaluations;
          }

          return $this->response->setJSON($evaluations);
     }

     public function getSelfEvaluationsListByFilter()
     {
          $userDetails = $this->validateAuthorization();
          $empCode = $userDetails['emp_code'];

          $quarter = $this->request->getVar('quarter');
          $year = $this->request->getVar('year');

          $query = $this->evaluationModel->orderBy('created_dtm', 'DESC');
          if ($empCode) {
               $query->where('emp_code', $empCode);
          }
          if ($quarter) {
               $query->where('quarter', $quarter);
          }
          if ($year) {
               $query->where('year', $year);
          }

          $evaluations = $query->findAll();
          return $this->response->setJSON($evaluations);
     }

     // get evaluation details by id
     public function getConsultantEvaluationById($id)
     {
          $evaluation = $this->evaluationModel->find($id);
          if (!$evaluation) {
               return $this->response->setStatusCode(404)->setJSON(['error' => 'Evaluation not found']);
          }

          // fetch details for this evaluation
          $rawDetails = $this->detailsModel->where('evaluation_id', $id)->orderBy('id', 'ASC')->findAll();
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

          // try to include emp_name if not present on the evaluation record
          if (empty($evaluation['emp_name']) && !empty($evaluation['emp_code'])) {
               $empDetails = $this->evaluationModel->getEmployeeDetails($evaluation['emp_code']);
               if (is_array($empDetails) && count($empDetails) > 0) {
                    $evaluation['emp_name'] = $empDetails[0]['comp_name'] ?? $empDetails[0]['emp_name'] ?? '';
               }
          }

          // get sign details for this employee if available
          $sign = $this->signModel->getByEmpCode($evaluation['emp_code']);
          // get sign details for admin if available
          $adminSign = $this->signModel->getByEmpCode($evaluation['admin_emp_code'] ?? null);


          // build response in the requested shape
          $resp = [
               'emp_code'   => $evaluation['emp_code'] ?? null,
               'quarter'    => $evaluation['quarter'] ?? null,
               'centre'     => $evaluation['centre'] ?? null,
               'specialty'  => $evaluation['specialty'] ?? null,
               'timing'     => $evaluation['timing'] ?? null,
               'year'       => $evaluation['year'] ?? null,
               'mobile'     => $evaluation['mobile'] ?? null,
               'employment_type' => $evaluation['employment_type'] ?? null,
               'doj'        => $evaluation['doj'] ?? null,
               'vdc_exp'    => $evaluation['vdc_exp'] ?? null,
               'dept'       => $evaluation['dept'] ?? null,
               'is_submitted' => $evaluation['is_submitted'] ?? 'N',
               'emp_name'   => $evaluation['emp_name'] ?? '',
               'created_by' => $evaluation['created_by'] ?? null,
               'created_dtm' => $evaluation['created_dtm'] ?? null,
               'updated_by' => $evaluation['updated_by'] ?? null,
               'updated_dtm' => $evaluation['updated_dtm'] ?? null,
               'details'    => $details,
               'total_points' => isset($evaluation['total_points']) ? (int)$evaluation['total_points'] : 0,
               'total_admin_points' => isset($evaluation['total_admin_points']) ? (int)$evaluation['total_admin_points'] : 0,
               'admin_emp_code' => $evaluation['admin_emp_code'] ?? null,
               'admin_name' => $evaluation['admin_name'] ?? null,
               'sign' => !empty($sign) ? $sign[0] : null,
               'admin_sign' => !empty($adminSign) ? $adminSign[0] : null,
               'overall_comment' => $evaluation['overall_comment'] ?? null
          ];

          return $this->response->setJSON($resp);
     }

     // update evaluation and details
     public function updateConsultantEvaluation($id)
     {
          $userDetails = $this->validateAuthorization();
          $user = $userDetails['emp_code'] ?? null;

          $evaluation = $this->evaluationModel->find($id);
          if (!$evaluation) {
               return $this->response->setStatusCode(404)->setJSON(['error' => 'Evaluation not found']);
          }

          $input = $this->request->getJSON(true);
          if (empty($input)) {
               $input = $this->request->getPost();
          }

          $updateData = [
               'emp_code'   => $input['emp_code'] ?? $evaluation['emp_code'],
               'emp_name'   => $input['emp_name'] ?? $evaluation['emp_name'],
               'quarter'    => $input['quarter'] ?? $evaluation['quarter'],
               'centre'     => $input['centre'] ?? $evaluation['centre'],
               'specialty'  => $input['specialty'] ?? $evaluation['specialty'],
               'timing'     => $input['timing'] ?? $evaluation['timing'],
               'overall_comment' => isset($input['overall_comment']) ? $input['overall_comment'] : ($evaluation['overall_comment'] ?? null),
               'year'       => $input['year'] ?? $evaluation['year'],
               'mobile'     => $input['mobile'] ?? $evaluation['mobile'],
               'employment_type' => $input['employment_type'] ?? $evaluation['employment_type'],
               'doj'        => isset($input['doj']) ? $input['doj'] : ($evaluation['doj'] ?? null),
               'vdc_exp'    => $input['vdc_exp'] ?? $evaluation['vdc_exp'],
               'dept'       => $input['dept'] ?? $evaluation['dept'],
               'is_submitted' => isset($input['is_submitted']) ? $input['is_submitted'] : ($evaluation['is_submitted'] ?? 'N'),
               'updated_by' => $input['updated_by'] ?? $user,
               'updated_dtm' => date('Y-m-d H:i:s'),
               'admin_emp_code' => isset($input['admin_emp_code']) ? $input['admin_emp_code'] : ($evaluation['admin_emp_code'] ?? null),
               'admin_name' => isset($input['admin_name']) ? $input['admin_name'] : ($evaluation['admin_name'] ?? null),
          ];

          // update evaluation row
          $this->evaluationModel->update($id, $updateData);

          // remove existing details (replace strategy)
          $this->detailsModel->where('evaluation_id', $id)->delete();

          $computedTotal = 0;
          $computedAdminTotal = 0;
          if (!empty($input['details']) && is_array($input['details'])) {
               foreach ($input['details'] as $d) {
                    $questionId = isset($d['question_id']) ? (int)$d['question_id'] : null;
                    $points = isset($d['points']) ? (int)$d['points'] : 0;
                    $adminPoints = isset($d['admin_points']) ? (int)$d['admin_points'] : 0;
                    $adminComments = $d['admin_comments'] ?? null;
                    $row = [
                         'evaluation_id' => $id,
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
          $this->evaluationModel->update($id, ['total_points' => $finalTotal, 'total_admin_points' => $finalAdminTotal]);

          return $this->response->setJSON(['message' => 'Evaluation updated', 'total_points' => $finalTotal, 'total_admin_points' => $finalAdminTotal]);
     }

     public function getAdminEvaluationById($id)
     {
          $evaluation = $this->evaluationModel->find($id);
          if (!$evaluation) {
               return $this->response->setStatusCode(404)->setJSON(['error' => 'Evaluation not found']);
          }

          // fetch details for this evaluation
          $rawDetails = $this->detailsModel->where('evaluation_id', $id)->orderBy('id', 'ASC')->findAll();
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

          // try to include emp_name if not present on the evaluation record
          if (empty($evaluation['emp_name']) && !empty($evaluation['emp_code'])) {
               $empDetails = $this->evaluationModel->getEmployeeDetails($evaluation['emp_code']);
               if (is_array($empDetails) && count($empDetails) > 0) {
                    $evaluation['emp_name'] = $empDetails[0]['comp_name'] ?? $empDetails[0]['emp_name'] ?? '';
               }
          }

          // build response in the requested shape
          $resp = [
               'emp_code'   => $evaluation['emp_code'] ?? null,
               'quarter'    => $evaluation['quarter'] ?? null,
               'centre'     => $evaluation['centre'] ?? null,
               'specialty'  => $evaluation['specialty'] ?? null,
               'timing'     => $evaluation['timing'] ?? null,
               'year'       => $evaluation['year'] ?? null,
               'mobile'     => $evaluation['mobile'] ?? null,
               'employment_type' => $evaluation['employment_type'] ?? null,
               'doj'        => $evaluation['doj'] ?? null,
               'vdc_exp'    => $evaluation['vdc_exp'] ?? null,
               'dept'       => $evaluation['dept'] ?? null,
               'emp_name'   => $evaluation['emp_name'] ?? null,
               'details'    => $details,
               'total_points' => $evaluation['total_points'] ?? 0,
               'total_admin_points' => $evaluation['total_admin_points'] ?? 0,
               'admin_emp_code' => $evaluation['admin_emp_code'] ?? null,
               'admin_name' => $evaluation['admin_name'] ?? null,
               'created_by' => $evaluation['created_by'] ?? null,
               'created_dtm' => $evaluation['created_dtm'] ?? null,
               'updated_by' => $evaluation['updated_by'] ?? null,
               'updated_dtm' => $evaluation['updated_dtm'] ?? null,
               'is_deleted' => $evaluation['is_deleted'] ?? null,
               'is_submitted' => $evaluation['is_submitted'] ?? null,
               'overall_comment' => $evaluation['overall_comment'] ?? null,
          ];

          return $this->response->setJSON($resp);
     }

     // function for delete evaluation - soft delete by setting is_deleted flag
     public function deleteConsultantEvaluation($id)
     {
          $evaluation = $this->evaluationModel->find($id);
          if (!$evaluation) {
               return $this->response->setStatusCode(404)->setJSON(['error' => 'Evaluation not found']);
          }

          $this->evaluationModel->update($id, ['is_deleted' => 'Y']);
          return $this->response->setJSON(['message' => 'Evaluation deleted successfully']);
     }

     public function getLabAdminDashboardData()
     {
          $userDetails = $this->validateAuthorization();
          $user = $userDetails['emp_code'];
          // get request parameters for quarter and year
          $quarter = $this->request->getVar('quarter');
          $year = $this->request->getVar('year');
          $consultantCode = $this->request->getVar('emp_code');

          // fetch details for this evaluation (programmatic call returns array)
          $evaluations = $this->getEvaluationsListByFilter($consultantCode, $quarter, $year);

          // fetch list of consultants having emp_type 'CONSULTANT' and is_assessment 'Y' and Active_Inactive 'Active' from employees table
          $consultants = $this->evaluationModel->getConsultantsList();
          $totalConsultants = count($consultants);

          // compute simple metrics for dashboard
          $totalEvaluations = is_array($evaluations) ? count($evaluations) : 0;
          $submittedCount = 0;
          $sumPoints = 0;
          $sumAdminPoints = 0;
          $completedAdminCount = 0; // submissions with admin points
          $pendingAdminCount = 0;   // submissions submitted but without admin points
          if ($totalEvaluations > 0) {
               foreach ($evaluations as $ev) {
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
          $draftCount = $totalEvaluations - $submittedCount;
          // averages removed - not required for dashboard
          $pendingSelfAssessment = max(0, $totalConsultants - $submittedCount);

          return $this->response->setJSON([
               'consultantsList' => $consultants,
               'totalConsultants' => $totalConsultants,
               'evaluationsList' => $evaluations,
               'metrics' => [
                    'totalEvaluations' => $totalEvaluations,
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
