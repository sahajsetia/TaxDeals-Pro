<?php

namespace App\Livewire\Portal;

use App\Models\PortalAnswer;
use App\Models\PortalQuestion;
use Livewire\Component;

class QuestionsIndex extends Component
{
    public array $answers = [];

    public function submitAnswer(int $questionId): void
    {
        $question = PortalQuestion::whereHas('taxCase', function ($q) {
            $q->where('client_id', auth()->id());
        })->findOrFail($questionId);

        $answerText = $this->answers[$questionId] ?? '';

        if (empty(trim($answerText))) {
            $this->addError("answers.{$questionId}", 'Please provide an answer.');
            return;
        }

        PortalAnswer::create([
            'portal_question_id' => $question->id,
            'answered_by' => auth()->id(),
            'answer' => trim($answerText),
        ]);

        unset($this->answers[$questionId]);
    }

    public function render()
    {
        $user = auth()->user();

        $unanswered = PortalQuestion::whereHas('taxCase', function ($q) use ($user) {
            $q->where('client_id', $user->id);
        })
            ->where('is_answered', false)
            ->with(['taxCase.serviceType'])
            ->latest()
            ->get();

        $answered = PortalQuestion::whereHas('taxCase', function ($q) use ($user) {
            $q->where('client_id', $user->id);
        })
            ->where('is_answered', true)
            ->with(['taxCase.serviceType', 'answers'])
            ->latest()
            ->take(20)
            ->get();

        return view('livewire.portal.questions-index', [
            'unanswered' => $unanswered,
            'answered' => $answered,
        ]);
    }
}
