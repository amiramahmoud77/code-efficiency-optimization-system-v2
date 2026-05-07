<?php

namespace App\Services\AI;

use App\Models\CodeSubmission;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CodeAnalysisService
{
    private $apiKey;
    private $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.openai.api_key');
        $this->baseUrl = 'https://api.openai.com/v1';
    }

    public function analyzeCode(CodeSubmission $submission): array
    {
        try {
            $prompt = $this->buildAnalysisPrompt($submission->code_content, $submission->language);
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/chat/completions', [
                'model' => 'gpt-4',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an expert code analyst. Provide detailed analysis with efficiency scores, issues, and optimization suggestions.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.3,
                'max_tokens' => 2000,
            ]);

            if (!$response->successful()) {
                throw new \Exception('AI service error: ' . $response->body());
            }

            return $this->parseAIResponse($response->json());
        } catch (\Exception $e) {
            Log::error('AI Analysis failed', ['error' => $e->getMessage()]);
            return $this->getFallbackAnalysis($submission);
        }
    }

    private function buildAnalysisPrompt(string $code, string $language): string
    {
        return "Analyze this {$language} code and provide:
        
1. Efficiency score (0-100)
2. Performance issues found
3. Code quality issues
4. Security vulnerabilities
5. Optimization suggestions
6. Refactored/optimized version

Code to analyze:
```{$language}
{$code}
```

Respond in JSON format with keys: efficiency_score, performance_issues, quality_issues, security_issues, suggestions, optimized_code.";
    }

    private function parseAIResponse(array $response): array
    {
        $content = $response['choices'][0]['message']['content'];
        $analysis = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid AI response format');
        }

        return [
            'efficiency_score' => $analysis['efficiency_score'] ?? 75,
            'issues_found' => array_merge(
                $analysis['performance_issues'] ?? [],
                $analysis['quality_issues'] ?? [],
                $analysis['security_issues'] ?? []
            ),
            'suggestions' => $analysis['suggestions'] ?? [],
            'optimized_code' => $analysis['optimized_code'] ?? '',
            'raw_output' => $content,
        ];
    }

    private function getFallbackAnalysis(CodeSubmission $submission): array
    {
        return [
            'efficiency_score' => 70,
            'issues_found' => [
                ['type' => 'info', 'description' => 'AI service unavailable - using basic analysis', 'line' => null],
            ],
            'suggestions' => [
                ['title' => 'AI Integration', 'description' => 'Configure OpenAI API for advanced analysis'],
            ],
            'optimized_code' => $submission->code_content,
            'raw_output' => 'Fallback analysis - AI service unavailable',
        ];
    }
}
