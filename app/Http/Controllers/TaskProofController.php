<?php

namespace App\Http\Controllers;

use App\Models\TaskProof;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskProofController extends Controller
{
    public function show(Request $request, TaskProof $proof): BinaryFileResponse|StreamedResponse
    {
        $proof->loadMissing('task');
        $user = $request->user();

        if (! $user || (! $user->isAdmin() && $proof->task->user_id !== $user->id)) {
            abort(403);
        }

        if (! Storage::disk('local')->exists($proof->file_path)) {
            abort(404);
        }

        if ($request->boolean('download') || ! $proof->isImage()) {
            return Storage::disk('local')->download($proof->file_path, $proof->original_name);
        }

        return response()->file(Storage::disk('local')->path($proof->file_path), [
            'Content-Type' => $proof->mime_type ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function destroy(Request $request, TaskProof $proof): RedirectResponse
    {
        $proof->loadMissing('task');
        $user = $request->user();

        if (! $user || $proof->task->user_id !== $user->id) {
            abort(403);
        }

        if ($proof->task->isCompleted() || $proof->task->isPendingReview()) {
            return back()->withErrors([
                'proofs' => 'Proof files cannot be deleted while the task is under admin review or already approved.',
            ]);
        }

        Storage::disk('local')->delete($proof->file_path);
        $proof->delete();

        return back()->with('status', 'Proof file removed.');
    }
}
