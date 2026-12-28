<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Report;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    private const SECTION_COSTS = [
        'swot' => 5,
        'pricing' => 5,
        'risk' => 5,
        'kpi' => 10,
        'marketing' => 20,
        'growth' => 20,
    ];

    public function generate(Request $request)
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer'],
            'selected_sections' => ['required', 'array', 'list', 'min:1', 'max:6'],
            'selected_sections.*' => ['required', 'distinct', Rule::in([...array_keys(self::SECTION_COSTS), 'bundle'])],
        ]);

        $selected = $data['selected_sections'];
        $isBundle = $selected === ['bundle'];

        if (!$isBundle && in_array('bundle', $selected, true)) {
            throw ValidationException::withMessages(['selected_sections' => 'Choose the bundle or individual sections.']);
        }

        $project = Project::where('id', $data['project_id'])
            ->where('user_id', 1)
            ->firstOrFail();

        $requested = $isBundle ? array_keys(self::SECTION_COSTS) : $selected;
        $apiKey = config('services.groq.key');

        if (!is_string($apiKey) || trim($apiKey) === '') {
            return response()->json(['message' => 'Set GROQ_API_KEY in the Laravel environment to generate a report.'], 503);
        }

        try {
            $response = Http::acceptJson()
                ->withToken($apiKey)
                ->connectTimeout(10)
                ->timeout(60)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => config('services.groq.model'),
                    'messages' => [
                        ['role' => 'user', 'content' => $this->buildPrompt($project, $requested)],
                    ],
                    'max_completion_tokens' => 4000,
                ]);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Could not reach Groq.'], 502);
        }

        if (!$response->successful()) {
            return response()->json(['message' => 'Groq could not generate a report.'], 502);
        }

        $text = $response->json('choices.0.message.content');
        $sections = is_string($text) ? $this->parseSections($text, $requested) : [];

        if (count($sections) !== count($requested)) {
            return response()->json(['message' => 'Groq returned an incomplete report. Try again.'], 502);
        }

        $report = Report::create([
            'user_id' => 1,
            'project_id' => $project->id,
            'credits_used' => $isBundle ? 50 : array_sum(array_intersect_key(self::SECTION_COSTS, array_flip($selected))),
            'sections' => $sections,
            'selected_sections' => $selected,
        ]);

        return response()->json($report, 201);
    }

    private function buildPrompt(Project $project, array $sections): string
    {
        $isArabic = $project->language === 'العربية';

        $sectionTitles = collect($sections)
            ->map(fn($s) => "[{$s}]")
            ->join(', ');

        if ($isArabic) {
            return "You are a professional business consultant.
IMPORTANT: Write ALL content in Arabic only. Do not use any other language.
IMPORTANT: Use ONLY these exact section markers in English: {$sectionTitles}

Business Info:
- Type: {$project->business_type}
- Stage: {$project->stage}
- Employees: {$project->employees}
- Budget: {$project->budget}
- Market: {$project->market}
- Competitors: {$project->competitors}

Write a detailed strategy report. Start each section with its marker in square brackets.
Only Arabic text in the content. No mixed languages. No intro or conclusion.";
        }

        return "You are a professional business consultant specialized in {$project->business_type} companies.
Business Type: {$project->business_type}
Stage: {$project->stage}
Employees: {$project->employees}
Budget: {$project->budget}
Target Market: {$project->market}
Competitors: {$project->competitors}

Write a comprehensive strategy report. Start each section with its marker in square brackets.
Required sections: {$sectionTitles}
No intro or conclusion. Only the requested sections.";
    }

    private function parseSections(string $text, array $requested): array
    {
        $markers = implode('|', $requested);
        $pattern = '/^\h*\[('.$markers.')\]\h*(.*?)(?=^\h*\[(?:'.$markers.')\]|\z)/ims';
        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);

        $sections = [];
        foreach ($matches as [, $key, $value]) {
            $content = trim($value);

            if ($content !== '') {
                $sections[strtolower($key)] = $content;
            }
        }

        return $sections;
    }

    public function show($id)
    {
        $report = Report::where('id', $id)
            ->where('user_id', 1)
            ->with('project')
            ->firstOrFail();

        return response()->json($report);
    }
}
