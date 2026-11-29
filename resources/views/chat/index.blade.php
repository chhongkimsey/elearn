<x-app-layout>
    <x-slot name="title">{{ __('Messages') }}</x-slot>

    @php
        $me = auth()->user();
        $other = $active?->otherParticipant($me);
        $roleLabel = fn ($u) => __(ucfirst($u->role ?? 'student'));
    @endphp

    <div class="px-0 sm:px-6 lg:px-8 pb-0 sm:pb-6 pt-0 sm:pt-2">
        <div class="bg-white sm:rounded-2xl ring-1 ring-slate-200 overflow-hidden flex h-[calc(100vh-4rem)] sm:h-[calc(100vh-8.5rem)] min-h-[480px]">

            <!-- ផ្នែកឆ្វេង៖ បញ្ជីការសន្ទនា (លាក់លើទូរស័ព្ទពេលបើកការសន្ទនា) -->
            <aside class="w-full sm:w-80 border-r border-slate-200 flex-col shrink-0 {{ $active ? 'hidden sm:flex' : 'flex' }}" x-data="{ tab: '{{ $conversations->isEmpty() ? 'contacts' : 'chats' }}' }">
                <div class="p-4 border-b border-slate-100">
                    <div class="flex bg-slate-100 rounded-lg p-0.5 text-xs font-semibold">
                        <button type="button" @click="tab = 'chats'" class="flex-1 py-1.5 rounded-md transition" :class="tab === 'chats' ? 'bg-white shadow-sm text-indigo-600' : 'text-slate-500'">{{ __('Chats') }}</button>
                        <button type="button" @click="tab = 'contacts'" class="flex-1 py-1.5 rounded-md transition" :class="tab === 'contacts' ? 'bg-white shadow-sm text-indigo-600' : 'text-slate-500'">{{ __('New chat') }}</button>
                    </div>
                </div>

                <!-- ការសន្ទនាដែលមានស្រាប់ -->
                <div x-show="tab === 'chats'" class="flex-1 overflow-y-auto divide-y divide-slate-100">
                    @forelse($conversations as $c)
                        @php $o = $c->otherParticipant($me); @endphp
                        <a href="{{ route('chat.show', $c) }}" data-conversation="{{ $c->id }}"
                           class="flex items-center gap-3 px-4 py-3 transition {{ $active?->id === $c->id ? 'bg-indigo-50' : 'hover:bg-slate-50' }}">
                            <x-avatar :user="$o" size="w-10 h-10 text-xs" />
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-sm text-slate-900 truncate">{{ $o->name ?? __('Unknown') }}</span>
                                    <span class="text-[10px] text-slate-400 shrink-0">{{ $c->latestMessage?->created_at?->diffForHumans(short: true) }}</span>
                                </span>
                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-xs text-slate-500 truncate" data-preview>{{ $c->latestMessage ? ($c->latestMessage->user_id === $me->id ? __('You') . ': ' : '') . $c->latestMessage->body : __('No messages yet') }}</span>
                                    <span data-badge class="{{ $c->unread ? '' : 'hidden' }} min-w-[18px] h-[18px] px-1 rounded-full bg-indigo-600 text-white text-[10px] font-bold flex items-center justify-center shrink-0">{{ $c->unread }}</span>
                                </span>
                            </span>
                        </a>
                    @empty
                        <div class="p-6 text-center text-sm text-slate-400">
                            {{ __('No conversations yet.') }}
                            <button type="button" @click="tab = 'contacts'" class="block mx-auto mt-2 font-semibold text-indigo-600 hover:underline">{{ __('Start a new chat') }}</button>
                        </div>
                    @endforelse
                </div>

                <!-- អ្នកដែលអាច Chat ជាមួយបាន -->
                <div x-show="tab === 'contacts'" x-cloak class="flex-1 overflow-y-auto">
                    <form method="GET" action="{{ $active ? route('chat.show', $active) : route('chat.index') }}" class="p-3">
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search people...') }}"
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </form>
                    <p class="px-4 pb-2 text-[11px] text-slate-400">{{ __('People who share a course with you') }}</p>
                    <div class="divide-y divide-slate-100">
                        @forelse($contacts as $contact)
                            <a href="{{ route('chat.with', $contact) }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                                <x-avatar :user="$contact" size="w-9 h-9 text-xs" tone="bg-slate-200 text-slate-600" />
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-slate-800 truncate">{{ $contact->name }}</span>
                                    <span class="block text-[11px] text-slate-500">{{ $roleLabel($contact) }}</span>
                                </span>
                            </a>
                        @empty
                            <p class="px-4 py-6 text-center text-sm text-slate-400">{{ __('Enroll in a course to chat with its instructor and classmates.') }}</p>
                        @endforelse
                    </div>
                </div>
            </aside>

            <!-- ផ្នែកស្តាំ៖ ការសន្ទនា -->
            <section class="flex-1 flex-col min-w-0 {{ $active ? 'flex' : 'hidden sm:flex' }}">
                @if($active)
                    <header class="flex items-center gap-3 px-4 py-3 border-b border-slate-200">
                        <a href="{{ route('chat.index') }}" class="sm:hidden p-1.5 -ml-1 rounded-lg text-slate-500 hover:bg-slate-100" aria-label="{{ __('Back') }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                        <x-avatar :user="$other" size="w-10 h-10 text-xs" />
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 truncate">{{ $other->name ?? __('Unknown') }}</p>
                            <p class="text-xs text-slate-500">{{ $other ? $roleLabel($other) : '' }}</p>
                        </div>
                    </header>

                    <div id="chat-messages" class="flex-1 overflow-y-auto px-4 py-4 space-y-2 bg-slate-50">
                        @foreach($messages as $m)
                            @php $mine = $m->user_id === $me->id; @endphp
                            <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}" data-message="{{ $m->id }}">
                                <div class="max-w-[80%] sm:max-w-[65%] px-3.5 py-2 rounded-2xl text-sm shadow-sm {{ $mine ? 'bg-indigo-600 text-white rounded-br-md' : 'bg-white text-slate-800 ring-1 ring-slate-200 rounded-bl-md' }}">
                                    <p class="whitespace-pre-line break-words">{{ $m->body }}</p>
                                    <p class="mt-0.5 text-[10px] text-right {{ $mine ? 'text-indigo-200' : 'text-slate-400' }}">{{ $m->created_at->format('H:i') }}</p>
                                </div>
                            </div>
                        @endforeach
                        <p id="chat-empty" class="{{ $messages->isEmpty() ? '' : 'hidden' }} text-center text-sm text-slate-400 py-10">{{ __('Say hello 👋') }}</p>
                    </div>

                    <form id="chat-form" action="{{ route('chat.send', $active) }}" method="POST" class="flex items-end gap-2 p-3 border-t border-slate-200 bg-white">
                        @csrf
                        <textarea id="chat-input" name="body" rows="1" required maxlength="2000" placeholder="{{ __('Type a message...') }}"
                                  class="flex-1 resize-none rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 max-h-32"></textarea>
                        <button type="submit" class="p-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shrink-0 disabled:opacity-50" aria-label="{{ __('Send') }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        </button>
                    </form>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center text-center p-8 text-slate-400">
                        <svg class="w-14 h-14 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        <p class="mt-3 font-semibold text-slate-600">{{ __('Select a conversation') }}</p>
                        <p class="text-sm">{{ __('Chat with your instructor or classmates in real time.') }}</p>
                    </div>
                @endif
            </section>
        </div>
    </div>

    @if($active)
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const me = {{ $me->id }};
                const list = document.getElementById('chat-messages');
                const form = document.getElementById('chat-form');
                const input = document.getElementById('chat-input');
                const csrf = document.querySelector('meta[name=csrf-token]').content;
                const scrollDown = () => list.scrollTop = list.scrollHeight;

                // បង្កើតពពុះសារ — ប្រើ textContent (មិនប្រើ innerHTML ជាមួយអត្ថបទ user)
                const addMessage = (m) => {
                    if (document.querySelector(`[data-message="${m.id}"]`)) return;
                    document.getElementById('chat-empty')?.classList.add('hidden');
                    const mine = m.user_id === me;
                    const row = document.createElement('div');
                    row.className = 'flex ' + (mine ? 'justify-end' : 'justify-start');
                    row.dataset.message = m.id;
                    const bubble = document.createElement('div');
                    bubble.className = 'max-w-[80%] sm:max-w-[65%] px-3.5 py-2 rounded-2xl text-sm shadow-sm ' +
                        (mine ? 'bg-indigo-600 text-white rounded-br-md' : 'bg-white text-slate-800 ring-1 ring-slate-200 rounded-bl-md');
                    const body = document.createElement('p');
                    body.className = 'whitespace-pre-line break-words';
                    body.textContent = m.body;
                    const time = document.createElement('p');
                    time.className = 'mt-0.5 text-[10px] text-right ' + (mine ? 'text-indigo-200' : 'text-slate-400');
                    time.textContent = m.time;
                    bubble.append(body, time);
                    row.append(bubble);
                    list.append(row);
                    scrollDown();

                    const preview = document.querySelector(`[data-conversation="{{ $active->id }}"] [data-preview]`);
                    if (preview) preview.textContent = (mine ? @json(__('You')) + ': ' : '') + m.body;
                };

                scrollDown();
                input.focus();

                // Enter = ផ្ញើ, Shift+Enter = បន្ទាត់ថ្មី
                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
                });

                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const text = input.value.trim();
                    if (!text) return;
                    const button = form.querySelector('button');
                    button.disabled = true;
                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                            body: JSON.stringify({ body: text }),
                        });
                        if (!res.ok) throw new Error(res.status);
                        addMessage((await res.json()).message);
                        input.value = '';
                    } catch (err) {
                        alert(@json(__('Message could not be sent. Please try again.')));
                    } finally {
                        button.disabled = false;
                        input.focus();
                    }
                });

                // ទទួលសារថ្មីភ្លាមៗ
                if (window.Echo) {
                    window.Echo.private('conversation.{{ $active->id }}')
                        .listen('.message.sent', (e) => {
                            addMessage(e.message);
                            fetch(@json(route('chat.read', $active)), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
                        });
                }
            });
        </script>
    @endif
</x-app-layout>
