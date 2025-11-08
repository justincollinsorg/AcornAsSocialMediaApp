const WebRTC = (() => {
  const apiBase = 'api.php';
  const iceServers = [{ urls: 'stun:stun.l.google.com:19302' }];

  const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

  async function apiGet(action, params = {}) {
    const query = new URLSearchParams({ action, ...params });
    const response = await fetch(`${apiBase}?${query.toString()}`, {
      credentials: 'include',
    });
    return response.json();
  }

  async function apiPost(action, body = {}) {
    const response = await fetch(`${apiBase}?action=${encodeURIComponent(action)}`, {
      method: 'POST',
      credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, ...body }),
    });
    return response.json();
  }

  class Session {
    constructor({ room, mode, initiator, onMessage, onTrack, onStatus }) {
      this.room = room;
      this.mode = mode;
      this.initiator = initiator;
      this.onMessage = onMessage;
      this.onTrack = onTrack;
      this.onStatus = onStatus || (() => {});
      this.peer = null;
      this.channel = null;
      this.pollers = [];
      this.closed = false;
    }

    updateStatus(message) {
      this.onStatus(message);
    }

    async start(mediaStream = null) {
      this.peer = new RTCPeerConnection({ iceServers });
      this.peer.onicecandidate = (event) => {
        if (event.candidate) {
          apiPost('signal-add-candidate', {
            room: this.room,
            role: this.initiator ? 'offerer' : 'answerer',
            candidate: event.candidate,
          });
        }
      };

      this.peer.onconnectionstatechange = () => {
        this.updateStatus(`Connection state: ${this.peer.connectionState}`);
        if (['failed', 'closed', 'disconnected'].includes(this.peer.connectionState)) {
          this.stop();
        }
      };

      if (this.mode === 'chat') {
        if (this.initiator) {
          this.channel = this.peer.createDataChannel('chat');
          this.setupChannel();
        } else {
          this.peer.ondatachannel = (event) => {
            this.channel = event.channel;
            this.setupChannel();
          };
        }
      }

      if (this.mode === 'video' && mediaStream) {
        mediaStream.getTracks().forEach((track) => this.peer.addTrack(track, mediaStream));
        this.peer.ontrack = (event) => {
          if (this.onTrack) {
            this.onTrack(event.streams[0]);
          }
        };
      }

      if (this.initiator) {
        await this.createOffer();
        await this.waitForAnswer();
      } else {
        await this.waitForOffer();
        await this.createAnswer();
      }

      this.pollRemoteCandidates();
      return this;
    }

    setupChannel() {
      if (!this.channel) return;
      this.channel.onopen = () => {
        this.updateStatus('Channel open. Start chatting!');
      };
      this.channel.onclose = () => {
        this.updateStatus('Channel closed.');
      };
      this.channel.onmessage = (event) => {
        if (this.onMessage) {
          this.onMessage(event.data);
        }
      };
    }

    async createOffer() {
      this.updateStatus('Creating offer…');
      const description = await this.peer.createOffer();
      await this.peer.setLocalDescription(description);
      await apiPost('signal-offer', {
        room: this.room,
        offer: description,
        mode: this.mode,
      });
      this.updateStatus('Offer sent. Waiting for answer…');
    }

    async waitForAnswer() {
      let answer = null;
      while (!answer && !this.closed) {
        const response = await apiGet('signal-read-answer', { room: this.room });
        answer = response.answer?.description;
        if (!answer) {
          await sleep(1500);
        }
      }
      if (answer) {
        await this.peer.setRemoteDescription(new RTCSessionDescription(answer));
        this.updateStatus('Answer received.');
      }
    }

    async waitForOffer() {
      let offer = null;
      while (!offer && !this.closed) {
        const response = await apiGet('signal-read-offer', { room: this.room });
        offer = response.offer?.description;
        if (!offer) {
          await sleep(1500);
        }
      }
      if (offer) {
        await this.peer.setRemoteDescription(new RTCSessionDescription(offer));
        this.updateStatus('Offer received. Creating answer…');
      }
    }

    async createAnswer() {
      const description = await this.peer.createAnswer();
      await this.peer.setLocalDescription(description);
      await apiPost('signal-answer', {
        room: this.room,
        answer: description,
      });
      this.updateStatus('Answer sent.');
    }

    pollRemoteCandidates() {
      const remoteRole = this.initiator ? 'answerer' : 'offerer';
      const poller = setInterval(async () => {
        if (this.closed) {
          clearInterval(poller);
          return;
        }
        const response = await apiGet('signal-get-candidates', {
          room: this.room,
          role: remoteRole,
        });
        const candidates = response.candidates || [];
        for (const candidate of candidates) {
          try {
            await this.peer.addIceCandidate(new RTCIceCandidate(candidate));
          } catch (error) {
            console.error('ICE candidate error', error);
          }
        }
      }, 2000);
      this.pollers.push(poller);
    }

    send(message) {
      if (this.channel && this.channel.readyState === 'open') {
        this.channel.send(message);
      }
    }

    async stop() {
      if (this.closed) return;
      this.closed = true;
      this.pollers.forEach((id) => clearInterval(id));
      this.pollers = [];
      if (this.channel) {
        this.channel.close();
      }
      if (this.peer) {
        this.peer.close();
      }
      await apiPost('signal-clear', { room: this.room });
    }
  }

  async function connectChat({ room, initiator, onMessage, onStatus }) {
    const session = new Session({ room, mode: 'chat', initiator, onMessage, onStatus });
    await session.start();
    return session;
  }

  async function connectVideo({ room, initiator, localStream, onTrack, onStatus }) {
    const session = new Session({ room, mode: 'video', initiator, onTrack, onStatus });
    await session.start(localStream);
    return session;
  }

  return {
    connectChat,
    connectVideo,
  };
})();
