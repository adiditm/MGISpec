<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client feedback 2026-12-01: update every "12 functional materials" phrase across product catalog details (id / en / cn):
 * - ID: 12 MATERIAL FUNGSIONAL DAN KELUARAN (OUTPUT)
 * - EN: 12 FUNCTIONAL MATERIALS AND OUTPUT
 * - CN: 12种功能性材料与输出
 * Works on the live database values (so CMS edits are kept), backs up every changed product to product_content_backups first; down() restores them.
 */
return new class extends Migration
{
    private const BATCH = 'update-12-materials-output-2026-12-01';

    private const COLUMNS = ['short_description', 'description', 'highlights', 'technologies', 'frame_technologies', 'lens_technologies'];

    public function up(): void
    {
        if (! Schema::hasTable('product_content_backups')) {
            Schema::create('product_content_backups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->string('batch', 60)->index();
                $table->longText('payload');
                $table->timestamp('created_at')->nullable();
            });
        }

        $columns = array_values(array_filter(self::COLUMNS, fn ($c) => Schema::hasColumn('products', $c)));

        foreach (DB::table('products')->orderBy('id')->get() as $row) {
            $old = [];
            $update = [];

            foreach ($columns as $col) {
                if ($row->{$col} === null || $row->{$col} === '') {
                    continue;
                }
                $value = json_decode($row->{$col}, true);
                if ($value === null) {
                    continue;
                }
                $clean = $this->clean($value);
                if ($clean !== $value) {
                    $old[$col] = $row->{$col};
                    $update[$col] = json_encode($clean, JSON_UNESCAPED_UNICODE);
                }
            }

            if ($update === []) {
                continue;
            }

            if (! DB::table('product_content_backups')->where('product_id', $row->id)->where('batch', self::BATCH)->exists()) {
                DB::table('product_content_backups')->insert([
                    'product_id' => $row->id,
                    'batch' => self::BATCH,
                    'payload' => json_encode($old, JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                ]);
            }

            DB::table('products')->where('id', $row->id)->update($update + ['updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_content_backups')) {
            return;
        }

        foreach (DB::table('product_content_backups')->where('batch', self::BATCH)->get() as $backup) {
            $old = json_decode($backup->payload, true);
            if (is_array($old)) {
                DB::table('products')->where('id', $backup->product_id)->update($old + ['updated_at' => now()]);
            }
        }
        DB::table('product_content_backups')->where('batch', self::BATCH)->delete();
    }

    /** Recursively walks a decoded column value and updates every string with the replacement rules. */
    public function clean(mixed $value): mixed
    {
        if (is_string($value)) {
            return $this->cleanText($value);
        }
        if (! is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $child) {
            $value[$key] = $this->clean($child);
        }

        return $value;
    }

    private function caseStyle(string $matched): string
    {
        // Decode HTML entities first so "&amp;" does not count as lowercase ASCII letters.
        $decoded = html_entity_decode($matched, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $letters = preg_replace('/[^A-Za-z]+/', '', $decoded);

        if ($letters !== '' && strtoupper($letters) === $letters) {
            return 'upper';
        }

        if (preg_match('/12[\s-]+([A-Za-z])/', $decoded, $m) && ctype_upper($m[1])) {
            return 'title';
        }

        return 'lower';
    }

    private function cleanText(string $text): string
    {
        // 1. Indonesian
        $text = preg_replace_callback(
            '/\b12\s+(?:material\s+dan\s+komponen\s+fungsional(?:\s+(?:canggih|pilihan|terpilih))?|material\s+fungsional(?:\s+(?:canggih|pilihan|terpilih))?|kandungan\s+fungsional(?:\s+(?:canggih|pilihan|terpilih))?|material(?=\s+tersebut\b))(?!\s+dan\s+keluaran)/iu',
            fn (array $m): string => match ($this->caseStyle($m[0])) {
                'upper' => '12 MATERIAL FUNGSIONAL DAN KELUARAN (OUTPUT)',
                'title' => '12 Material Fungsional dan Keluaran (Output)',
                default => '12 material fungsional dan keluaran (output)',
            },
            $text
        );

        // 2. English embedded FRAME & TEMPLE heading form (must run before general EN rule)
        $text = preg_replace_callback(
            '/\b12\s+(?:advanced\s+)?functional\s+frame\s+(&amp;|&|and)\s+temple\s+materials\b(?!\s+and\s+output)/iu',
            function (array $m): string {
                $amp = $m[1];

                return match ($this->caseStyle($m[0])) {
                    'upper' => "12 FUNCTIONAL MATERIALS AND OUTPUT IN THE FRAME {$amp} TEMPLES",
                    'title' => "12 Functional Materials and Output in the Frame {$amp} Temples",
                    default => "12 functional materials and output in the frame {$amp} temples",
                };
            },
            $text
        );

        // 3. English general form
        $text = preg_replace_callback(
            '/\b12(?:-functional-material\b|\s+(?:advanced\s+|selected\s+|integrated\s+)?functional\s+(?:materials\s+and\s+components|materials|components)\b|\s+materials\b(?=\s+form\s+part\b))(?!\s+and\s+output)/iu',
            fn (array $m): string => match ($this->caseStyle($m[0])) {
                'upper' => '12 FUNCTIONAL MATERIALS AND OUTPUT',
                'title' => '12 Functional Materials and Output',
                default => '12 functional materials and output',
            },
            $text
        );

        // 4. Chinese (special forms first, then general form)
        $cnRules = [
            '/12\s*种镜框与镜腿功能性?材料(?!与输出|及输出)(?=与)/u' => '镜框与镜腿中的12种功能性材料及输出',
            '/12\s*种镜框与镜腿功能性?材料(?!与输出|及输出)/u' => '镜框与镜腿中的12种功能性材料与输出',
            '/(?<=与)12(\s*)种(?:先进|精选)?功能性?(?:材料(?:及成分)?|成分)(?!与输出|及输出)/u' => '12$1种功能性材料及输出',
            '/12(\s*)种(?:先进|精选)?功能性?(?:材料(?:及成分)?|成分)(?!与输出|及输出)(?=与)/u' => '12$1种功能性材料及输出',
            '/12(\s*)种(?:先进|精选)?功能性?(?:材料(?:及成分)?|成分)(?!与输出|及输出)/u' => '12$1种功能性材料与输出',
        ];

        return preg_replace(array_keys($cnRules), array_values($cnRules), $text);
    }
};
