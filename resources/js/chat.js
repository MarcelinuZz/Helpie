import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { initializeCalls } from './calls';
import { initializeUnreadCounts } from './chat-unread';

export function initializeChat(notify) {
    const config = document.getElementById('realtime-config')?.dataset;
    if (!config) return;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const currentUser = Number(config.user);
    const refreshUnread = initializeUnreadCounts(config.unreadUrl);
    let subscribed = false;

    function updateState(ready) {
        subscribed = ready;
        activeThread?.updateState(ready);
        if (ready) refreshUnread();
    }

    const calls = document.querySelector('[data-call-dialog]')
        ? initializeCalls(config, csrf, () => subscribed, notify)
        : null;
    const thread = document.querySelector('[data-chat-thread]');
    const activeThread = thread ? bindThread(thread, currentUser, csrf, calls, notify, refreshUnread) : null;
    window.addEventListener('pagehide', event => {
        if (!event.persisted) activeThread?.dispose();
    });
    if (!config.key) {
        updateState(false);
        return;
    }

    const port = Number(config.port);
    const echo = new Echo({
        broadcaster: 'reverb',
        Pusher,
        key: config.key,
        wsHost: config.host,
        wsPort: port,
        wssPort: port,
        forceTLS: config.tls === '1',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: config.authUrl,
        auth: { headers: { 'X-CSRF-TOKEN': csrf } },
    });
    echo.connector.pusher.connection.bind('state_change', ({ current }) => {
        if (current !== 'connected') updateState(false);
    });
    echo.private('users.' + config.user)
        .subscribed(() => updateState(true))
        .error(() => updateState(false))
        .listen('.call', event => {
            if (calls) calls.receive(event);
            else if (event.type === 'ring' && !document.hidden) notify(event.name + ' called. Open Chat to call back.');
        })
        .listen('.read', refreshUnread)
        .listen('.message', async message => {
            const currentThread = activeThread?.id === Number(message.conversation_id);
            if (currentThread) {
                activeThread.appendMessage(message);
                await activeThread.markVisibleMessagesRead();
            }
            refreshUnread();
            if (Number(message.user_id) !== currentUser && (!currentThread || !activeThread.isVisible())) {
                notify('You have a new chat message.');
            }
        });
}

function bindThread(thread, currentUser, csrf, calls, notify, refreshUnread) {
    const messages = thread.querySelector('[data-message-list]');
    const scroller = thread.querySelector('[data-message-scroll]');
    const status = thread.querySelector('[data-live-label]');
    const lifetime = new AbortController();

    let subscribed = false;
    let syncTimer;
    const latestDisplayed = () => Number(messages.lastElementChild?.dataset.messageId ?? 0);
    let latestSynced = latestDisplayed();
    let readThrough = latestSynced;
    let markingRead = false;
    let syncing = false;

    const isVisible = () => !document.hidden && !!thread.getClientRects().length;
    const distanceFromEnd = () => scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight;

    function appendMessage(message, scroll = true) {
        const id = Number(message.id);
        if (messages.querySelector('[data-message-id="' + id + '"]')) return;
        messages.querySelector('[data-empty-message]')?.remove();

        const shouldFollow = distanceFromEnd() < 110;
        const row = document.createElement('div');
        const ownMessage = message.user_id === currentUser;
        row.className = ownMessage ? 'message mine' : 'message';
        row.dataset.messageId = id;
        const body = document.createElement('p');
        body.textContent = message.body;
        const time = document.createElement('time');
        time.textContent = message.time;
        row.append(body, time);

        const later = [...messages.children].find(child => Number(child.dataset.messageId) > id);
        messages.insertBefore(row, later ?? null);
        if (scroll && (shouldFollow || ownMessage)) scroller.scrollTop = scroller.scrollHeight;
    }

    async function markVisibleMessagesRead() {
        const through = latestDisplayed();
        if (lifetime.signal.aborted || markingRead || !isVisible() || distanceFromEnd() > 4 || through <= readThrough) return;

        markingRead = true;
        try {
            const response = await fetch(thread.dataset.readUrl, {
                method: 'PATCH',
                signal: lifetime.signal,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ through }),
            });
            if (!response.ok) return;

            readThrough = through;
            refreshUnread();
        } catch {
            // A later sync or scroll retries messages that are still visible.
        } finally {
            markingRead = false;
            if (readThrough === through && latestDisplayed() > through) markVisibleMessagesRead();
        }
    }

    async function syncMessages() {
        if (lifetime.signal.aborted || syncing) return;
        syncing = true;
        try {
            let page;
            do {
                const endpoint = new URL(thread.dataset.history);
                endpoint.searchParams.set('after', latestSynced);
                const response = await fetch(endpoint, { signal: lifetime.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) return;

                page = await response.json();
                for (const message of page) appendMessage(message);
                if (page.length) latestSynced = page.at(-1).id;
            } while (page.length === 100);
            await markVisibleMessagesRead();
        } catch {
            // A later live update or sync recovers messages after reconnecting.
        } finally {
            syncing = false;
        }
    }

    scroller.scrollTop = scroller.scrollHeight;
    function scheduleSync() {
        syncTimer = setTimeout(async () => {
            if (isVisible()) await syncMessages();
            if (!lifetime.signal.aborted) scheduleSync();
        }, subscribed ? 20000 : 5000);
    }
    scheduleSync();
    document.addEventListener('visibilitychange', () => { if (isVisible()) syncMessages(); }, { signal: lifetime.signal });
    scroller.addEventListener('scroll', markVisibleMessagesRead, { passive: true, signal: lifetime.signal });

    const older = thread.querySelector('[data-older-messages]');
    older?.addEventListener('click', async () => {
        older.disabled = true;
        try {
            const endpoint = new URL(thread.dataset.history);
            endpoint.searchParams.set('before', messages.firstElementChild.dataset.messageId);
            const response = await fetch(endpoint, { signal: lifetime.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const page = await response.json();
            const oldHeight = scroller.scrollHeight;
            const oldTop = scroller.scrollTop;
            for (const message of page) appendMessage(message, false);
            older.hidden = page.length < 100;
            scroller.scrollTop = oldTop + scroller.scrollHeight - oldHeight;
        } catch (error) {
            if (error.name !== 'AbortError') notify('Earlier messages could not be loaded.');
        } finally {
            older.disabled = false;
        }
    });

    const form = thread.querySelector('[data-message-form]');
    const textarea = form.elements.body;
    const submit = form.querySelector('button');
    const error = thread.querySelector('[data-message-error]');

    textarea.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const body = textarea.value.trim();
        if (!body || submit.disabled) return;

        submit.disabled = true;
        error.hidden = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ body }),
            });
            if (!response.ok) throw new Error(response.status === 429 ? 'Too many messages. Try again in a moment.' : 'Message could not be sent. Try again.');
            appendMessage(await response.json());
            refreshUnread();
            if (textarea.value.trim() === body) textarea.value = '';
        } catch (failure) {
            error.textContent = failure.message;
            error.hidden = false;
        } finally {
            submit.disabled = false;
        }
    });

    thread.querySelectorAll('[data-start-call]').forEach(button => {
        button.addEventListener('click', () => calls?.start(Number(thread.dataset.id), button.dataset.startCall, button.dataset.callName));
    });
    return {
        id: Number(thread.dataset.id),
        isVisible,
        appendMessage,
        markVisibleMessagesRead,
        updateState(ready) {
            subscribed = ready;
            status.textContent = ready ? 'Live chat' : 'Reconnecting…';
            if (ready) syncMessages();
        },
        dispose() {
            lifetime.abort();
            clearTimeout(syncTimer);
        },
    };
}
