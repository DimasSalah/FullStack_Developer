<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskStreamController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        return response()->stream(function () {
            while (! connection_aborted()) {
                echo "event: snapshot\n";
                echo 'data: '.Task::query()->latest()->limit(10)->get()->toJson()."\n\n";
                flush();
                sleep(5);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
