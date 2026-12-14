<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use App\Models\Task;
use App\Services\AttachmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(private readonly AttachmentService $attachments)
    {
    }

    public function index(Task $task): AnonymousResourceCollection
    {
        return AttachmentResource::collection($this->attachments->list($task));
    }

    public function store(StoreAttachmentRequest $request, Task $task): JsonResponse
    {
        $attachment = $this->attachments->upload($task, $request->file('file'), $request->user());

        return response()->json([
            'message' => 'Anexo enviado com sucesso.',
            'data' => (new AttachmentResource($attachment))->resolve($request),
        ], 201);
    }

    public function show(Attachment $attachment): AttachmentResource
    {
        return new AttachmentResource($this->attachments->show($attachment));
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        return $this->attachments->download($attachment);
    }

    public function destroy(Request $request, Attachment $attachment): JsonResponse
    {
        $this->attachments->delete($attachment, $request->user());

        return response()->json(null, 204);
    }
}
