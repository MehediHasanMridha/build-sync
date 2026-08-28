<?php

namespace Readymate\BuildSync\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Readymate\BuildSync\Actions\CreateBuildArchive;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BuildArchiveController
{
    /**
     * The compiled build as a single zip. The checksum travels in a header so
     * the client can prove the download arrived intact before unpacking it over
     * a working build.
     */
    public function __invoke(CreateBuildArchive $archive): BinaryFileResponse|JsonResponse
    {
        try {
            $built = $archive->handle();
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        return response()
            ->download($built['path'], 'build-'.substr($built['build_id'], 0, 12).'.zip', [
                'Content-Type' => 'application/zip',
                'X-Build-Id' => $built['build_id'],
                'X-Archive-Sha256' => $built['sha256'],
                'X-Archive-Files' => (string) $built['files'],
            ])
            ->setPrivate();
    }
}
