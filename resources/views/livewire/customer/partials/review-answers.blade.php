{{--
  M3: controle-overzicht vóór versturen (schilders): alle antwoorden en foto’s per stap,
  met Wijzigen per blok. Verwacht: $reviewAnswers (CustomerAnswerOverview::forIntake), $intake.
--}}
<style>
    @media (min-width: 640px) {
        [data-testid="review-answers"] .fv3-1-review-value { max-width: 60%; }
    }
</style>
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
                    {{-- FV3-1: op mobiel staat de waarde onder het label, zodat e-mail en adres niet smal afbreken. --}}
                    <div class="flex flex-col gap-1 py-2 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                        <dt class="text-sm text-[#5e6862]">{{ $item['label'] }}</dt>
                        <dd class="fv3-1-review-value break-words text-left text-sm font-medium text-[#18201d] sm:text-right">{{ \App\Domains\Intake\Support\DemoReadableEmail::display($intake, (string) $item['value']) }}</dd>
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
