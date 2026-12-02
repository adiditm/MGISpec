<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Replaces the product detail banners (products.banner_image, editable in Filament CMS under Produk -> Foto -> Banner thumbnail)
 * for all 46 products using the 48 WebP files packaged in public/content-import/product-banners-2026-12-02.zip.
 *
 * Original banner_image values are backed up to product_content_backups first, so down() restores them cleanly.
 */
return new class extends Migration
{
    private const BATCH = 'product-banners-2026-12-02';

    /** @var array<string, array{id: string, en: string, cn: string}> */
    private const BANNERS = [
        'MGI-KID13-PNK' => [
            'id' => 'products/banners/mgispec-kid13-pink-id-202612.webp',
            'en' => 'products/banners/mgispec-kid13-pink-id-202612.webp',
            'cn' => 'products/banners/mgispec-kid13-pink-id-202612.webp',
        ],
        'MGI-KID29-BLU' => [
            'id' => 'products/banners/mgispec-kid29-blue-id-202612.webp',
            'en' => 'products/banners/mgispec-kid29-blue-id-202612.webp',
            'cn' => 'products/banners/mgispec-kid29-blue-id-202612.webp',
        ],
        'MGI-MS016-BLK' => [
            'id' => 'products/banners/mgispec-safety-glasses-ms016-black-id-202612.webp',
            'en' => 'products/banners/mgispec-safety-glasses-ms016-black-en-202612.webp',
            'cn' => 'products/banners/mgispec-safety-glasses-ms016-black-cn-202612.webp',
        ],
        'MGI-MS131-BLK' => [
            'id' => 'products/banners/mgispec-ms131-black-id-202612.webp',
            'en' => 'products/banners/mgispec-ms131-black-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms131-black-id-202612.webp',
        ],
        'MGI-MS131-BRN' => [
            'id' => 'products/banners/mgispec-ms131-brown-id-202612.webp',
            'en' => 'products/banners/mgispec-ms131-brown-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms131-brown-id-202612.webp',
        ],
        'MGI-MS138B-RED' => [
            'id' => 'products/banners/mgispec-ms138b-red-id-202612.webp',
            'en' => 'products/banners/mgispec-ms138b-red-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms138b-red-id-202612.webp',
        ],
        'MGI-MS14-GRY' => [
            'id' => 'products/banners/mgispec-ms14-grey-id-202612.webp',
            'en' => 'products/banners/mgispec-ms14-grey-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms14-grey-id-202612.webp',
        ],
        'MGI-MS161-COF' => [
            'id' => 'products/banners/mgispec-ms161-coffee-id-202612.webp',
            'en' => 'products/banners/mgispec-ms161-coffee-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms161-coffee-id-202612.webp',
        ],
        'MGI-MS191-LEO' => [
            'id' => 'products/banners/mgispec-ms191-leopard-print-id-202612.webp',
            'en' => 'products/banners/mgispec-ms191-leopard-print-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms191-leopard-print-id-202612.webp',
        ],
        'MGI-MS28-BLK' => [
            'id' => 'products/banners/mgispec-ms28-black-id-202612.webp',
            'en' => 'products/banners/mgispec-ms28-black-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms28-black-id-202612.webp',
        ],
        'MGI-MS28-TEA' => [
            'id' => 'products/banners/mgispec-ms28-tea-id-202612.webp',
            'en' => 'products/banners/mgispec-ms28-tea-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms28-tea-id-202612.webp',
        ],
        'MGI-MS35-BLK' => [
            'id' => 'products/banners/mgispec-ms35-black-id-202612.webp',
            'en' => 'products/banners/mgispec-ms35-black-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms35-black-id-202612.webp',
        ],
        'MGI-MS35-RED' => [
            'id' => 'products/banners/mgispec-ms35-red-id-202612.webp',
            'en' => 'products/banners/mgispec-ms35-red-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms35-red-id-202612.webp',
        ],
        'MGI-MS41-BLK' => [
            'id' => 'products/banners/mgispec-ms41-black-id-202612.webp',
            'en' => 'products/banners/mgispec-ms41-black-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms41-black-id-202612.webp',
        ],
        'MGI-MS41-GLS' => [
            'id' => 'products/banners/mgispec-ms41-gloss-black-id-202612.webp',
            'en' => 'products/banners/mgispec-ms41-gloss-black-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms41-gloss-black-id-202612.webp',
        ],
        'MGI-MS44-BLK' => [
            'id' => 'products/banners/mgispec-ms44-black-id-202612.webp',
            'en' => 'products/banners/mgispec-ms44-black-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms44-black-id-202612.webp',
        ],
        'MGI-MS44-GRN' => [
            'id' => 'products/banners/mgispec-ms44-green-id-202612.webp',
            'en' => 'products/banners/mgispec-ms44-green-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms44-green-id-202612.webp',
        ],
        'MGI-MS45-GRN' => [
            'id' => 'products/banners/mgispec-ms45-green-id-202612.webp',
            'en' => 'products/banners/mgispec-ms45-green-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms45-green-id-202612.webp',
        ],
        'MGI-MS45-RED' => [
            'id' => 'products/banners/mgispec-ms45-red-id-202612.webp',
            'en' => 'products/banners/mgispec-ms45-red-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms45-red-id-202612.webp',
        ],
        'MGI-MS610-WHT' => [
            'id' => 'products/banners/mgispec-ms610-white-id-202612.webp',
            'en' => 'products/banners/mgispec-ms610-white-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms610-white-id-202612.webp',
        ],
        'MGI-MS67-BLK' => [
            'id' => 'products/banners/mgispec-ms67-black-id-202612.webp',
            'en' => 'products/banners/mgispec-ms67-black-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms67-black-id-202612.webp',
        ],
        'MGI-MS67-BLU' => [
            'id' => 'products/banners/mgispec-ms67-blue-id-202612.webp',
            'en' => 'products/banners/mgispec-ms67-blue-id-202612.webp',
            'cn' => 'products/banners/mgispec-ms67-blue-id-202612.webp',
        ],
        'MGI-PC47-COF' => [
            'id' => 'products/banners/mgispec-pc47-coffee-id-202612.webp',
            'en' => 'products/banners/mgispec-pc47-coffee-id-202612.webp',
            'cn' => 'products/banners/mgispec-pc47-coffee-id-202612.webp',
        ],
        'MGI-PC47-YEL' => [
            'id' => 'products/banners/mgispec-pc47-yellow-id-202612.webp',
            'en' => 'products/banners/mgispec-pc47-yellow-id-202612.webp',
            'cn' => 'products/banners/mgispec-pc47-yellow-id-202612.webp',
        ],
        'MGI-SG013-LEO' => [
            'id' => 'products/banners/mgispec-sg013-leopard-print-id-202612.webp',
            'en' => 'products/banners/mgispec-sg013-leopard-print-id-202612.webp',
            'cn' => 'products/banners/mgispec-sg013-leopard-print-id-202612.webp',
        ],
        'MGI-SG09-COF' => [
            'id' => 'products/banners/mgispec-sg09-coffee-brown-id-202612.webp',
            'en' => 'products/banners/mgispec-sg09-coffee-brown-id-202612.webp',
            'cn' => 'products/banners/mgispec-sg09-coffee-brown-id-202612.webp',
        ],
        'MGI-SG09-NVY' => [
            'id' => 'products/banners/mgispec-sg09-navy-blue-id-202612.webp',
            'en' => 'products/banners/mgispec-sg09-navy-blue-id-202612.webp',
            'cn' => 'products/banners/mgispec-sg09-navy-blue-id-202612.webp',
        ],
        'MGI-SG63-BLK' => [
            'id' => 'products/banners/mgispec-sg63-black-optical-id-202612.webp',
            'en' => 'products/banners/mgispec-sg63-black-optical-id-202612.webp',
            'cn' => 'products/banners/mgispec-sg63-black-optical-id-202612.webp',
        ],
        'MGI-TT196-DGY' => [
            'id' => 'products/banners/mgispec-tt196-dark-grey-id-202612.webp',
            'en' => 'products/banners/mgispec-tt196-dark-grey-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt196-dark-grey-id-202612.webp',
        ],
        'MGI-TT196-PCH' => [
            'id' => 'products/banners/mgispec-tt196-peach-id-202612.webp',
            'en' => 'products/banners/mgispec-tt196-peach-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt196-peach-id-202612.webp',
        ],
        'MGI-TT22-BLK' => [
            'id' => 'products/banners/mgispec-tt22-black-id-202612.webp',
            'en' => 'products/banners/mgispec-tt22-black-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt22-black-id-202612.webp',
        ],
        'MGI-TT22-TEA' => [
            'id' => 'products/banners/mgispec-tt22-tea-id-202612.webp',
            'en' => 'products/banners/mgispec-tt22-tea-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt22-tea-id-202612.webp',
        ],
        'MGI-TT22-YEL' => [
            'id' => 'products/banners/mgispec-tt22-yellow-id-202612.webp',
            'en' => 'products/banners/mgispec-tt22-yellow-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt22-yellow-id-202612.webp',
        ],
        'MGI-TT23-RED' => [
            'id' => 'products/banners/mgispec-tt23-red-id-202612.webp',
            'en' => 'products/banners/mgispec-tt23-red-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt23-red-id-202612.webp',
        ],
        'MGI-TT26-BLK' => [
            'id' => 'products/banners/mgispec-tt26-black-id-202612.webp',
            'en' => 'products/banners/mgispec-tt26-black-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt26-black-id-202612.webp',
        ],
        'MGI-TT26-COF' => [
            'id' => 'products/banners/mgispec-tt26-coffee-id-202612.webp',
            'en' => 'products/banners/mgispec-tt26-coffee-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt26-coffee-id-202612.webp',
        ],
        'MGI-TT26-LEO' => [
            'id' => 'products/banners/mgispec-tt26-leopard-print-id-202612.webp',
            'en' => 'products/banners/mgispec-tt26-leopard-print-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt26-leopard-print-id-202612.webp',
        ],
        'MGI-TT26-RED' => [
            'id' => 'products/banners/mgispec-tt26-red-id-202612.webp',
            'en' => 'products/banners/mgispec-tt26-red-id-202612.webp',
            'cn' => 'products/banners/mgispec-tt26-red-id-202612.webp',
        ],
        'MGI-UT157-BLU' => [
            'id' => 'products/banners/mgispec-ut157-blue-id-202612.webp',
            'en' => 'products/banners/mgispec-ut157-blue-id-202612.webp',
            'cn' => 'products/banners/mgispec-ut157-blue-id-202612.webp',
        ],
        'MGI-UT157-GRY' => [
            'id' => 'products/banners/mgispec-ut157-grey-id-202612.webp',
            'en' => 'products/banners/mgispec-ut157-grey-id-202612.webp',
            'cn' => 'products/banners/mgispec-ut157-grey-id-202612.webp',
        ],
        'MGI-UT157-RED' => [
            'id' => 'products/banners/mgispec-ut157-red-id-202612.webp',
            'en' => 'products/banners/mgispec-ut157-red-id-202612.webp',
            'cn' => 'products/banners/mgispec-ut157-red-id-202612.webp',
        ],
        'MGI-UT157-TEA' => [
            'id' => 'products/banners/mgispec-ut157-tea-id-202612.webp',
            'en' => 'products/banners/mgispec-ut157-tea-id-202612.webp',
            'cn' => 'products/banners/mgispec-ut157-tea-id-202612.webp',
        ],
        'MGI-UT158-BLU' => [
            'id' => 'products/banners/mgispec-ut158-blue-id-202612.webp',
            'en' => 'products/banners/mgispec-ut158-blue-id-202612.webp',
            'cn' => 'products/banners/mgispec-ut158-blue-id-202612.webp',
        ],
        'MGI-UT158-GRY' => [
            'id' => 'products/banners/mgispec-ut158-grey-id-202612.webp',
            'en' => 'products/banners/mgispec-ut158-grey-id-202612.webp',
            'cn' => 'products/banners/mgispec-ut158-grey-id-202612.webp',
        ],
        'MGI-UT158-RED' => [
            'id' => 'products/banners/mgispec-ut158-red-id-202612.webp',
            'en' => 'products/banners/mgispec-ut158-red-id-202612.webp',
            'cn' => 'products/banners/mgispec-ut158-red-id-202612.webp',
        ],
        'MGI-UT158-TEA' => [
            'id' => 'products/banners/mgispec-ut158-tea-id-202612.webp',
            'en' => 'products/banners/mgispec-ut158-tea-id-202612.webp',
            'cn' => 'products/banners/mgispec-ut158-tea-id-202612.webp',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('products', 'banner_image')) {
            return;
        }

        if (! Schema::hasTable('product_content_backups')) {
            Schema::create('product_content_backups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->string('batch', 60)->index();
                $table->longText('payload');
                $table->timestamp('created_at')->nullable();
            });
        }

        $this->extractMedia(public_path('content-import/product-banners-2026-12-02.zip'));

        foreach (self::BANNERS as $sku => $paths) {
            $row = DB::table('products')->where('sku', $sku)->first();
            if (! $row) {
                continue;
            }

            if (! DB::table('product_content_backups')->where('product_id', $row->id)->where('batch', self::BATCH)->exists()) {
                DB::table('product_content_backups')->insert([
                    'product_id' => $row->id,
                    'batch' => self::BATCH,
                    'payload' => json_encode(['banner_image' => $row->banner_image], JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                ]);
            }

            DB::table('products')->where('id', $row->id)->update([
                'banner_image' => json_encode($paths, JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ]);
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

    /** Copies every banner file from the zip to the public disk (and into public/storage when distinct). */
    private function extractMedia(string $zipFile): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP-extension zip belum aktif di server ini.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipFile) !== true) {
            throw new RuntimeException('product-banners-2026-12-02.zip tidak ditemukan di public/content-import.');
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
