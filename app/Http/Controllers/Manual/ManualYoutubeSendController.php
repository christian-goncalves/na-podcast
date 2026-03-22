<?php

declare(strict_types=1);

namespace App\Http\Controllers\Manual;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manual\ManualYoutubeSendRequest;
use App\Services\Videos\ManualVideoSendService;

final class ManualYoutubeSendController extends Controller
{
    public function index()
    {
        return view('manual.youtube-send');
    }

    public function store(ManualYoutubeSendRequest $request, ManualVideoSendService $service)
    {
        $result = $service->handle((string) $request->validated('youtube_url'));

        if ($result['status'] === 'duplicate') {
            return redirect()
                ->route('manual.youtube.index')
                ->with('status_type', 'warning')
                ->with('status_message', 'Este video ja foi registrado anteriormente e nao sera reenviado.');
        }

        if ($result['status'] === 'created') {
            return redirect()
                ->route('manual.youtube.index')
                ->with('status_type', 'success')
                ->with('status_message', 'Video salvo e envio para WhatsApp colocado na fila com sucesso.');
        }

        return redirect()
            ->route('manual.youtube.index')
            ->withInput()
            ->with('status_type', 'error')
            ->with('status_message', 'Nao foi possivel processar o envio manual agora. Tente novamente.');
    }
}