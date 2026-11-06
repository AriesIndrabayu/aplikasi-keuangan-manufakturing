<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    protected $fillable = ['document_type', 'document_year', 'last_number'];
    protected $casts = ['document_year' => 'integer', 'last_number' => 'integer'];
}
