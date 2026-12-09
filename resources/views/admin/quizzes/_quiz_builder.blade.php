{{--
    Ek saath kai sawal banao, phir ek hi baar save. Har sawal accordion mein: ek khula, baqi band.
    "Add another question" → khula wala band, naya khulta hai. Galti wala sawal save par khud khul jata hai.
    $action (store route), $startNumber (pehle se kitne sawal hain)
--}}
@php
    $oldQuestions = collect(old('questions', []))->values()->map(fn ($q) => [
        'type' => (string) ($q['type'] ?? \App\Models\QuizQuestion::SINGLE),
        'question' => (string) ($q['question'] ?? ''),
        'explanation' => (string) ($q['explanation'] ?? ''),
        'options' => collect($q['options'] ?? [])->values()->map(fn ($o) => [
            'text' => (string) ($o['text'] ?? ''),
            'correct' => !empty($o['correct']),
        ])->all(),
    ])->all();

    // Server errors: "questions.2.options" → [2 => message]
    $serverErrors = [];
    foreach ($errors->getMessages() as $key => $messages) {
        if (preg_match('/^questions\.(\d+)\./', $key, $m)) {
            $serverErrors[(int) $m[1]] ??= $messages[0];
        }
    }
@endphp

<form action="{{ $action }}" method="POST" novalidate
      x-data="quizBuilder({ questions: @js($oldQuestions), serverErrors: @js((object) $serverErrors), types: @js(\App\Models\QuizQuestion::TYPES) })"
      @submit="submit($event)">
    @csrf

    <div class="space-y-3">
        <template x-for="(q, qi) in questions" :key="q.key">
            <div class="overflow-hidden rounded-2xl border transition-[border-color,box-shadow,opacity,transform] duration-[650ms] ease-[cubic-bezier(0.65,0,0.35,1)] motion-reduce:transition-none"
                 :data-question="q.key"
                 :style="q.shown ? '' : 'opacity: 0; transform: translateY(12px)'"
                 :class="error(qi) ? 'border-rose-300 dark:border-rose-500/50' : (open === qi ? 'border-brand-300/60 shadow-sm' : 'border-slate-200 dark:border-slate-700')">

                {{-- Header (click = khol / band) --}}
                <div class="flex cursor-pointer select-none items-center gap-3 px-4 py-3 transition-colors duration-[650ms]" :class="open === qi ? 'bg-slate-50/70 dark:bg-slate-900/30' : ''" @click="toggle(qi)">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-sm font-bold text-white" x-text="{{ (int) $startNumber }} + qi + 1"></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-white" x-text="q.question.trim() || 'New question'"></p>
                        <p class="text-xs text-slate-500" x-text="types[q.type] + ' · ' + q.options.length + ' options'"></p>
                    </div>
                    <span x-show="error(qi)" class="badge badge-red" x-text="error(qi)"></span>
                    <span x-show="!error(qi) && !problem(q)" class="badge badge-green">Ready</span>
                    <button type="button" x-show="questions.length > 1" @click.stop="removeQuestion(qi)" class="icon-btn icon-btn-danger" title="Remove this question">
                        <x-icon name="trash" class="h-[18px] w-[18px]" />
                    </button>
                    <span class="icon-btn" aria-hidden="true">
                        <x-icon name="chevron-down" class="h-4 w-4 transition-transform duration-[650ms] ease-[cubic-bezier(0.65,0,0.35,1)]" ::class="open === qi ? 'rotate-180' : ''" />
                    </span>
                </div>

                {{-- Body: height smooth khulti / band hoti hai. Band ho tab bhi form ke saath submit hota hai --}}
                <div class="grid transition-[grid-template-rows] duration-[650ms] ease-[cubic-bezier(0.65,0,0.35,1)] motion-reduce:transition-none" :class="open === qi ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                <div class="min-h-0 overflow-hidden" :inert="open !== qi">
                <div class="space-y-5 border-t border-slate-100 px-4 py-5 transition-opacity duration-[650ms] ease-[cubic-bezier(0.65,0,0.35,1)] dark:border-slate-700/60" :class="open === qi ? 'opacity-100 delay-100' : 'opacity-0'" @input="clearServerError(qi)">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="form-label">Question type <span class="req">*</span></label>
                            <select class="form-select" :name="`questions[${qi}][type]`" @change="setType(q, $event.target.value)">
                                <template x-for="(label, value) in types" :key="value">
                                    <option :value="value" :selected="q.type === value" x-text="label"></option>
                                </template>
                            </select>
                        </div>
                        <p class="form-hint self-end pb-3 sm:col-span-2" x-text="hints[q.type]"></p>
                    </div>

                    <div>
                        <label class="form-label">Question <span class="req">*</span></label>
                        <textarea rows="3" maxlength="2000" class="form-textarea" :name="`questions[${qi}][question]`" x-model="q.question"
                                  :id="`question-${q.key}`" placeholder="e.g. What is the maximum supply of Bitcoin?"></textarea>
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label class="form-label mb-0">Options <span class="req">*</span></label>
                            <span class="text-xs text-slate-500" x-text="q.type === 'multiple' ? 'Tick every correct option' : 'Tick the correct option'"></span>
                        </div>

                        <div class="space-y-2">
                            <template x-for="(opt, oi) in q.options" :key="oi">
                                <div class="flex items-center gap-3 rounded-xl border px-3 py-2"
                                     :class="opt.correct ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10' : 'border-slate-200 dark:border-slate-700'">
                                    <label class="flex shrink-0 cursor-pointer items-center gap-2 text-xs font-semibold"
                                           :class="opt.correct ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500'">
                                        <input :type="q.type === 'multiple' ? 'checkbox' : 'radio'" :checked="opt.correct" @change="mark(q, oi)" class="h-4 w-4">
                                        <span class="w-14">Correct</span>
                                    </label>
                                    <input type="hidden" :name="`questions[${qi}][options][${oi}][correct]`" :value="opt.correct ? 1 : 0">
                                    <input type="text" maxlength="500" class="form-input flex-1" :name="`questions[${qi}][options][${oi}][text]`"
                                           x-model="opt.text" :readonly="q.type === 'true_false'" :placeholder="`Option ${oi + 1}`">
                                    <button type="button" x-show="q.type !== 'true_false' && q.options.length > 2" @click="q.options.splice(oi, 1)" class="icon-btn icon-btn-danger" title="Remove option">
                                        <x-icon name="trash" class="h-[18px] w-[18px]" />
                                    </button>
                                </div>
                            </template>
                        </div>

                        <p class="form-error" x-show="error(qi)" x-text="error(qi)"></p>

                        <button type="button" x-show="q.type !== 'true_false' && q.options.length < 10" @click="q.options.push({ text: '', correct: false })"
                                class="mt-3 flex items-center gap-2 text-sm font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                            <x-icon name="plus" class="h-4 w-4" /> Add option
                        </button>
                    </div>

                    <div>
                        <label class="form-label">Explanation <span class="font-normal text-slate-400">(optional)</span></label>
                        <textarea rows="2" maxlength="2000" class="form-textarea" :name="`questions[${qi}][explanation]`" x-model="q.explanation"
                                  placeholder="e.g. Bitcoin's code caps the supply at 21 million coins."></textarea>
                        <p class="form-hint">Shown to the learner right after they pick an answer, so they learn why it is right or wrong.</p>
                    </div>
                </div>
                </div>
                </div>
            </div>
        </template>
    </div>

    @error('questions')<p class="form-error mt-3">{{ $message }}</p>@enderror

    <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
        <button type="button" @click="addQuestion()" class="btn btn-secondary">
            <x-icon name="plus" class="h-4 w-4" /> Add another question
        </button>
        <button type="submit" class="btn btn-primary">
            <x-icon name="check-circle" class="h-4 w-4" />
            <span x-text="questions.length === 1 ? 'Save question' : `Save ${questions.length} questions`"></span>
        </button>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    let nextKey = 0;
    const blankOptions = () => [1, 2, 3, 4].map(() => ({ text: '', correct: false }));
    const blank = (shown = true) => ({ key: nextKey++, type: 'single', question: '', explanation: '', options: blankOptions(), shown });
    const ANIM = 650;  // ms, CSS duration-[650ms] ke barabar
    const TOP = 96;    // sticky top bar ke neeche
    const EASE = 'cubic-bezier(0.65, 0, 0.35, 1)'; // shuru aur aakhir dono narm
    const ease = t => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
    const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    Alpine.data('quizBuilder', ({ questions, serverErrors, types }) => ({
        types,
        questions: questions.length ? questions.map(q => ({ ...q, key: nextKey++, shown: true })) : [blank()],
        busy: false, // animation ke dauran dobara click na chale
        serverErrors: { ...serverErrors },
        showErrors: false,
        open: 0,
        hints: {
            single: 'Learner picks one option. Tick the one correct option.',
            multiple: 'Learner can pick several. Tick every correct option; the answer counts only if all correct and no wrong options are picked.',
            true_false: 'Two fixed options. Tick whether True or False is correct.',
        },

        init() {
            // Server se galti aayi ho to woh sawal khula
            const first = Object.keys(this.serverErrors)[0];
            if (first !== undefined) this.open = Number(first);
        },
        item(key) { return this.$root.querySelector(`[data-question="${key}"]`); },
        focusQuestion(key) { document.getElementById(`question-${key}`)?.focus({ preventScroll: true }); },

        /**
         * Accordion khulte / band hote waqt screen ko is sawal ke header ke saath dheere se le chalo,
         * taake upar wala panel simte to page jhatka na khaye. keep = header pehle se achhi jagah ho to wahin rahe.
         */
        follow(key, keep = false) {
            const el = this.item(key);
            if (!el) return;
            const start = el.getBoundingClientRect().top;
            const target = keep && start >= TOP && start <= window.innerHeight * 0.45 ? start : TOP;
            if (reduced()) { window.scrollBy(0, start - target); return; }
            const root = document.documentElement;
            root.style.overflowAnchor = 'none'; // browser ki apni scroll adjustment hamare saath na takraye
            // Page ke bilkul neeche hon to bhi scroll ho sake (warna header aage nikal kar wapas aata hai)
            document.body.style.minHeight = (root.scrollHeight + window.innerHeight) + 'px';
            const t0 = performance.now();
            const step = (now) => {
                const p = Math.min(1, (now - t0) / ANIM);
                window.scrollBy(0, el.getBoundingClientRect().top - (start + (target - start) * ease(p)));
                if (p < 1) return requestAnimationFrame(step);
                root.style.overflowAnchor = '';
                document.body.style.minHeight = Math.ceil(window.scrollY + window.innerHeight) + 'px'; // jitni jagah chahiye utni hi
            };
            requestAnimationFrame(step);
        },
        toggle(i) {
            const opening = this.open !== i;
            this.open = opening ? i : null;
            if (opening) this.follow(this.questions[i].key, true);
        },
        /** Purana sawal simatta hai aur naya usi waqt khulta hai (page ki lambai barabar, jhatka nahi) */
        addQuestion() {
            if (this.busy) return;
            this.busy = true;
            this.questions.push(blank(false));
            const i = this.questions.length - 1;
            const key = this.questions[i].key;
            this.$nextTick(() => {
                this.item(key)?.offsetHeight; // chhupi halat paint ho, phir transition
                requestAnimationFrame(() => {
                    this.questions[i].shown = true;
                    this.open = i;
                    this.follow(key);
                    setTimeout(() => { this.focusQuestion(key); this.busy = false; }, ANIM);
                });
            });
        },
        /** Height dheere se 0 tak, phir list se hatao */
        removeQuestion(i) {
            if (this.questions.length < 2 || this.busy) return;
            this.busy = true;
            const key = this.questions[i].key;
            const el = this.item(key);
            if (this.open === i) this.open = null;
            if (el && !reduced()) {
                el.style.height = el.offsetHeight + 'px';
                el.offsetHeight;
                el.style.transition = `height ${ANIM}ms ${EASE}, opacity ${ANIM * 0.6}ms ease, margin ${ANIM}ms ${EASE}, border-width ${ANIM}ms ${EASE}`;
                el.style.height = '0px';
                el.style.opacity = '0';
                el.style.marginTop = '0px';
                el.style.borderWidth = '0px';
            }
            setTimeout(() => {
                const idx = this.questions.findIndex(q => q.key === key);
                this.questions.splice(idx, 1);
                this.serverErrors = {};
                if (this.open !== null && this.open > idx) this.open--;
                this.busy = false;
            }, reduced() ? 0 : ANIM);
        },
        setType(q, t) {
            if (t === 'true_false') {
                q.options = [{ text: 'True', correct: true }, { text: 'False', correct: false }];
            } else if (q.type === 'true_false') {
                q.options = blankOptions();
            } else if (t === 'single') {
                let found = false;
                q.options.forEach(o => { if (o.correct && !found) { found = true; } else { o.correct = false; } });
            }
            q.type = t;
        },
        mark(q, i) {
            if (q.type === 'multiple') { q.options[i].correct = !q.options[i].correct; }
            else { q.options.forEach((o, j) => o.correct = j === i); }
        },
        problem(q) {
            if (!q.question.trim()) return 'Write the question';
            if (q.options.length < 2) return 'Add at least 2 options';
            if (q.options.some(o => !o.text.trim())) return 'Fill in every option';
            const correct = q.options.filter(o => o.correct).length;
            if (q.type === 'multiple' && correct < 1) return 'Tick at least one correct option';
            if (q.type !== 'multiple' && correct !== 1) return 'Tick the correct option';
            return '';
        },
        error(i) {
            return this.serverErrors[i] || (this.showErrors ? this.problem(this.questions[i]) : '');
        },
        clearServerError(i) { delete this.serverErrors[i]; },
        submit(e) {
            const bad = this.questions.findIndex(q => this.problem(q));
            if (bad === -1) return;
            e.preventDefault();
            this.showErrors = true;
            this.open = bad;
            const key = this.questions[bad].key;
            this.follow(key);
            setTimeout(() => this.focusQuestion(key), ANIM);
        },
    }));
});
</script>
@endpush
