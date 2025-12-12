<?php

namespace App\Models;

use CodeIgniter\Model;

class LeadModel extends Model
{
    protected $table = 'leads';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'leadId',
        'customer_name',
        'mobile_number',
        'enquiry_for',
        'status',
        'rejection_reason',
        'agent_id',
        'agent_name',
        'created_date',
        'updated_date'
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_date';
    protected $updatedField  = 'updated_date';

    protected $beforeInsert = ['generateLeadId'];

    protected function generateLeadId(array $data)
    {
        if (! isset($data['data']['leadId'])) {
            $prefix = 'LD' . date('Ymd') . '-';
            $random = str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
            $data['data']['leadId'] = $prefix . $random;
        }
        return $data;
    }
}
