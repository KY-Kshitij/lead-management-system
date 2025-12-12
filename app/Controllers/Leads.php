<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class Leads extends ResourceController
{
    protected $modelName = 'App\Models\LeadModel';
    protected $format    = 'json';

    public function index()
    {
        $model = $this->model;

        // Filtering
        $status = $this->request->getGet('status');
        $enquiry_for = $this->request->getGet('enquiry_for');
        $agent_name = $this->request->getGet('agent_name');
        $date_from = $this->request->getGet('date_from');
        $date_to = $this->request->getGet('date_to');

        if ($status) $model->where('status', $status);
        if ($enquiry_for) $model->where('enquiry_for', $enquiry_for);
        if ($agent_name) $model->like('agent_name', $agent_name);
        if ($date_from && $date_to) {
             // Basic date range check
             $model->where('created_date >=', $date_from . ' 00:00:00');
             $model->where('created_date <=', $date_to . ' 23:59:59');
        }

        // Sorting
        $model->orderBy('updated_date', 'DESC');

        $data = $model->findAll();
        
        return $this->respond($data);
    }

    public function update($id = null)
    {
        // Supports JSON or Form Data (PUT)
        $data = $this->request->getJSON(true);
        if (!$data) {
             $data = $this->request->getRawInput();
        }
        
        if (!$id) return $this->failValidationError('ID required');
        
        $existing = $this->model->find($id);
        if (!$existing) return $this->failNotFound('Lead not found');

        // Logic
        if (isset($data['status']) && $data['status'] === 'rejected') {
            if (empty($data['rejection_reason']) && empty($existing['rejection_reason'])) {
                // If reason not provided and not in DB (or strictly if changing to rejected)
                // If it was already rejected, reason might be there.
                // Assuming client sends reason if changing to rejected.
                if (empty($data['rejection_reason'])) {
                    return $this->failValidationError('Rejection reason is required when status is rejected.');
                }
            }
        }
        
        if (isset($data['mobile_number'])) {
            // Check uniqueness
            $other = $this->model->where('mobile_number', $data['mobile_number'])
                                 ->where('id !=', $id)
                                 ->first();
            if ($other) return $this->failValidationError('Mobile number already exists.');
        }

        // Filter allowed fields to prevent injection of non-updatable fields if raw input has extra stuff
        // Model's allowedFields handles protection mostly, but specific logic for 'updated_date' is auto.
        
        if ($this->model->update($id, $data)) {
            return $this->respond($this->model->find($id));
        }
        
        return $this->failValidationError(implode(', ', $this->model->errors()));
    }
}
