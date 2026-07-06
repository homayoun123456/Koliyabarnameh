<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\SurveyRequest;
use App\Models\SurveyResponse;
use App\Models\Task;
use App\Services\SentimentAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * صفحه عمومی نظرسنجی (بدون login، با token یکتا).
 * جریان بعد از ثبت:
 *  - مثبت → نمایش دعوت به ثبت ریویو عمومی (Google Maps / پلتفرم منطقه‌ای per tenant)
 *  - منفی → ساخت task پیگیری داخلی برای اپراتور
 * نکته انطباق: به همه پاسخ‌دهندگان امکان ثبت ریویو نمایش داده می‌شود (بدون review-gating غیراخلاقی)؛
 * تفاوت فقط در ساخت task رسیدگی داخلی برای نارضایتی است.
 */
class SurveyController extends Controller
{
    public function show(string $token)
    {
        $request = SurveyRequest::withoutGlobalScopes()
            ->where('token', $token)
            ->whereIn('status', ['sent', 'opened'])
            ->with(['survey', 'contact'])
            ->firstOrFail();

        $request->update(['status' => 'opened']);

        return view('public.survey', [
            'surveyRequest' => $request,
            'locale' => $request->contact->effectiveLocale(),
            // view چندزبانه با RTL/LTR بر اساس locale — فاز ۱۳
        ]);
    }

    public function submit(Request $httpRequest, string $token, SentimentAnalyzer $analyzer)
    {
        $surveyRequest = SurveyRequest::withoutGlobalScopes()
            ->where('token', $token)
            ->whereIn('status', ['sent', 'opened'])
            ->firstOrFail();

        app()->instance('currentTenantId', $surveyRequest->tenant_id);

        $data = $httpRequest->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'feedback_text' => ['nullable', 'string', 'max:3000'],
            'answers' => ['nullable', 'array'],
        ]);

        $response = SurveyResponse::create([
            'tenant_id' => $surveyRequest->tenant_id,
            'survey_request_id' => $surveyRequest->id,
            'rating' => $data['rating'],
            'feedback_text' => $data['feedback_text'] ?? null,
            'answers_json' => $data['answers'] ?? null,
        ]);

        $surveyRequest->update(['status' => 'completed', 'completed_at' => now()]);

        $sentiment = $analyzer->analyze($response);

        if ($sentiment['sentiment'] === 'negative') {
            Task::create([
                'tenant_id' => $surveyRequest->tenant_id,
                'contact_id' => $surveyRequest->contact_id,
                'type' => 'review_negative_feedback',
                'title' => 'پیگیری نارضایتی بیمار از نظرسنجی',
                'description' => mb_substr((string) ($data['feedback_text'] ?? ''), 0, 500),
                'priority' => 'high',
                'due_at' => now()->addDay(),
            ]);
        }

        $reviewLink = data_get(
            $surveyRequest->contact->tenant->settings,
            'review_link', // per tenant: Google Maps یا پلتفرم منطقه‌ای
        );

        return view('public.survey-thanks', [
            'sentiment' => $sentiment['sentiment'],
            'reviewLink' => $reviewLink,
        ]);
    }
}
