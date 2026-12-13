@extends('layouts.app')

@section('content')
    <section class="direct-chat-page"
        data-direct-chat-root
        data-socket-url="{{ rtrim($socketUrl, '/') }}"
        data-token-url="{{ route('chat.token') }}"
        data-send-url="{{ route('chat.direct.store', $claim) }}"
        data-room-id="{{ $room->id }}"
        data-user-id="{{ auth()->id() }}"
        data-csrf="{{ csrf_token() }}"
        data-label-you="{{ __('messages.direct_chat.you_label') }}"
        data-state-connecting="{{ __('messages.group_chat.state_connecting') }}"
        data-state-live="{{ __('messages.group_chat.state_live') }}"
        data-state-offline="{{ __('messages.group_chat.state_offline') }}"
        data-send-failed="{{ __('messages.group_chat.send_failed') }}">
        <a class="item-detail__back" href="{{ route('items.show', $item) }}"><span aria-hidden="true">&#8592;</span> {{ __('messages.direct_chat.back_to_report') }}</a>

        <div class="direct-chat-page__heading">
            <div>
                <p class="home-kicker">{{ __('messages.direct_chat.kicker') }}</p>
                <h1>{!! __('messages.direct_chat.heading') !!}</h1>
                <p>{{ __('messages.direct_chat.subtitle') }}</p>
            </div>
            <div class="direct-chat-page__secure"><span aria-hidden="true">&#10003;</span><strong>{!! __('messages.direct_chat.private_room_badge') !!}</strong><small>{{ __('messages.direct_chat.only_you_two') }}</small></div>
        </div>

        <div class="direct-chat-room">
            <aside class="direct-chat-room__profile">
                <div class="direct-chat-room__person"><div class="direct-chat-room__avatar">{{ mb_strtoupper(mb_substr($otherUser->name, 0, 1)) }}</div><div><p class="home-kicker">{{ __('messages.direct_chat.talking_with') }}</p><h2>{{ $otherUser->name }}</h2><span><i></i>{{ __('messages.direct_chat.online_now') }}</span></div></div>
                <div class="direct-chat-room__item"><p class="home-kicker">{{ __('messages.direct_chat.about_this_report') }}</p><strong>{{ $item->title }}</strong><span>{{ __('messages.status.' . $item->type->value) }} · {{ $item->location }}</span><a href="{{ route('items.show', $item) }}">{{ __('messages.direct_chat.view_report') }} <span aria-hidden="true">&#8594;</span></a></div>
                <div class="direct-chat-room__safety"><p class="home-kicker">{{ __('messages.direct_chat.keep_it_safe') }}</p><p>{{ __('messages.direct_chat.safety_note') }}</p></div>
            </aside>

            <section class="direct-chat-room__conversation" aria-label="{{ __('messages.direct_chat.conversation_aria', ['name' => $otherUser->name]) }}">
                <header class="direct-chat-room__header"><div><p class="home-kicker">{{ __('messages.direct_chat.claim_conversation') }}</p><h2>{{ $item->title }}</h2></div><span class="direct-chat-room__secure-label"><span aria-hidden="true">&#128274;</span> {{ __('messages.direct_chat.private_label') }}</span></header>
                <div class="direct-chat-messages" data-direct-messages aria-live="polite">
                    @if ($messages->isEmpty())
                        <p class="direct-chat-messages__date" data-chat-empty>{{ __('messages.group_chat.empty') }}</p>
                    @else
                        <p class="direct-chat-messages__date">{{ __('messages.group_chat.latest') }}</p>
                        @foreach ($messages as $m)
                            @php
                                $mine = $m->user_id === auth()->id();
                                $avatarMod = $mine ? ' direct-chat-message__avatar--lime' : '';
                            @endphp
                            <div class="direct-chat-message {{ $mine ? 'direct-chat-message--sent' : 'direct-chat-message--received' }}" data-message-id="{{ $m->id }}" data-user-id="{{ $m->user_id }}"><span class="direct-chat-message__avatar{{ $avatarMod }}">{{ mb_strtoupper(mb_substr($m->user->name, 0, 1)) }}</span><div><strong>{{ $mine ? __('messages.direct_chat.you_label') : $m->user->name }} <small data-chat-time="{{ $m->created_at->toIso8601String() }}">{{ $m->created_at->format('g:i A') }}</small></strong><p>{{ $m->body }}</p></div></div>
                        @endforeach
                    @endif
                </div>
                <form class="direct-chat-composer" data-direct-form><label class="sr-only" for="direct-message">{{ __('messages.direct_chat.write_label') }}</label><input id="direct-message" type="text" placeholder="{{ __('messages.direct_chat.write_placeholder') }}" autocomplete="off" maxlength="1000" data-direct-input required><button type="submit" aria-label="{{ __('messages.direct_chat.send_aria') }}">&#8593;</button></form>
                <p class="direct-chat-room__preview-note" data-chat-state>{{ __('messages.group_chat.state_connecting') }}</p>
            </section>
        </div>
    </section>

    <script src="{{ rtrim($socketUrl, '/') }}/socket.io/socket.io.js"></script>
    <script>
        (() => {
            const root = document.querySelector('[data-direct-chat-root]');
            if (!root) return;

            const socketUrl = root.getAttribute('data-socket-url');
            const tokenUrl = root.getAttribute('data-token-url');
            const sendUrl = root.getAttribute('data-send-url');
            const roomId = Number(root.getAttribute('data-room-id'));
            const userId = Number(root.getAttribute('data-user-id'));
            const csrf = root.getAttribute('data-csrf');
            const labelYou = root.getAttribute('data-label-you');
            const stateConnecting = root.getAttribute('data-state-connecting');
            const stateLive = root.getAttribute('data-state-live');
            const stateOffline = root.getAttribute('data-state-offline');
            const sendFailedText = root.getAttribute('data-send-failed');

            const messages = root.querySelector('[data-direct-messages]');
            const form = root.querySelector('[data-direct-form]');
            const input = root.querySelector('[data-direct-input]');
            const stateLine = root.querySelector('[data-chat-state]');
            const submitBtn = form ? form.querySelector('button[type="submit"]') : null;

            const formatTime = (isoString) => {
                try {
                    const date = new Date(isoString);
                    return isNaN(date.getTime()) ? '' : date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
                } catch {
                    return '';
                }
            };

            const formatTimes = () => {
                if (!messages) return;
                messages.querySelectorAll('[data-chat-time]').forEach((el) => {
                    const val = el.getAttribute('data-chat-time');
                    if (val) {
                        const formatted = formatTime(val);
                        if (formatted) el.textContent = formatted;
                    }
                });
                messages.scrollTop = messages.scrollHeight;
            };

            formatTimes();

            const addMessage = (m) => {
                if (!m || !messages) return;
                if (document.querySelector('[data-message-id="' + m.id + '"]')) return;

                const emptyEl = messages.querySelector('[data-chat-empty]');
                if (emptyEl) {
                    emptyEl.remove();
                }

                const isMine = Number(m.user?.id) === userId;
                const msgUserId = Number(m.user?.id);

                const item = document.createElement('div');
                item.className = 'direct-chat-message ' + (isMine ? 'direct-chat-message--sent' : 'direct-chat-message--received');
                item.setAttribute('data-message-id', m.id);
                item.setAttribute('data-user-id', msgUserId);

                const avatar = document.createElement('span');
                avatar.className = 'direct-chat-message__avatar' + (isMine ? ' direct-chat-message__avatar--lime' : '');
                const authorName = m.user?.name || '';
                avatar.textContent = authorName.charAt(0).toUpperCase();

                const contentWrap = document.createElement('div');
                const strong = document.createElement('strong');
                strong.textContent = (isMine ? labelYou : authorName) + ' ';

                const small = document.createElement('small');
                small.setAttribute('data-chat-time', m.created_at);
                small.textContent = formatTime(m.created_at);
                strong.appendChild(small);

                const p = document.createElement('p');
                p.textContent = m.body;

                contentWrap.appendChild(strong);
                contentWrap.appendChild(p);

                item.appendChild(avatar);
                item.appendChild(contentWrap);

                messages.appendChild(item);
                messages.scrollTop = messages.scrollHeight;
            };

            if (form && input) {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const body = input.value.trim();
                    if (!body) return;

                    if (submitBtn) submitBtn.disabled = true;

                    fetch(sendUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ body }),
                    })
                    .then((res) => {
                        if (res.status === 201) {
                            return res.json().then((json) => {
                                addMessage(json.message);
                                input.value = '';
                            });
                        } else if (res.status === 422) {
                            return res.json().then((json) => {
                                if (stateLine && json.errors && json.errors.body && json.errors.body[0]) {
                                    stateLine.textContent = json.errors.body[0];
                                }
                            });
                        } else {
                            if (stateLine) stateLine.textContent = sendFailedText;
                        }
                    })
                    .catch(() => {
                        if (stateLine) stateLine.textContent = sendFailedText;
                    })
                    .finally(() => {
                        if (submitBtn) submitBtn.disabled = false;
                    });
                });
            }

            if (typeof io === 'undefined') {
                if (stateLine) stateLine.textContent = stateOffline;
                return;
            }

            const socket = io(socketUrl, {
                auth: (cb) => {
                    fetch(tokenUrl, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    })
                    .then((r) => (r.ok ? r.json() : Promise.reject(new Error('token'))))
                    .then((d) => cb({ token: d.token }))
                    .catch(() => cb({}));
                },
            });

            socket.on('connect', () => {
                socket.emit('join', Number(roomId));
                if (stateLine) stateLine.textContent = stateLive;
            });

            socket.on('message', (msg) => {
                addMessage(msg);
            });

            socket.on('connect_error', () => {
                if (stateLine) stateLine.textContent = stateOffline;
            });

            socket.on('disconnect', () => {
                if (stateLine) stateLine.textContent = stateOffline;
            });
        })();
    </script>
@endsection
