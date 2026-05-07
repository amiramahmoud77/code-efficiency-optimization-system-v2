<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CodeSubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'project_id'   => $this->project_id,
            'file_id'      => $this->file_id,
            'language'     => $this->language,
            'status'       => $this->status,
            'code_content' => $this->code_content,
            'submitted_at' => $this->created_at->format('Y-m-d H:i'),
            'analysis'     => $this->analysisResult ? [
                'efficiency_score'  => $this->analysisResult->efficiency_score,
                'issues_count'      => count($this->analysisResult->issues_found ?? []),
                'suggestions_count' => count($this->analysisResult->suggestions ?? []),
            ] : null,
        ];
    }
}