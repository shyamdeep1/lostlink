@extends('layouts.app')

@section('content')
    <section class="posts-page">
        <div class="posts-page__heading">
            <div>
                <p class="home-kicker">{{ __('messages.claims_mine.heading_kicker') }}</p>
                @if (session('status'))
                    <p style="color:#067647;font-size:.875rem;margin:0 0 1rem">{{ session('status') }}</p>
                @endif
                <h1>{!! __('messages.claims_mine.heading_title') !!}</h1>
                <p>{{ __('messages.claims_mine.heading_copy') }}</p>
            </div>
        </div>

        <section class="posts-panel" aria-labelledby="claims-title">
            <div class="posts-panel__topline">
                <div>
                    <p class="home-kicker">{{ __('messages.claims_mine.requests_kicker') }}</p>
                    <h2 id="claims-title">{{ __('messages.nav.my_claims') }}</h2>
                </div>
            </div>

            @if ($claims->isEmpty())
                <div style="padding:2rem 0">
                    <p style="color:#667085;font-size:.9375rem;margin:0 0 1rem">{{ __('messages.claims_mine.empty') }}</p>
                    <a class="home-button home-button--dark" href="{{ route('items.index') }}">{{ __('messages.nav.browse_items') }} <span aria-hidden="true">&#8599;</span></a>
                </div>
            @else
                <div style="display:flex;flex-direction:column;gap:1rem;margin-top:1.5rem">
                    @php
                        $statusKeys = [
                            'pending' => 'messages.status.pending',
                            'approved' => 'messages.status.approved',
                            'rejected' => 'messages.status.rejected',
                        ];
                    @endphp
                    @foreach ($claims as $claim)
                        <div style="border:1px solid #e4e7ec;border-radius:12px;padding:1rem;margin-top:1rem">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem">
                                <strong>
                                    @if ($claim->item)
                                        <a href="{{ route('items.show', $claim->item) }}" style="color:var(--nav-ink);text-decoration:none">{{ $claim->item->title }}</a>
                                    @else
                                        {{ __('messages.claims_mine.deleted_report') }}
                                    @endif
                                </strong>
                                <small style="color:#667085">{{ $claim->created_at->diffForHumans() }}</small>
                            </div>
                            <p style="margin:.75rem 0">{{ $claim->message }}</p>
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem">
                                <span>{!! __('messages.claims_mine.status_line', ['status' => '<strong>' . e(__($statusKeys[$claim->status->value] ?? 'messages.status.pending')) . '</strong>']) !!}</span>
                                <small style="color:#667085">
                                    @if ($claim->status === \App\Enums\ClaimStatus::Pending)
                                        {{ __('messages.claims_mine.note_pending') }}
                                    @elseif ($claim->status === \App\Enums\ClaimStatus::Approved)
                                        {{ __('messages.claims_mine.note_approved') }}
                                    @elseif ($claim->status === \App\Enums\ClaimStatus::Rejected)
                                        {{ __('messages.claims_mine.note_rejected') }}
                                    @endif
                                </small>
                            </div>
                            @if ($claim->status === \App\Enums\ClaimStatus::Approved && $claim->item && $claim->item->user)
                                <p style="margin:.5rem 0 0;font-size:.875rem">{!! __('messages.claims_mine.item_owner', ['name' => e($claim->item->user->name), 'email' => '<a href="mailto:' . e($claim->item->user->email) . '">' . e($claim->item->user->email) . '</a>']) !!}</p>
                            @endif
                            @if ($claim->status === \App\Enums\ClaimStatus::Pending)
                                <form method="POST" action="{{ route('claims.withdraw', $claim) }}" onsubmit="return confirm('{{ __('messages.claims_mine.confirm_withdraw') }}')" style="margin-top:1rem">
                                    @csrf
                                    @method('DELETE')
                                    <button class="home-button home-button--lime" type="submit">{{ __('messages.claims_mine.withdraw') }}</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div style="margin-top:1.5rem">
                    {{ $claims->links('pagination::default') }}
                </div>
            @endif
        </section>
    </section>
@endsection
