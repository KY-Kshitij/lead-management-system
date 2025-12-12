<?php

namespace App\Controllers;

use App\Models\LeadModel;
use CodeIgniter\RESTful\ResourceController;

class Import extends ResourceController
{
    protected $format = 'json';

    // POST /leads/upload
    public function upload()
    {
        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid()) {
            return $this->failValidationError($file ? $file->getErrorString() : 'No file uploaded');
        }

        // Move to writable/uploads
        $newName = $file->getRandomName();
        $file->move(WRITEPATH . 'uploads', $newName);

        // Detect Type (Extension)
        $ext = $file->getClientExtension();
        
        // Extract Headers
        $path = WRITEPATH . 'uploads/' . $newName;
        $headers = $this->extractHeaders($path, $ext);

        return $this->respond([
            'file_token' => $newName,
            'file_columns' => $headers,
            'system_fields' => [
                'customer_name', 
                'mobile_number', 
                'enquiry_for', 
                'status', 
                'rejection_reason', 
                'agent_id', 
                'agent_name'
            ]
        ]);
    }

    // POST /leads/preview
    public function preview()
    {
        $json = $this->request->getJSON(true);
        $fileToken = $json['file_token'] ?? '';
        $mapping = $json['mapping'] ?? []; // ['system_field' => 'file_header_index_or_name']

        if (!file_exists(WRITEPATH . 'uploads/' . $fileToken)) {
            return $this->failNotFound('File not found or expired.');
        }

        $records = $this->parseFile(WRITEPATH . 'uploads/' . $fileToken, $mapping);
        
        // Validate each record
        $preview = [];
        $limit = 20; // Only preview first 20 for UI
        $count = 0;
        
        foreach ($records as $rec) {
            if ($count++ >= $limit) break;
            
            $validation = $this->validateRecord($rec);
            $rec['_validation'] = $validation;
            $preview[] = $rec;
        }

        return $this->respond(['rows' => $preview, 'total_rows' => count($records)]);
    }

    // POST /leads/upload-final
    public function process()
    {
        $json = $this->request->getJSON(true);
        $fileToken = $json['file_token'] ?? '';
        $mapping = $json['mapping'] ?? [];
        
        if (!file_exists(WRITEPATH . 'uploads/' . $fileToken)) {
            return $this->failNotFound('File not found.');
        }

        $records = $this->parseFile(WRITEPATH . 'uploads/' . $fileToken, $mapping);
        $model = new LeadModel();
        
        $stats = ['inserted' => 0, 'updated' => 0, 'errors' => 0, 'error_details' => []];

        foreach ($records as $index => $rec) {
            $validation = $this->validateRecord($rec);
            if ($validation['status'] === 'error') {
                $stats['errors']++;
                $stats['error_details'][] = ['row' => $index + 1, 'errors' => $validation['errors']];
                continue;
            }

            // Check Duplicate
            $existing = $model->where('mobile_number', $rec['mobile_number'])->first();

            if ($existing) {
                // Update
                $model->update($existing['id'], $rec);
                $stats['updated']++;
            } else {
                // Insert
                if ($model->insert($rec)) {
                    $stats['inserted']++;
                } else {
                    $stats['errors']++; // DB Error
                }
            }
        }

        // Cleanup file
        unlink(WRITEPATH . 'uploads/' . $fileToken);

        return $this->respond($stats);
    }

    private function extractHeaders($path, $ext)
    {
        $headers = [];
        if (($handle = fopen($path, "r")) !== FALSE) {
            // Check BOM for UTF-8 and strip it
            $bom = "\xEF\xBB\xBF";
            $firstLine = fgets($handle);
            if (str_starts_with($firstLine, $bom)) {
                $firstLine = substr($firstLine, 3);
            }
            // Reset pointer? Or parse firstLine
            // fgetcsv might be better but BOM handling is tricky.
            // Simplified: rewind and use fgetcsv
            rewind($handle);
            $headers = fgetcsv($handle, 0, ",");
            fclose($handle);
        }
        return $headers ?: [];
    }

    private function parseFile($path, $mapping)
    {
        $data = [];
        if (($handle = fopen($path, "r")) !== FALSE) {
            $headers = fgetcsv($handle, 0, ",");
            // Mapping: system_key => csv_header_name
            // Flip headers map? No.
            // We need to know which index corresponds to which header.
            $headerMap = array_flip($headers); // header_name => index
            
            while (($row = fgetcsv($handle, 0, ",")) !== FALSE) {
                $mappedRow = [];
                foreach ($mapping as $sysField => $csvHeader) {
                    if (isset($headerMap[$csvHeader]) && isset($row[$headerMap[$csvHeader]])) {
                        $mappedRow[$sysField] = trim($row[$headerMap[$csvHeader]]);
                    } else {
                        $mappedRow[$sysField] = null;
                    }
                }
                // Filter out empty rows?
                if (array_filter($mappedRow)) {
                    $data[] = $mappedRow;
                }
            }
            fclose($handle);
        }
        return $data;
    }

    private function validateRecord($row)
    {
        $errors = [];
        // Mandatory fields
        if (empty($row['customer_name'])) $errors[] = 'Customer Name required';
        if (empty($row['mobile_number'])) $errors[] = 'Mobile Number required';
        if (empty($row['enquiry_for'])) $errors[] = 'Enquiry For required';
        
        // Status validity
        $validStatuses = ['pending', 'approved', 'rejected'];
        if (!empty($row['status']) && !in_array($row['status'], $validStatuses)) {
            $errors[] = 'Invalid status';
        }

        // Rejection reason
        if (!empty($row['status']) && $row['status'] === 'rejected' && empty($row['rejection_reason'])) {
            $errors[] = 'Rejection reason required';
        }

        return [
            'status' => empty($errors) ? 'valid' : 'error',
            'errors' => $errors
        ];
    }
}
