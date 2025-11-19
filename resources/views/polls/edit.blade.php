{{-- resources/views/polls/edit.blade.php --}}
@extends('layouts.app')
@section('title', 'Edit Polling')

@section('content')
<div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg p-8">
    <h1 class="text-3xl font-bold mb-8 text-gray-800">Edit Polling</h1>

    <form method="POST" action="{{ route('polls.update', $poll) }}" x-data="pollForm()" x-init="init()">
        @csrf @method('PUT')

        <!-- Title & Status -->
        <div class="grid md:grid-cols-2 gap-6 mb-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Judul Polling</label>
                <input type="text" name="title" x-model="title" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 @error('title') border-red-500 @enderror"
                       placeholder="Contoh: Pemilihan Ketua Kelas"
                       value="{{ old('title', $poll->title) }}">
                @error('title') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" x-model="status" required class="w-full px-4 py-2 border rounded-lg">
                    <option value="active" {{ old('status', $poll->status) === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $poll->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>

        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi (opsional)</label>
            <textarea name="description" x-model="description" rows="3" class="w-full px-4 py-2 border rounded-lg"
                      placeholder="Jelaskan tujuan polling...">{{ old('description', $poll->description) }}</textarea>
        </div>

        <!-- QUESTIONS -->
        <div class="space-y-6">
            <template x-for="(q, qIndex) in questions" :key="q.id ?? qIndex">
                <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 bg-gray-50">
                    <!-- Hidden ID -->
                    <input type="hidden" :name="'questions[' + qIndex + '][id]'" :value="q.id">

                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-semibold text-lg">Pertanyaan <span x-text="qIndex + 1"></span></h3>
                        <button type="button" @click="removeQuestion(qIndex)"
                                class="text-red-600 hover:text-red-700 text-sm"
                                x-show="questions.length > 1">Hapus</button>
                    </div>

                    <div>
                        <input type="text"
                               :name="'questions[' + qIndex + '][text]'"
                               x-model="q.text"
                               required
                               placeholder="Tuliskan pertanyaan..."
                               class="w-full px-4 py-2 border rounded-lg mb-1"
                               :class="{ 'border-red-500': errors[`question_${qIndex}_text`] }">
                        <div x-show="errors[`question_${qIndex}_text`]"
                             class="text-red-500 text-xs"
                             x-text="errors[`question_${qIndex}_text`]"></div>
                    </div>

                    <!-- Answers -->
                    <div class="space-y-3 ml-6 mt-4">
                        <template x-for="(a, aIndex) in q.answers" :key="a.id ?? aIndex">
                            <div class="flex items-center gap-3">
                                <input type="hidden" :name="'questions[' + qIndex + '][answers][' + aIndex + '][id]'" :value="a.id">
                                <div class="flex-1">
                                    <input type="text"
                                           :name="'questions[' + qIndex + '][answers][' + aIndex + '][text]'"
                                           x-model="a.text"
                                           required
                                           placeholder="Jawaban..."
                                           class="w-full px-3 py-2 border rounded-lg"
                                           :class="{ 'border-red-500': errors[`answer_${qIndex}_${aIndex}_text`] }">
                                    <div x-show="errors[`answer_${qIndex}_${aIndex}_text`]"
                                         class="text-red-500 text-xs"
                                         x-text="errors[`answer_${qIndex}_${aIndex}_text`]"></div>
                                </div>
                                <button type="button" @click="removeAnswer(qIndex, aIndex)"
                                        class="text-red-500 hover:text-red-700"
                                        x-show="q.answers.length > 2">X</button>
                            </div>
                        </template>

                        <button type="button" @click="addAnswer(qIndex)"
                                class="text-sm text-indigo-600 hover:text-indigo-800">
                            + Tambah Jawaban
                        </button>
                    </div>
                </div>
            </template>

            <button type="button" @click="addQuestion()"
                    class="text-indigo-600 hover:text-indigo-800 font-medium">
                + Tambah Pertanyaan Baru
            </button>
        </div>

        <div class="flex gap-4 mt-8">
            <button type="submit"
                    class="bg-green-600 text-white px-8 py-3 rounded-lg hover:bg-green-700 font-medium">
                Update Polling
            </button>
            <a href="{{ route('polls.index') }}"
               class="bg-gray-300 text-gray-700 px-8 py-3 rounded-lg hover:bg-gray-400">
                Batal
            </a>
        </div>
    </form>
</div>

<script>
function pollForm() {
    return {
        title: '{{ old('title', $poll->title) }}',
        description: '{{ old('description', $poll->description) }}',
        status: '{{ old('status', $poll->status) }}',

        // AMAN: Gunakan $questionsData dari controller
        questions: @json($questionsData),

        errors: {},

        init() {
            const errorObj = {};
            @foreach($errors->messages() as $key => $messages)
                @foreach($messages as $msg)
                    errorObj['{{ addslashes($key) }}'] = '{{ addslashes($msg) }}';
                @endforeach
            @endforeach
            this.errors = errorObj;

            Object.keys(this.errors).forEach(key => {
                const qMatch = key.match(/^questions\.(\d+)\.text$/);
                const aMatch = key.match(/^questions\.(\d+)\.answers\.(\d+)\.text$/);
                if (qMatch) {
                    this.errors[`question_${qMatch[1]}_text`] = this.errors[key];
                    delete this.errors[key];
                } else if (aMatch) {
                    this.errors[`answer_${aMatch[1]}_${aMatch[2]}_text`] = this.errors[key];
                    delete this.errors[key];
                }
            });
        },

        addQuestion() {
            this.questions.push({
                id: null,
                text: '',
                answers: [{ id: null, text: '' }, { id: null, text: '' }]
            });
        },

        removeQuestion(index) {
            if (this.questions.length > 1) {
                this.questions.splice(index, 1);
            }
        },

        addAnswer(qIndex) {
            this.questions[qIndex].answers.push({ id: null, text: '' });
        },

        removeAnswer(qIndex, aIndex) {
            if (this.questions[qIndex].answers.length > 2) {
                this.questions[qIndex].answers.splice(aIndex, 1);
            }
        }
    }
}
</script>
@endsection