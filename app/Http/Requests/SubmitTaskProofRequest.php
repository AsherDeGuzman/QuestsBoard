<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class SubmitTaskProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Task|null $task */
        $task = $this->route('task');

        return $this->user() !== null
            && $task !== null
            && $task->user_id === $this->user()->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Task|null $task */
        $task = $this->route('task');
        $hasExistingProofs = $task !== null && $task->proofs()->exists();

        return [
            'submission_note' => ['nullable', 'string', 'max:2000'],
            'proofs' => [$hasExistingProofs ? 'nullable' : 'required', 'array', 'min:1', 'max:5'],
            'proofs.*' => [
                'required',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,txt,md,csv,xls,xlsx,ppt,pptx,zip',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proofs.required' => 'Please attach at least one image or file as proof of completion before submitting for admin review.',
            'proofs.min' => 'Please attach at least one proof file.',
            'proofs.max' => 'You can upload up to 5 proof files per submission.',
            'proofs.*.max' => 'Each proof file must be 10 MB or smaller.',
            'proofs.*.mimes' => 'Proof files must be an image (JPG, PNG, GIF, WebP) or document/archive (PDF, DOC, DOCX, TXT, MD, CSV, XLS, XLSX, PPT, PPTX, ZIP).',
        ];
    }
}
