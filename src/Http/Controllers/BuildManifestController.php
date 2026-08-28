<?php

namespace Readymate\BuildSync\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Readymate\BuildSync\Actions\CreateBuildArchive;

class BuildManifestController
{
    /**
     * The cheap half of the base side: the id of the build this install is
     * currently serving. A client compares it with what it last installed and
     * only downloads the archive when the two differ, so this endpoint stays
     * safe to poll.
     */
    public function __invoke(): JsonResponse
    {
        $buildId = CreateBuildArchive::buildId();

        if ($buildId === null) {
            return response()->json([
                'build_id' => null,
                'message' => 'This install has no compiled build — run "npm run build" here first.',
            ], 404);
        }

        return response()->json([
            'build_id' => $buildId,
            'build_path' => CreateBuildArchive::relativeBuildPath(),
        ]);
    }
}
