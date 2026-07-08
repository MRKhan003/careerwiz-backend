<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_type',
        'title',
        'content',
        'is_active',
    ];

    protected $casts = [
        'content' => 'array',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getDocumentByType($type)
    {
        return $this->where('document_type', $type)
                   ->where('is_active', true)
                   ->latest()
                   ->first();
    }

    public function getAllActiveDocuments()
    {
        return $this->where('is_active', true)
                   ->orderBy('document_type')
                   ->get();
    }
}
