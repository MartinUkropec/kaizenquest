<?php

namespace App\Http\Controllers\Ai;

use App\Domain\Llm\LlmException;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\TutorMessage;
use App\Services\Ai\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TutorController extends Controller
{
    /** Prefix of an in-stream error line; the client renders it as an error, not an answer. */
    public const string ERROR_MARKER = "\u{0}ERROR:";

    public function ask(Request $request, Module $module, Tutor $tutor): StreamedResponse
    {
        $question = $request->validate(['message' => ['required', 'string', 'max:4000']])['message'];

        return response()->stream(function () use ($tutor, $module, $question) {
            try {
                foreach ($tutor->ask($module, $question) as $chunk) {
                    echo $chunk;
                    $this->flush();
                }
            } catch (LlmException $e) {
                echo self::ERROR_MARKER.$e->getMessage();
                $this->flush();
            }
        }, headers: [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no', // nginx: do not buffer the stream
        ]);
    }

    public function clear(Module $module): RedirectResponse
    {
        TutorMessage::query()->where('module_id', $module->id)->delete();

        return back();
    }

    private function flush(): void
    {
        if (ob_get_level() > 0) {
            ob_flush();
        }

        flush();
    }
}
