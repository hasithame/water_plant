<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class ExpenseCategoryModel extends Model
{
    protected string $table = 'expense_categories';

    public function allActiveForSelect(): array
    {
        return $this->db->query(
            'SELECT id, code, name FROM expense_categories WHERE is_active = 1 ORDER BY name ASC'
        )->fetchAll();
    }
}
