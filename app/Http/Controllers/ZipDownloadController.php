<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use Illuminate\Support\Str;
use STS\ZipStream\Facades\Zip;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ZipDownloadController extends Controller
{
    public function download(Request $request)
    {
        $files = $request->query('files', []);

        $fileRoute = $request->query('route');
        $name = $request->query('name');

        if (empty($files)) {
            abort(400, 'Geen bestanden opgegeven');
        }

        // Alleen bestanden uit deze mappen, en niet daarbuiten (geen ../)
        abort_unless(in_array($fileRoute, ['details', 'documentation', 'marketing', 'pricelist'], true), 403);

        $root = realpath(public_path('storage/' . $fileRoute));
        abort_unless($root !== false && is_array($files), 404);

        $paths = [];

        foreach ($files as $fileName) {
            $path = is_string($fileName) ? realpath($root . DIRECTORY_SEPARATOR . $fileName) : false;

            abort_unless($path !== false && is_file($path) && str_starts_with($path, $root . DIRECTORY_SEPARATOR), 403);

            $paths[] = $path;
        }

        $filename = Str::slug($name) . '.zip';

        $zip = Zip::create($filename);

        foreach ($paths as $path) {
            $zip->add($path);
        }

        return $zip;
    }
}
