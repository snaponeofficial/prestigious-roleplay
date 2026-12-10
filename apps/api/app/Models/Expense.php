<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = ['created_by', 'category', 'vendor', 'description', 'amount_cents', 'currency', 'spent_at', 'reference', 'notes'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'spent_at' => 'date'];
    }
}
