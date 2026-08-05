<?php

namespace App\Services\Import;

use CodeIgniter\Model;

/**
 * Shared flow for the five "upsert, never delete" source files (uein, rev, inf, scc, har).
 * Each concrete importer only needs to say how to turn one source row into one DB row;
 * this base class handles reading the file, chunking, and calling upsertBatch().
 */
abstract class AbstractUpsertImportService
{
    abstract protected function model(): Model;

    /**
     * @param array<string, mixed> $sourceRow one row as produced by SpreadsheetReader (keyed by normalized header)
     * @return array<string, mixed>|null the row to upsert, or null to skip this source row
     */
    abstract protected function mapRow(array $sourceRow): ?array;

    /**
     * Optional hook for subclasses to keep master tables (SA/Mech/etc.) in sync as new codes appear.
     */
    protected function syncMasters(array $mappedRow): void
    {
        // no-op by default
    }

    /**
     * @return array{read: int, upserted: int, skipped: int}
     */
    public function import(string $filePath): array
    {
        $sourceRows = SpreadsheetReader::readRows($filePath);

        $mapped  = [];
        $skipped = 0;

        foreach ($sourceRows as $sourceRow) {
            $row = $this->mapRow($sourceRow);

            if ($row === null) {
                $skipped++;
                continue;
            }

            $this->syncMasters($row);
            $mapped[] = ImportSupport::stampTimestamps($row);
        }

        $model = $this->model();
        foreach (ImportSupport::chunk($mapped) as $chunk) {
            $model->upsertBatch($chunk);
        }

        return [
            'read'     => count($sourceRows),
            'upserted' => count($mapped),
            'skipped'  => $skipped,
        ];
    }
}
