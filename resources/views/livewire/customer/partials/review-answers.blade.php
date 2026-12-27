{{--
  M3: controle-overzicht vóór versturen (schilders): alle antwoorden en foto’s per stap,
  met Wijzigen per blok. Verwacht: $reviewAnswers (CustomerAnswerOverview::forIntake), $intake.
--}}
<div class="mb-5 space-y-3" data-testid="review-answers">
    @foreach ($reviewAnswers as $block)
        <section
            class="rounded-xl border border-[#dde2da] bg-white px-4 py-3 shadow-sm"
            wire:key="review-block-{{ $block['key'] }}"
            data-testid="review-answer-block"
        >
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-sm font-semibold text-[#18201d]">{{ $block['title'] }}</h2>
                <button
                    type="button"
                    wire:click="editFromReview({{ \Illuminate\Support\Js::from($block['edit_question_key']) }}, {{ \Illuminate\Support\Js::from($block['edit_instance_key']) }})"
                    class="inline-flex min-h-11 shrink-0 items-center px-2 text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2"
                    data-testid="review-edit-{{ $block['edit_question_key'] }}"
                >
                    Wijzigen
                </button>
            </div>
            <dl class="-mt-1 divide-y divide-[#eef1ec]">
                @foreach ($block['items'] as $item)
                    <div class="flex items-start justify-between gap-3 py-2">
                        <dt class="text-sm text-[#5e6862]">{{ $item['label'] }}</dt>
                        <dd class="max-w-[60%] break-words text-right text-sm font-medium text-[#18201d]">{{ \App\Domains\Intake\Support\DemoReadableEmail::display($intake, (string) $item['value']) }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($block['photos'] !== [])
                <ul class="mt-2 grid grid-cols-3 gap-2" data-testid="review-answer-photos">
                    @foreach ($block['photos'] as $photo)
                        <li wire:key="review-answer-photo-{{ $photo->id }}">
                            <img
                                src="{{ route('customer.uploads.show', ['token' => $intake->access_token, 'upload' => $photo]) }}"
                                alt="{{ $block['title'] }}"
                                class="aspect-square w-full rounded-lg object-cover"
                                loading="lazy"
                            >
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
</div>
