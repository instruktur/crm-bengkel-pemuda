<?php

namespace App\Models;

use CodeIgniter\Model;

class ItemCategoryRuleModel extends Model
{
    protected $table            = 'item_category_rules';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['category_name', 'match_type', 'match_value', 'scc_filter'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    /**
     * Resolve the category name for a scc row, using the confirmed detection rules
     * (Kode Item prefix / Nama Barang keyword, optionally scoped to a scc_code prefix like TGP/NGP).
     */
    public function categorize(string $kodeItem, string $namaBarang, string $sccCode): ?string
    {
        static $rules = null;
        if ($rules === null) {
            $rules = $this->findAll();
        }

        $sccCategory = strtoupper(substr($sccCode, 0, 3)); // e.g. TMO, TGP, ADT, NGP

        foreach ($rules as $rule) {
            if ($rule['scc_filter'] !== null && strtoupper($rule['scc_filter']) !== $sccCategory) {
                continue;
            }

            if ($rule['match_type'] === 'kode_item_prefix' && stripos($kodeItem, $rule['match_value']) !== false) {
                return $rule['category_name'];
            }

            // Word-boundary match (not plain substring) -- a naive "contains" check on "BAN" also
            // matches unrelated items like "BAND SA FUEL TANK", found during real-data verification.
            if ($rule['match_type'] === 'nama_barang_keyword') {
                $pattern = '/(?<![A-Z0-9])' . preg_quote(strtoupper($rule['match_value']), '/') . '(?![A-Z0-9])/';
                if (preg_match($pattern, strtoupper($namaBarang)) === 1) {
                    return $rule['category_name'];
                }
            }
        }

        return null;
    }
}
