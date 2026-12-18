<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Replaces the five home hero banners (desktop + mobile, id / en / cn) with the new material from the client
 * ("HOME SLIDER NEW / website MGISPECOFFICIAL"), packaged as public/content-import/home-sliders-2026-12-19.zip.
 *
 * The new files carry a "-202612" suffix so browsers and caches fetch them fresh; the old files stay on disk,
 * so down() simply points the slides back at them. Slides are matched by their Indonesian desktop image name.
 */
return new class extends Migration
{
    private const SUFFIX = '-202612';

    public function up(): void
    {
        $this->extractMedia(public_path('content-import/home-sliders-2026-12-19.zip'));

        for ($n = 1; $n <= 5; $n++) {
            $row = DB::table('sliders')->where('desktop_image', 'like', '%slider-'.$n.'-desktop-id%')->first();
            if (! $row) {
                continue;
            }

            $update = ['updated_at' => now()];
            foreach (['desktop', 'mobile'] as $kind) {
                $col = $kind.'_image';
                $val = json_decode((string) $row->{$col}, true);
                if (! is_array($val)) {
                    $val = [];
                }
                foreach (['id', 'en', 'cn'] as $lang) {
                    $val[$lang] = "sliders/slider-{$n}-{$kind}-{$lang}".self::SUFFIX.'.webp';
                }
                $update[$col] = json_encode($val, JSON_UNESCAPED_SLASHES);
            }
            DB::table('sliders')->where('id', $row->id)->update($update);
        }
    }

    public function down(): void
    {
        foreach (DB::table('sliders')->get() as $row) {
            $update = [];
            foreach (['desktop_image', 'mobile_image'] as $col) {
                $val = json_decode((string) $row->{$col}, true);
                if (! is_array($val)) {
                    continue;
                }
                foreach ($val as $lang => $path) {
                    if (is_string($path) && str_contains($path, self::SUFFIX.'.webp')) {
                        $val[$lang] = str_replace(self::SUFFIX.'.webp', '.webp', $path);
                    }
                }
                $update[$col] = json_encode($val, JSON_UNESCAPED_SLASHES);
            }
            $update && DB::table('sliders')->where('id', $row->id)->update($update + ['updated_at' => now()]);
        }
    }

    /** Copies every slide file from the zip to the public disk (and into public/storage when it is a separate copy). */
    private function extractMedia(string $zipFile): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP-extension zip belum aktif di server ini.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipFile) !== true) {
            throw new RuntimeException('home-sliders-2026-12-19.zip tidak ditemukan di public/content-import.');
        }

        $disk = Storage::disk('public');
        $publicDir = public_path('storage');
        $mirror = is_dir($publicDir) && ! is_link($publicDir)
            && realpath($publicDir) !== realpath($disk->path(''));

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_ends_with($name, '/') || str_contains($name, '..')) {
                continue;
            }
            $content = (string) $zip->getFromIndex($i);
            $disk->put($name, $content);
            if ($mirror) {
                File::ensureDirectoryExists(dirname($publicDir.'/'.$name));
                File::put($publicDir.'/'.$name, $content);
            }
        }
        $zip->close();
    }
};
