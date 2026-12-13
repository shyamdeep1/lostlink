@extends('layouts.app')

@section('content')
    <section class="group-chat-page"
        data-chat-root
        data-socket-url="{{ rtrim($socketUrl, '/') }}"
        data-token-url="{{ route('chat.token') }}"
        data-send-url="{{ route('chat.messages.store') }}"
        data-room-id="{{ $room->id }}"
        data-user-id="{{ auth()->id() }}"
        data-csrf="{{ csrf_token() }}"
        data-label-you="{{ __('messages.group_chat.you') }}"
        data-state-connecting="{{ __('messages.group_chat.state_connecting') }}"
        data-state-live="{{ __('messages.group_chat.state_live') }}"
        data-state-offline="{{ __('messages.group_chat.state_offline') }}"
        data-send-failed="{{ __('messages.group_chat.send_failed') }}">
        <div class="group-chat-page__heading">
            <div>
                <p class="home-kicker">{{ __('messages.group_chat.kicker') }}</p>
                <h1>{!! __('messages.group_chat.heading') !!}</h1>
                <p>{{ __('messages.group_chat.paragraph') }}</p>
            </div>
            <div class="group-chat-page__status"><i></i><strong data-chat-online>1</strong><span>{!! __('messages.group_chat.people_here') !!}</span></div>
        </div>

        <div class="group-chat-room">
            <aside class="group-chat-room__sidebar">
                <div class="group-chat-room__room-title"><span class="group-chat-room__room-icon" aria-hidden="true">&#10003;</span><div><p class="home-kicker">{{ __('messages.group_chat.room') }}</p><h2>{{ __('messages.group_chat.general_help') }}</h2></div></div>
                <p class="group-chat-room__description">{{ __('messages.group_chat.room_description') }}</p>
                <div class="group-chat-room__members"><span>{!! __('messages.group_chat.online_now', ['count' => '<b data-chat-online>1</b>']) !!}</span><div class="group-chat-room__avatars">@foreach ($messages->reverse()->unique('user_id')->take(3) as $mSender)<i>{{ mb_strtoupper(mb_substr($mSender->user->name, 0, 1)) }}</i>@endforeach</div></div>
                <div class="group-chat-room__guidance"><p class="home-kicker">{{ __('messages.group_chat.guidance_title') }}</p><ul><li>{{ __('messages.group_chat.guidance_bullet_1') }}</li><li>{{ __('messages.group_chat.guidance_bullet_2') }}</li><li>{{ __('messages.group_chat.guidance_bullet_3') }}</li></ul></div>
                <a class="group-chat-room__back" href="{{ route('dashboard') }}"><span aria-hidden="true">&#8592;</span> {{ __('messages.group_chat.back_to_dashboard') }}</a>
            </aside>

            <section class="group-chat-room__conversation" aria-label="{{ __('messages.group_chat.aria_label') }}">
                <header class="group-chat-room__header"><div><p class="home-kicker">{{ __('messages.group_chat.community_conversation') }}</p><h2>{{ __('messages.group_chat.general_help') }}</h2></div><span class="group-chat-room__online"><i></i>{{ __('messages.group_chat.live_room') }}</span></header>
                <div class="group-chat-messages" data-group-messages aria-live="polite">
                    @if ($messages->isEmpty())
                        <p class="group-chat-messages__date" data-chat-empty>{{ __('messages.group_chat.empty') }}</p>
                    @else
                        <p class="group-chat-messages__date">{{ __('messages.group_chat.latest') }}</p>
                        @foreach ($messages as $m)
                            @php
                                $mine = $m->user_id === auth()->id();
                                $avatarMod = $mine ? ' group-chat-message__avatar--lime' : ($m->user_id % 2 === 0 ? ' group-chat-message__avatar--green' : '');
                            @endphp
                            <div class="group-chat-message{{ $mine ? ' group-chat-message--mine' : '' }}" data-message-id="{{ $m->id }}" data-user-id="{{ $m->user_id }}"><span class="group-chat-message__avatar{{ $avatarMod }}">{{ mb_strtoupper(mb_substr($m->user->name, 0, 1)) }}</span><div><strong>{{ $mine ? __('messages.group_chat.you') : $m->user->name }} <small data-chat-time="{{ $m->created_at->toIso8601String() }}">{{ $m->created_at->format('g:i A') }}</small></strong><p>{{ $m->body }}</p></div></div>
                        @endforeach
                    @endif
                </div>
                <form class="group-chat-composer" data-group-form><label class="sr-only" for="group-message">{{ __('messages.group_chat.composer_label') }}</label><input id="group-message" type="text" placeholder="{{ __('messages.group_chat.composer_placeholder') }}" autocomplete="off" maxlength="1000" data-group-input required><button type="submit" aria-label="{{ __('messages.group_chat.composer_send') }}">&#8593;</button></form>
                <p class="group-chat-room__preview-note" data-chat-state>{{ __('messages.group_chat.state_connecting') }}</p>
            </section>
        </div>
    </section>

    <script src="{{ rtrim($socketUrl, '/') }}/socket.io/socket.io.js"></script>
    <script>
        (() => {
            const root = document.querySelector('[data-chat-root]');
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

            const messages = root.querySelector('[data-group-messages]');
            const form = root.querySelector('[data-group-form]');
            const input = root.querySelector('[data-group-input]');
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
                const timeEls = messages.querySelectorAll('[data-chat-time]');
                timeEls.forEach((el) => {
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
                item.className = 'group-chat-message' + (isMine ? ' group-chat-message--mine' : '');
                item.setAttribute('data-message-id', m.id);
                item.setAttribute('data-user-id', msgUserId);

                const avatar = document.createElement('span');
                let avatarClass = 'group-chat-message__avatar';
                if (isMine) {
                    avatarClass += ' group-chat-message__avatar--lime';
                } else if (msgUserId % 2 === 0) {
                    avatarClass += ' group-chat-message__avatar--green';
                }
                avatar.className = avatarClass;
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

            socket.on('presence', (data) => {
                if (data && data.room_id === Number(roomId)) {
                    const onlineEls = document.querySelectorAll('[data-chat-online]');
                    onlineEls.forEach((el) => {
                        el.textContent = data.count;
                    });
                }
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
