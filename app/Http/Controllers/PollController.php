<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PollController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $polls = Poll::with(['questions.answers'])->latest()->get();
        return view('polls.index', compact('polls'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $questionsData = $this->buildQuestionsData(old('questions'));
        return view('polls.create', compact('questionsData'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255|unique:polls,title',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'questions' => 'required|array|min:1',
            'questions.*.text' => 'required|string',
            'questions.*.answers' => 'required|array|min:2',
            'questions.*.answers.*.text' => 'required|string',
        ]);

        DB::transaction(function () use ($validated) {
            $poll = Poll::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
            ]);

            foreach ($validated['questions'] as $qIndex => $q) {
                $question = $poll->questions()->create([
                    'text' => $q['text'],
                    'order' => $qIndex,
                ]);

                foreach ($q['answers'] as $aIndex => $a) {
                    $question->answers()->create([
                        'text' => $a['text'],
                        'order' => $aIndex,
                    ]);
                }
            }
        });

        return redirect()->route('polls.index')->with('success', 'Polling berhasil dibuat!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Poll $poll)
    {
        $poll->load('questions.answers');
        return view('polls.show', compact('poll'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Poll $poll)
    {
        $poll->load('questions.answers');
        $questionsData = $this->buildQuestionsData(old('questions'), $poll);
        return view('polls.edit', compact('poll', 'questionsData'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Poll $poll)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255|unique:polls,title,' . $poll->id,
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'questions' => 'required|array|min:1',
            'questions.*.id' => 'nullable|exists:questions,id',
            'questions.*.text' => 'required|string',
            'questions.*.answers' => 'required|array|min:2',
            'questions.*.answers.*.id' => 'nullable|exists:answers,id',
            'questions.*.answers.*.text' => 'required|string',
        ]);

        DB::transaction(function () use ($validated, $poll) {
            $poll->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
            ]);

            $inputQuestionIds = [];

            foreach ($validated['questions'] as $qIndex => $q) {
                $question = $poll->questions()->updateOrCreate(
                    ['id' => $q['id'] ?? null],
                    ['text' => $q['text'], 'order' => $qIndex]
                );

                $inputQuestionIds[] = $question->id;

                $inputAnswerIds = [];
                foreach ($q['answers'] as $aIndex => $a) {
                    $answer = $question->answers()->updateOrCreate(
                        ['id' => $a['id'] ?? null],
                        ['text' => $a['text'], 'order' => $aIndex]
                    );
                    $inputAnswerIds[] = $answer->id;
                }

                // Hapus jawaban yang dihapus
                $question->answers()->whereNotIn('id', $inputAnswerIds)->delete();
            }

            // Hapus pertanyaan yang dihapus
            $poll->questions()->whereNotIn('id', $inputQuestionIds)->delete();
        });

        return redirect()->route('polls.index')->with('success', 'Polling berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Poll $poll)
    {
        $poll->delete();
        return redirect()->route('polls.index')
            ->with('success', 'Polling berhasil dihapus permanen!');
    }

    // ===================================================================
    // HELPER: Build questions data for create/edit (handles old() input)
    // ===================================================================
    private function buildQuestionsData($oldQuestions = null, $poll = null)
    {
        // Jika validasi gagal → gunakan old() input
        if ($oldQuestions && is_array($oldQuestions)) {
            return collect($oldQuestions)->map(function ($q, $index) {
                $answers = collect($q['answers'] ?? [])->map(fn($a) => [
                    'id' => $a['id'] ?? null,
                    'text' => $a['text'] ?? ''
                ])->values()->all();

                // Pastikan minimal 2 jawaban
                while (count($answers) < 2) {
                    $answers[] = ['id' => null, 'text' => ''];
                }

                return [
                    'id' => $q['id'] ?? null,
                    'text' => $q['text'] ?? '',
                    'answers' => $answers
                ];
            })->values()->all();
        }

        // Jika tidak ada old() → gunakan data dari $poll (untuk edit)
        if ($poll && $poll->questions) {
            return $poll->questions->map(function ($q) {
                return [
                    'id' => $q->id,
                    'text' => $q->text,
                    'answers' => $q->answers->map(fn($a) => [
                        'id' => $a->id,
                        'text' => $a->text
                    ])->toArray()
                ];
            })->toArray();
        }

        // Default fallback (untuk create pertama kali)
        return [
            [
                'id' => null,
                'text' => '',
                'answers' => [
                    ['id' => null, 'text' => ''],
                    ['id' => null, 'text' => '']
                ]
            ]
        ];
    }
}