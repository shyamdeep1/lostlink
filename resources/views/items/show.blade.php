@extends('layouts.app')

@section('content')
    <section class="item-detail-hero">
        <a class="item-detail__back" href="{{ route('items.index') }}"><span aria-hidden="true">&#8592;</span> {{ __('messages.item_show.back_to_all') }}</a>

        <div class="item-detail__layout">
            <div class="item-detail__visual">
                @if ($item->images->isNotEmpty())
                    <img src="{{ asset('storage/'.$item->images->first()->path) }}" alt="{{ $item->title }}" style="width:100%;height:100%;object-fit:cover;display:block">
                @else
                    <div class="item-detail__placeholder" aria-label="{{ __('messages.item_show.photo_coming_soon_aria') }}">
                        <span class="item-detail__placeholder-shape"></span>
                        <span class="item-detail__placeholder-line"></span>
                        <span class="item-detail__placeholder-label">{!! __('messages.item_show.photo_coming_soon_label') !!}</span>
                    </div>
                @endif
                <span class="item-detail__status">{{ $item->type->value === 'found' ? __('messages.item_show.found_item_badge') : __('messages.item_show.lost_item_badge') }}</span>
                <span class="item-detail__photo-note">{{ __('messages.item_show.reported_time', ['time' => $item->created_at->diffForHumans()]) }}</span>
            </div>

            <div class="item-detail__content">
                <p class="home-kicker">{{ $item->category->display_name }} · {{ __('messages.item_show.type_report_kicker', ['type' => __('messages.status.' . $item->type->value)]) }}</p>
                @if (session('status'))
                    <p style="color:#067647;font-size:.875rem;margin:0 0 1rem">{{ session('status') }}</p>
                @endif
                <h1>{{ $item->title }}</h1>
                <p class="item-detail__summary">{{ $item->description }}</p>

                <div class="item-detail__facts">
                    <div><span>{{ __('messages.item_show.last_seen') }}</span><strong>{{ $item->location }}</strong></div>
                    @php
                        $when = $item->date_occurred->isToday()
                            ? __('messages.item_show.when_today')
                            : ($item->date_occurred->isYesterday()
                                ? __('messages.item_show.when_yesterday')
                                : $item->date_occurred->format('D, j M Y'));
                    @endphp
                    <div><span>{{ __('messages.item_show.when') }}</span><strong>{{ $when }}</strong></div>
                </div>

                <div class="item-detail__actions">
                    @auth
                        @if ($item->user_id !== auth()->id() && $item->status === \App\Enums\ItemStatus::Active)
                            <button class="home-button home-button--dark" type="button" data-claim-open>{{ __('messages.items.claim_item') }} <span aria-hidden="true">&#8599;</span></button>
                        @endif
                    @endauth
                    @guest
                        <a class="home-button home-button--dark" href="{{ route('login') }}">{{ __('messages.item_show.log_in_to_claim') }}</a>
                    @endguest
                    <button class="item-detail__share" type="button" data-share-item><span aria-hidden="true">&#8599;</span> {{ __('messages.item_show.share_report') }}</button>
                </div>

                @auth
                    @if ($item->user_id !== auth()->id() && $item->status === \App\Enums\ItemStatus::Active)
                        <details style="margin-top:1rem" @if ($errors->has('reason')) open @endif>
                            <summary style="cursor:pointer;color:#667085;font-size:.875rem">{{ __('messages.items_show.flag_summary') }}</summary>
                            <form method="POST" action="{{ route('reports.store', $item) }}" style="margin-top:.75rem">
                                @csrf
                                <label for="report-reason" style="display:block;font-size:.875rem;margin-bottom:.25rem">{{ __('messages.items_show.flag_label') }}</label>
                                <textarea id="report-reason" name="reason" rows="3" maxlength="255" required placeholder="{{ __('messages.items_show.flag_placeholder') }}" style="width:100%;box-sizing:border-box">{{ old('reason') }}</textarea>
                                @error('reason')
                                    <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
                                @enderror
                                <button class="home-button home-button--dark" type="submit" style="margin-top:.75rem">{{ __('messages.items_show.flag_submit') }}</button>
                            </form>
                        </details>
                    @endif
                @endauth

                <p class="item-detail__updated">{{ __('messages.item_show.report_id_prefix', ['id' => str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)]) }} <span aria-hidden="true">·</span> {{ __('messages.item_show.updated_time', ['time' => $item->updated_at->diffForHumans()]) }}</p>
            </div>
        </div>
    </section>

    <section class="item-detail-note" aria-label="{{ __('messages.item_show.guidance_aria') }}">
        <div class="item-detail-note__icon" aria-hidden="true">&#10003;</div>
        <div>
            <p class="home-kicker">{{ __('messages.item_show.guidance_kicker') }}</p>
            <h2>{{ __('messages.item_show.guidance_title') }}</h2>
        </div>
        <p>{{ __('messages.item_show.guidance_body') }}</p>
    </section>

    @auth
        @if ($item->user_id !== auth()->id() && $item->status === \App\Enums\ItemStatus::Active)
            <div class="claim-modal" data-claim-modal hidden>
                <div class="claim-modal__backdrop" data-claim-close></div>
                <section class="claim-modal__panel" role="dialog" aria-modal="true" aria-labelledby="claim-title">
                    <button class="claim-modal__close" type="button" aria-label="{{ __('messages.item_show.close_claim_aria') }}" data-claim-close>&#10005;</button>
                    <p class="home-kicker">{{ __('messages.item_show.claim_kicker') }}</p>
                    <h2 id="claim-title">{{ __('messages.item_show.claim_title') }}</h2>
                    <p>{{ __('messages.item_show.claim_body') }}</p>
                    <form class="claim-modal__form" action="{{ route('claims.store', $item) }}" method="POST">
                        @csrf
                        <label for="claim-message">{{ __('messages.item_show.claim_message_label') }}</label>
                        <textarea id="claim-message" name="message" rows="4" placeholder="{{ __('messages.item_show.claim_placeholder') }}">{{ old('message') }}</textarea>
                        @error('message')
                            <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
                        @enderror
                        <button class="home-button home-button--dark" type="submit">{{ __('messages.item_show.send_claim_request') }} <span aria-hidden="true">&#8599;</span></button>
                    </form>
                </section>
            </div>
        @endif
    @endauth

    @if (auth()->id() === $item->user_id)
        <section class="item-detail-hero" style="padding-top:0">
            <div style="max-width:1180px;margin:0 auto;width:100%">
                <h2>{{ __('messages.item_show.claims_for_report') }}</h2>
                @if ($claims->isEmpty())
                    <p style="margin-top:1rem;color:#667085">{{ __('messages.item_show.no_claims') }}</p>
                @else
                    @foreach ($claims as $claim)
                        <div style="border:1px solid #e4e7ec;border-radius:12px;padding:1rem;margin-top:1rem">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem">
                                <strong>{{ $claim->claimant->name }}</strong>
                                <small style="color:#667085">{{ $claim->created_at->diffForHumans() }}</small>
                            </div>
                            <p style="margin:.75rem 0">{{ $claim->message }}</p>
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem">
                                <span>{{ __('messages.item_show.claim_status_label') }} <strong>{{ __('messages.status.' . $claim->status->value) }}</strong></span>
                                @if ($claim->status === \App\Enums\ClaimStatus::Pending && $item->status === \App\Enums\ItemStatus::Active)
                                    <div style="display:flex;gap:.5rem;align-items:center">
                                        <form method="POST" action="{{ route('claims.approve', $claim) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('messages.confirm.approve_claim')) }})">
                                            @csrf
                                            @method('PATCH')
                                            <button class="home-button home-button--dark" type="submit">{{ __('messages.admin.approve') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('claims.reject', $claim) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="home-button home-button--lime" type="submit">{{ __('messages.admin.reject') }}</button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                            @if ($claim->status === \App\Enums\ClaimStatus::Approved)
                                <p style="margin:.5rem 0 0;font-size:.875rem">{{ __('messages.item_show.contact_label') }} <a href="mailto:{{ $claim->claimant->email }}">{{ $claim->claimant->email }}</a></p>
                            @endif
                        </div>
                    @endforeach
                @endif

                @if ($item->status !== \App\Enums\ItemStatus::Resolved)
                    <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;margin-top:1.5rem">
                        <a class="home-button home-button--dark" href="{{ route('items.edit', $item) }}">{{ __('messages.items_show.edit_button') }}</a>
                        <form method="POST" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('messages.items_show.delete_confirm')) }})" style="margin:0">
                            @csrf
                            @method('DELETE')
                            <button class="home-button home-button--lime" type="submit">{{ __('messages.items_show.delete_button') }}</button>
                        </form>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <script>
        (() => {
            const openButton = document.querySelector('[data-claim-open]');
            const modal = document.querySelector('[data-claim-modal]');
            const closeButtons = document.querySelectorAll('[data-claim-close]');
            const shareButton = document.querySelector('[data-share-item]');

            if (openButton && modal) {
                const closeModal = () => {
                    modal.hidden = true;
                    document.body.classList.remove('claim-modal-open');
                };

                openButton.addEventListener('click', () => {
                    modal.hidden = false;
                    document.body.classList.add('claim-modal-open');
                    modal.querySelector('textarea').focus();
                });

                closeButtons.forEach((button) => button.addEventListener('click', closeModal));
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && !modal.hidden) closeModal();
                });

                @if ($errors->has('message'))
                    modal.hidden = false;
                    document.body.classList.add('claim-modal-open');
                    modal.querySelector('textarea').focus();
                @endif
            }

            shareButton?.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(window.location.href);
                    shareButton.innerHTML = '<span aria-hidden="true">&#10003;</span> Link copied';
                } catch (error) {
                    shareButton.innerHTML = '<span aria-hidden="true">&#8599;</span> Copy link';
                }
            });
        })();
    </script>
@endsection
