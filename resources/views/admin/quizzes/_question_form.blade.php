{{--
    Sawal ka form (add + edit). $action, $method ('POST' | 'PUT'), $question (edit par), $submitLabel
    Options: jitne chahe (2–10). Single / True-False: ek sahi (radio). Multiple: ek ya zyada sahi (checkbox).
--}}
@php
    $question = $question ?? null;
    $type = old('type', $question?->type ?? \App\Models\QuizQuestion::SINGLE);
    $blank = ['text' => '', 'correct' => false];
    $options = old('options')
        ? collect(old('options'))->map(fn ($o) => ['text' => (string) ($o['text'] ?? ''), 'correct' => !empty($o['correct'])])->values()->all()
        : ($question
            ? $question->options->map(fn ($o) => ['text' => $o->text, 'correct' => $o->is_correct])->values()->all()
            : [$blank, $blank, $blank, $blank]);
@endphp

<form action="{{ $action }}" method="POST" class="space-y-5"
      x-data="{
          type: @js($type),
          options: @js($options),
          setType(t) {
              if (t === 'true_false') {
                  this.options = [{ text: 'True', correct: true }, { text: 'False', correct: false }];
              } else if (this.type === 'true_false') {
                  this.options = [1, 2, 3, 4].map(() => ({ text: '', correct: false }));
              } else if (t === 'single') {
                  let found = false;
                  this.options.forEach(o => { if (o.correct && !found) { found = true; } else { o.correct = false; } });
              }
              this.type = t;
          },
          mark(i) {
              if (this.type === 'multiple') { this.options[i].correct = !this.options[i].correct; }
              else { this.options.forEach((o, j) => o.correct = j === i); }
          },
          add() { this.options.push({ text: '', correct: false }); },
          remove(i) { if (this.options.length > 2) this.options.splice(i, 1); },
      }">
    @csrf
    @if (($method ?? 'POST') !== 'POST') @method($method) @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-field label="Question type" for="type" name="type" required>
            <select id="type" name="type" class="form-select" @change="setType($event.target.value)">
                @foreach (\App\Models\QuizQuestion::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-field>
        <p class="form-hint self-end pb-3 sm:col-span-2" x-text="{
            single: 'Learner picks one option. Mark the one correct option.',
            multiple: 'Learner can pick several options. Mark every correct option; the answer counts only if all correct options and no wrong ones are picked.',
            true_false: 'Two fixed options. Mark whether True or False is correct.'
        }[type]"></p>
    </div>

    <x-field label="Question" for="question" name="question" required>
        <textarea id="question" name="question" rows="3" required maxlength="2000" class="form-textarea @error('question') is-invalid @enderror" placeholder="e.g. What is the maximum supply of Bitcoin?">{{ old('question', $question?->question) }}</textarea>
    </x-field>

    <div>
        <div class="mb-2 flex items-center justify-between">
            <label class="form-label mb-0">Options <span class="req">*</span></label>
            <span class="text-xs text-slate-500">Tick <span x-text="type === 'multiple' ? 'every correct option' : 'the correct option'"></span></span>
        </div>

        <div class="space-y-2">
            <template x-for="(opt, i) in options" :key="i">
                <div class="flex items-center gap-3 rounded-xl border px-3 py-2"
                     :class="opt.correct ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10' : 'border-slate-200 dark:border-slate-700'">
                    <label class="flex shrink-0 cursor-pointer items-center gap-2 text-xs font-semibold"
                           :class="opt.correct ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500'">
                        <input :type="type === 'multiple' ? 'checkbox' : 'radio'" :checked="opt.correct" @change="mark(i)" class="h-4 w-4">
                        <span class="w-14">Correct</span>
                    </label>
                    <input type="hidden" :name="`options[${i}][correct]`" :value="opt.correct ? 1 : 0">
                    <input type="text" :name="`options[${i}][text]`" x-model="opt.text" :readonly="type === 'true_false'" required maxlength="500"
                           class="form-input flex-1" :placeholder="`Option ${i + 1}`">
                    <button type="button" x-show="type !== 'true_false' && options.length > 2" @click="remove(i)" class="icon-btn icon-btn-danger" title="Remove option">
                        <x-icon name="trash" class="h-[18px] w-[18px]" />
                    </button>
                </div>
            </template>
        </div>

        @error('options')<p class="form-error">{{ $message }}</p>@enderror
        @if ($errors->has('options.*'))<p class="form-error">{{ collect($errors->get('options.*'))->flatten()->first() }}</p>@endif

        <button type="button" x-show="type !== 'true_false' && options.length < 10" @click="add()"
                class="mt-3 flex items-center gap-2 text-sm font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
            <x-icon name="plus" class="h-4 w-4" /> Add option
        </button>
    </div>

    <x-field label="Explanation (optional)" for="explanation" name="explanation" hint="Shown to the learner right after they pick an answer, so they learn why it is right or wrong.">
        <textarea id="explanation" name="explanation" rows="3" maxlength="2000" class="form-textarea @error('explanation') is-invalid @enderror" placeholder="e.g. Bitcoin's code caps the supply at 21 million coins.">{{ old('explanation', $question?->explanation) }}</textarea>
    </x-field>

    <div class="flex justify-end gap-2">
        @isset($cancelUrl)<a href="{{ $cancelUrl }}" class="btn btn-ghost">Cancel</a>@endisset
        <button class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> {{ $submitLabel }}</button>
    </div>
</form>
