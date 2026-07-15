<?php

namespace App\Console\Commands;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;

class GenerateCapstoneGuidePdf extends Command
{
    protected $signature = 'capstone:defense-guide-pdf';

    protected $description = 'Generate the capstone defense guide PDF in docs/';

    public function handle(): int
    {
        $directory = base_path('docs');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $path = $directory.DIRECTORY_SEPARATOR.'Riamel_Capstone_Defense_Guide.pdf';

        Pdf::loadView('docs.capstone-defense-guide', [
            'generatedAt' => now()->timezone('Asia/Manila')->format('Y-m-d H:i T'),
        ])
            ->setPaper('a4')
            ->save($path);

        $this->info("Capstone defense guide saved to: {$path}");

        return self::SUCCESS;
    }
}
