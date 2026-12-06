<?php

namespace App\Console\Commands;

use App\Models\ReportImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SecureReportImages extends Command
{
    protected $signature = 'urbancare:secure-report-images';

    protected $description = 'Move existing report photos from public storage to private storage';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('report-photos');
        $moved = 0;
        $missing = 0;

        ReportImage::query()->orderBy('id')->chunkById(100, function ($images) use ($public, $private, &$moved, &$missing): void {
            foreach ($images as $image) {
                $path = str_replace('\\', '/', (string) $image->image_path);
                if ($path === '' || str_starts_with($path, '/') || str_contains($path, '../')) {
                    $this->warn("Skipped unsafe image path for record {$image->id}.");
                    $missing++;

                    continue;
                }

                if (! $public->exists($path)) {
                    if (! $private->exists($path)) {
                        $this->warn("Source file missing for image record {$image->id}.");
                        $missing++;
                    }

                    continue;
                }

                if (! $private->exists($path) && ! $private->put($path, $public->get($path))) {
                    $this->error("Could not copy image record {$image->id}.");
                    $missing++;

                    continue;
                }

                $public->delete($path);
                $moved++;
            }
        });

        $this->info("Moved {$moved} report photo(s) to private storage.");
        if ($missing > 0) {
            $this->warn("{$missing} photo(s) need review.");
        }

        return $missing > 0 ? self::FAILURE : self::SUCCESS;
    }
}
