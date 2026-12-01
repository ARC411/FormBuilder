<?php

namespace App\Models;

use CodeIgniter\Model;

class SocializationRecipientModel extends Model
{
    protected $table            = 'socialization_recipients';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'form_id',
        'seq_no',
        'name',
        'emp_no',
        'wg',
        'is_signed',
        'signed_at',
        'signed_by_empid',
        'created_at',
    ];

    public function getByFormId(int $formId): array
    {
        return $this->where('form_id', $formId)
            ->orderBy('seq_no', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    public function getNextSeqNo(int $formId): int
    {
        $row = $this->selectMax('seq_no')
            ->where('form_id', $formId)
            ->first();

        return (int) ($row['seq_no'] ?? 0) + 1;
    }

    public function resequence(int $formId): void
    {
        $rows = $this->getByFormId($formId);
        $seq  = 1;
        foreach ($rows as $row) {
            if ((int) $row['seq_no'] !== $seq) {
                $this->update($row['id'], ['seq_no' => $seq]);
            }
            $seq++;
        }
    }
}
