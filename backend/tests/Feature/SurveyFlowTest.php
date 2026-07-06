<?php

declare(strict_types=1);

use App\Models\Contact;
use App\Models\Survey;
use App\Models\SurveyRequest;
use App\Models\SurveyResponse;
use App\Models\Task;
use App\Models\Tenant;

// فاز ۶ — جریان کامل نظرسنجی عمومی /s/{token} (مثبت و منفی)

beforeEach(function () {
    $this->tenant = Tenant::create([
        'name' => 'Clinic', 'slug' => 'clinic',
        'settings' => ['review_link' => 'https://maps.google.com/example'],
    ]);

    $this->contact = Contact::create([
        'tenant_id' => $this->tenant->id, 'phone' => '+989120000001', 'locale' => 'fa',
    ]);

    $survey = Survey::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'ESWL 90d',
        'questions_json' => [],
    ]);

    $this->surveyRequest = SurveyRequest::create([
        'tenant_id' => $this->tenant->id,
        'survey_id' => $survey->id,
        'contact_id' => $this->contact->id,
        'token' => 'tok-123',
        'status' => 'sent',
        'scheduled_for' => now(),
        'sent_at' => now(),
    ]);
});

it('shows the survey form and marks the request opened', function () {
    $this->get('/s/tok-123')
        ->assertOk()
        ->assertSee('نظرسنجی درمان')
        ->assertSee('name="_token"', escape: false); // فرم CSRF دارد

    expect($this->surveyRequest->fresh()->status)->toBe('opened');
});

it('returns 404 for unknown or already completed tokens', function () {
    $this->get('/s/nope')->assertNotFound();

    $this->surveyRequest->update(['status' => 'completed']);
    $this->get('/s/tok-123')->assertNotFound();
});

it('completes the positive flow and shows the public review link to everyone', function () {
    $this->post('/s/tok-123', ['rating' => 5, 'feedback_text' => 'عالی بود'])
        ->assertOk()
        ->assertSee('https://maps.google.com/example');

    expect($this->surveyRequest->fresh()->status)->toBe('completed')
        ->and(SurveyResponse::withoutGlobalScopes()->count())->toBe(1)
        ->and(Task::withoutGlobalScopes()->count())->toBe(0); // رضایت → بدون task داخلی
});

it('creates an internal follow-up task on negative feedback but still shows review link', function () {
    $response = $this->post('/s/tok-123', ['rating' => 1, 'feedback_text' => 'برخورد بد بود']);

    // انطباق: لینک ریویو به همه نمایش داده می‌شود (بدون review-gating)
    $response->assertOk()->assertSee('https://maps.google.com/example');

    $task = Task::withoutGlobalScopes()->first();
    expect($task)->not->toBeNull()
        ->and($task->type)->toBe('review_negative_feedback')
        ->and($task->priority)->toBe('high')
        ->and($task->contact_id)->toBe($this->contact->id);
});

it('rejects submissions without a rating', function () {
    $this->from('/s/tok-123')->post('/s/tok-123', ['feedback_text' => 'x'])
        ->assertRedirect('/s/tok-123')
        ->assertSessionHasErrors('rating');
});
