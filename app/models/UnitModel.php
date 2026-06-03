<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class UnitModel extends Model
{
    protected string $table = 'units';

    public function allActive(): array
    {
        return $this->db->query('SELECT * FROM units WHERE is_active = 1 ORDER BY name ASC')->fetchAll();
    }
}
