<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class LgdDirectory
{
    public function sync(string $level): int
    {
        $count = $this->import('states');
        if ($level === 'states') {
            return $count;
        }
        $count = $this->import('districts', 'states', 'state_id');
        if ($level === 'districts') {
            return $count;
        }
        $count = $this->import('talukas', 'districts', 'district_id');
        if ($level === 'talukas') {
            return $count;
        }
        return $this->import('cities', 'talukas', 'taluka_id', 'city')
            + $this->import('villages', 'talukas', 'taluka_id', 'village');
    }

    private function import(string $file, ?string $parent = null, ?string $key = null, ?string $type = null): int
    {
        $parents = $parent ? DB::table($parent)->pluck('id', 'external_code') : [];
        $table = $type ? 'localities' : $file;
        $stream = gzopen(database_path("lgd/{$file}.csv.gz"), 'rb');
        $count = 0;
        $batch = [];
        $now = now();
        $columns = array_filter(['name', 'is_active', 'synced_at', 'updated_at', $key, $type ? 'type' : null]);
        try {
            while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                if (count($row) !== 3 || ($key && !isset($parents[$row[2]]))) {
                    throw new RuntimeException("Invalid {$file} row or missing parent at record ".($count + 1));
                }
                [$code, $name, $parentCode] = $row;
                $record = ['external_code' => $code, 'name' => $name, 'is_active' => true,
                    'synced_at' => $now, 'created_at' => $now, 'updated_at' => $now];
                if ($key) {
                    $record[$key] = $parents[$parentCode];
                }
                if ($type) {
                    $record['type'] = $type;
                }
                $batch[] = $record;
                $count++;
                if (count($batch) === 500) {
                    DB::table($table)->upsert($batch, ['external_code'], $columns);
                    $batch = [];
                }
            }
            if ($batch) {
                DB::table($table)->upsert($batch, ['external_code'], $columns);
            }
        } finally {
            gzclose($stream);
        }
        return $count;
    }
}
