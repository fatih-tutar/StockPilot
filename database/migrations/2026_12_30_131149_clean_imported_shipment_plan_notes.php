<?php

use App\Enums\ShipmentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $artifactLines = [
            'Manuel kayıt',
            ...array_map(fn (ShipmentType $type) => $type->value, ShipmentType::cases()),
        ];

        DB::table('shipments')
            ->whereNotNull('notes')
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($artifactLines): void {
                foreach ($rows as $row) {
                    $cleaned = $this->cleanedNotes((string) $row->notes, $artifactLines);

                    if ($cleaned !== $row->notes) {
                        DB::table('shipments')->where('id', $row->id)->update([
                            'notes' => $cleaned,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Import leftovers cannot be restored reliably.
    }

    /**
     * @param  list<string>  $artifactLines
     */
    private function cleanedNotes(string $notes, array $artifactLines): ?string
    {
        $lines = preg_split("/\r\n|\n|\r/", $notes) ?: [];
        $kept = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '' || in_array($trimmed, $artifactLines, true) || preg_match('/^Kilo:\s*.+$/', $trimmed) === 1) {
                continue;
            }

            $kept[] = $trimmed;
        }

        return $kept === [] ? null : implode("\n", $kept);
    }
};
