export function initializeCalls(config, csrf, isLive, notify) {
    const dialog = document.querySelector('[data-call-dialog]');
    const title = dialog.querySelector('h2');
    const status = dialog.querySelector('[data-call-status]');
    const acceptButton = dialog.querySelector('[data-accept-call]');
    const endButton = dialog.querySelector('[data-end-call]');
    const videoStage = dialog.querySelector('[data-call-video]');
    const localVideo = dialog.querySelector('[data-local-video]');
    const remoteVideo = dialog.querySelector('[data-remote-video]');
    const remoteAudio = dialog.querySelector('[data-call-audio]');
    const callTabs = typeof BroadcastChannel === 'function' ? new BroadcastChannel('helpie-calls-' + config.user) : null;

    let call = null;

    function signal(session, type, extra = {}, keepalive = false) {
        return fetch(config.chatRoot + '/' + session.conversation + '/signal', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ callId: session.id, type, ...extra }),
            keepalive,
        }).then(response => {
            if (!response.ok) throw new Error('The call service is unavailable.');
        });
    }

    function showCall(session, incoming) {
        title.textContent = (session.mode === 'video' ? 'Video call' : 'Voice call') + ' · ' + session.name;
        status.textContent = incoming ? 'Incoming call' : mediaOpeningStatus(session);
        acceptButton.hidden = !incoming;
        acceptButton.disabled = false;
        endButton.querySelector('span').textContent = incoming ? 'Decline' : 'End call';
        if (!dialog.open) dialog.showModal();
    }

    function finish(message, contactPeer = true, keepalive = false) {
        const session = call;
        if (!session) return;

        call = null;
        clearTimeout(session.timer);
        clearTimeout(session.iceTimer);
        if (contactPeer && session.phase !== 'preparing') {
            if (session.phase === 'incoming') callTabs?.postMessage(session.id);
            signal(session, session.phase === 'incoming' ? 'decline' : 'end', {}, keepalive).catch(() => {});
        }
        session.connection?.close();
        session.stream?.getTracks().forEach(track => track.stop());
        localVideo.srcObject = null;
        remoteVideo.srcObject = null;
        remoteAudio.srcObject = null;
        videoStage.hidden = true;
        dialog.close();
        if (message) notify(message);
    }

    function ringTimeout(session) {
        session.timer = setTimeout(() => {
            if (call === session) finish('The call was unanswered.', session.phase !== 'incoming');
        }, 40000);
    }

    function compatible() {
        if (!window.isSecureContext) {
            notify('Open Helpie over HTTPS or on localhost to use calls.');
            return false;
        }
        if (!window.RTCPeerConnection || !navigator.mediaDevices?.getUserMedia) {
            notify('This browser does not support camera or microphone access for calls.');
            return false;
        }
        return true;
    }

    async function start(conversation, mode, name) {
        if (call || !compatible()) return;
        if (!isLive()) {
            notify('Wait for live chat to reconnect before calling.');
            return;
        }

        const session = { id: crypto.randomUUID(), conversation, mode, name, phase: 'preparing', candidates: [] };
        call = session;
        showCall(session, false);
        if (!await openMedia(session)) return;
        if (!isLive()) {
            finish('Live chat disconnected. Wait for it to reconnect before calling again.');
            return;
        }

        session.phase = 'outgoing';
        status.textContent = 'Calling…';
        ringTimeout(session);
        try {
            await signal(session, 'ring', { mode });
        } catch {
            if (call === session) finish('The call could not be started.', false);
        }
    }

    function mediaOpeningStatus(session) {
        return session.mode === 'video' ? 'Opening your camera and microphone…' : 'Opening your microphone…';
    }

    function mediaError(session, error) {
        const device = session.mode === 'video' ? 'camera or microphone' : 'microphone';
        switch (error.name) {
            case 'NotAllowedError':
            case 'SecurityError':
                return 'Access to the ' + device + ' was blocked. Check the site and device privacy settings.';
            case 'NotFoundError':
            case 'OverconstrainedError':
                return 'A required ' + device + ' was not found. Connect it or select a different device in your browser.';
            case 'NotReadableError':
            case 'AbortError':
                return 'The ' + device + ' could not start. Close other apps or call windows using it, then try again.';
            default:
                return 'Helpie could not open your ' + device + '. Check that it works in another app and try again.';
        }
    }

    async function openMedia(session) {
        let stream;
        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true, video: session.mode === 'video' });
        } catch (error) {
            if (call === session) finish(mediaError(session, error));
            return false;
        }

        if (call !== session) {
            stream.getTracks().forEach(track => track.stop());
            return false;
        }

        session.stream = stream;
        if (session.mode === 'video') {
            localVideo.srcObject = stream;
            videoStage.hidden = false;
        }
        return true;
    }

    function createConnection(session) {
        const connection = new RTCPeerConnection({ iceServers: JSON.parse(config.ice) });
        session.connection = connection;
        for (const track of session.stream.getTracks()) connection.addTrack(track, session.stream);
        connection.ontrack = ({ streams }) => {
            const player = session.mode === 'video' ? remoteVideo : remoteAudio;
            player.srcObject = streams[0];
            player.play().catch(() => {});
        };
        session.pendingIce = [];
        connection.onicecandidate = ({ candidate }) => {
            if (candidate && call === session) {
                session.pendingIce.push(candidate.toJSON());
                queueIce(session);
            }
        };
        connection.onconnectionstatechange = () => {
            if (call !== session) return;

            if (connection.connectionState === 'connected') {
                clearTimeout(session.timer);
                status.textContent = 'Connected';
                session.phase = 'connected';
            } else if (connection.connectionState === 'failed') {
                finish('The call connection failed.');
            } else if (connection.connectionState === 'disconnected') {
                status.textContent = 'Connection interrupted…';
            }
        };
        return connection;
    }

    function queueIce(session) {
        if (call !== session || !session.sdpSent || session.iceTimer || session.sendingIce || !session.pendingIce.length) return;

        session.iceTimer = setTimeout(async () => {
            session.iceTimer = null;
            session.sendingIce = true;
            try {
                await signal(session, 'ice', { candidates: session.pendingIce.splice(0, 20) });
            } catch {
            } finally {
                session.sendingIce = false;
                queueIce(session);
            }
        }, 130);
    }

    async function sendDescription(session, type) {
        if (call !== session) return;
        await signal(session, type, { sdp: session.connection.localDescription.sdp });
        session.sdpSent = true;
        queueIce(session);
    }

    function startConnecting(session) {
        clearTimeout(session.timer);
        session.phase = 'connecting';
        session.timer = setTimeout(() => {
            if (call === session) finish('The call could not connect.');
        }, 35000);
        status.textContent = 'Connecting…';
        acceptButton.hidden = true;
        endButton.querySelector('span').textContent = 'End call';
    }

    async function accept() {
        const session = call;
        if (!session || session.phase !== 'incoming') return;
        if (!compatible()) {
            finish();
            return;
        }

        acceptButton.disabled = true;
        startConnecting(session);
        callTabs?.postMessage(session.id);
        status.textContent = mediaOpeningStatus(session);
        if (!await openMedia(session)) return;

        status.textContent = 'Connecting…';
        try {
            createConnection(session);
            await signal(session, 'accept');
        } catch {
            if (call === session) finish('The call could not connect. Check the live connection and try again.');
        }
    }

    async function applyDescription(session, description) {
        await session.connection.setRemoteDescription(description);
        const queue = session.candidates.splice(0);
        for (const candidate of queue) await session.connection.addIceCandidate(candidate);
    }

    async function receive(event) {
        const { callId, conversation, mode, type, name } = event;
        if (type === 'ring') {
            if (call) {
                if (call.id !== callId) signal({ id: callId, conversation }, 'decline').catch(() => {});
                return;
            }

            call = { id: callId, conversation, mode, name, phase: 'incoming', candidates: [] };
            showCall(call, true);
            ringTimeout(call);
            return;
        }

        const session = call;
        if (!session || session.id !== callId || session.conversation !== conversation) return;

        try {
            if (type === 'accept' && session.phase === 'outgoing') {
                startConnecting(session);
                const connection = createConnection(session);
                await connection.setLocalDescription(await connection.createOffer());
                await sendDescription(session, 'offer');
            } else if (type === 'offer' && session.connection) {
                await applyDescription(session, { type, sdp: event.sdp });
                await session.connection.setLocalDescription(await session.connection.createAnswer());
                await sendDescription(session, 'answer');
            } else if (type === 'answer' && session.connection) {
                await applyDescription(session, { type, sdp: event.sdp });
            } else if (type === 'ice') {
                for (const candidate of event.candidates) {
                    if (session.connection?.remoteDescription) await session.connection.addIceCandidate(candidate);
                    else session.candidates.push(candidate);
                }
            } else if (type === 'decline' || type === 'end') {
                finish(type === 'decline' ? 'The call was declined.' : 'The call ended.', false);
            }
        } catch {
            if (call === session) finish('The call could not connect. Check the live connection and try again.');
        }
    }

    acceptButton.addEventListener('click', accept);
    endButton.addEventListener('click', () => finish());
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        finish();
    });
    callTabs?.addEventListener('message', ({ data: callId }) => {
        if (call?.phase === 'incoming' && call.id === callId) finish(null, false);
    });
    window.addEventListener('pagehide', () => finish(null, call?.phase !== 'incoming', true));

    return { start, receive };
}

