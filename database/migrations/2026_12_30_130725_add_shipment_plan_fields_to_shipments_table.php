<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->boolean('is_manual')->default(false)->after('notes');
            $table->boolean('on_shipment_plan')->default(true)->after('is_manual');
            $table->decimal('weight_kg', 12, 3)->nullable()->after('on_shipment_plan');
        });

        DB::table('shipments')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                $notes = (string) ($row->notes ?? '');
                $updates = [];

                if (str_contains($notes, 'Manuel kayıt')) {
                    $updates['is_manual'] = true;
                }

                if ($row->weight_kg === null && preg_match('/(?:^|\n)Kilo:\s*(.+)$/m', $notes, $matches) === 1) {
                    $weight = $this->legacyWeight($matches[1]);
                    if ($weight !== null) {
                        $updates['weight_kg'] = $weight;
                    }
                }

                if ($updates !== []) {
                    DB::table('shipments')->where('id', $row->id)->update($updates);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['is_manual', 'on_shipment_plan', 'weight_kg']);
        });
    }

    private function legacyWeight(string $value): ?string
    {
        $parts = preg_split('/\s*,\s*/', trim($value)) ?: [];
        $total = 0.0;
        $found = false;

        foreach ($parts as $part) {
            if ($part === '' || ! is_numeric($part)) {
                continue;
            }

            $total += (float) $part;
            $found = true;
        }

        return $found ? number_format($total, 3, '.', '') : null;
    }
};
