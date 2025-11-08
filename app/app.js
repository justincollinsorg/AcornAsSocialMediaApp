const apiBase = 'api.php';

const state = {
  user: null,
  usersById: {},
  posts: [],
  tasks: [],
  events: [],
  marketplace: [],
  chatSession: null,
  chatPartner: null,
  videoSession: null,
  localStream: null,
};

async function apiGet(action, params = {}) {
  const query = new URLSearchParams({ action, ...params });
  const response = await fetch(`${apiBase}?${query.toString()}`, { credentials: 'include' });
  if (!response.ok) {
    throw new Error('Request failed');
  }
  return response.json();
}

async function apiPost(action, body = {}) {
  const response = await fetch(`${apiBase}?action=${encodeURIComponent(action)}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    credentials: 'include',
    body: JSON.stringify({ action, ...body }),
  });
  const data = await response.json();
  if (!response.ok || data.error) {
    throw new Error(data.error || 'Request failed');
  }
  return data;
}

function $(selector) {
  return document.querySelector(selector);
}

function create(element, options = {}) {
  const el = document.createElement(element);
  Object.entries(options).forEach(([key, value]) => {
    if (key === 'className') {
      el.className = value;
    } else if (key === 'text') {
      el.textContent = value;
    } else if (key === 'html') {
      el.innerHTML = value;
    } else if (key === 'dataset') {
      Object.assign(el.dataset, value);
    } else if (key === 'attrs') {
      Object.entries(value).forEach(([attr, attrValue]) => el.setAttribute(attr, attrValue));
    } else {
      el[key] = value;
    }
  });
  return el;
}

function showApp() {
  $('#auth-container').classList.add('hidden');
  $('#app-shell').classList.remove('hidden');
  $('#current-user').textContent = state.user.name;
  $('#profile-form [name="name"]').value = state.user.name;
  $('#profile-form [name="bio"]').value = state.user.bio || '';
  $('#profile-form [name="avatarColor"]').value = state.user.avatarColor || '#6c5ce7';
  updateProfilePreview();
  refreshAll();
}

function showAuth(error = '') {
  $('#app-shell').classList.add('hidden');
  $('#auth-container').classList.remove('hidden');
  $('#auth-error').textContent = error;
  $('#auth-error').classList.toggle('hidden', !error);
}

async function refreshAll() {
  await Promise.all([refreshPosts(), refreshAnalytics(), refreshTasks(), refreshEvents(), refreshMarketplace(), refreshMembers()]);
}

async function refreshSession() {
  const { user } = await apiGet('session');
  if (user) {
    state.user = user;
    showApp();
  } else {
    showAuth();
  }
}

async function refreshPosts() {
  const data = await apiGet('list-posts');
  state.posts = data.posts;
  state.usersById = data.users;
  renderFeed();
}

function renderFeed() {
  const list = $('#feed-list');
  list.innerHTML = '';
  if (state.posts.length === 0) {
    list.append(create('p', { className: 'hint', text: 'No posts yet. Share the first update!' }));
    return;
  }
  state.posts.forEach((post) => {
    const author = state.usersById[post.user_id] || { name: 'Unknown', avatarColor: '#1f2333' };
    const item = create('article', { className: 'feed-item' });
    const meta = create('div', { className: 'feed-meta' });
    const avatar = create('div', { className: 'avatar', text: author.name.slice(0, 2).toUpperCase() });
    avatar.style.background = author.avatarColor || '#6c5ce7';
    const name = create('div');
    name.innerHTML = `<strong>${author.name}</strong><br><span class="hint">${new Date(post.created_at * 1000).toLocaleString()}</span>`;
    meta.append(avatar, name);

    const content = create('p', { text: post.content });

    const actions = create('div', { className: 'feed-actions' });
    const likeBtn = create('button', { text: `❤ ${post.likes.length}` });
    likeBtn.addEventListener('click', async () => {
      await apiPost('like-post', { postId: post.id });
      await refreshPosts();
    });

    const commentForm = create('form', { className: 'inline-form' });
    const commentInput = create('input', { attrs: { type: 'text', placeholder: 'Add comment' } });
    commentForm.append(commentInput, create('button', { text: 'Comment', attrs: { type: 'submit' } }));
    commentForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!commentInput.value) return;
      await apiPost('comment-post', { postId: post.id, body: commentInput.value });
      commentInput.value = '';
      await refreshPosts();
    });

    actions.append(likeBtn);
    item.append(meta, content, actions);

    if (post.comments?.length) {
      const commentList = create('div');
      post.comments.forEach((comment) => {
        const commenter = state.usersById[comment.user_id] || { name: 'Member' };
        const line = create('p');
        line.innerHTML = `<strong>${commenter.name}:</strong> ${comment.body}`;
        commentList.append(line);
      });
      item.append(commentList);
    }

    item.append(commentForm);
    list.append(item);
  });
}

async function refreshAnalytics() {
  const data = await apiGet('analytics');
  const cards = $('#analytics-cards');
  cards.innerHTML = '';
  const metrics = [
    { label: 'Community posts', value: data.posts.totalPosts },
    { label: 'Reactions', value: data.posts.totalLikes },
    { label: 'Comments', value: data.posts.totalComments },
    { label: 'New this week', value: data.posts.recentPosts },
    { label: 'Members', value: data.users.total },
    { label: 'New members', value: data.users.recent },
  ];
  metrics.forEach((metric) => {
    const card = create('div', { className: 'insight-card' });
    card.innerHTML = `<h3>${metric.value}</h3><p class="hint">${metric.label}</p>`;
    cards.append(card);
  });

  const pulse = $('#pulse-list');
  pulse.innerHTML = '';
  const sortedPosts = [...state.posts].slice(0, 5);
  sortedPosts.forEach((post) => {
    const author = state.usersById[post.user_id] || { name: 'Member' };
    const item = create('li', { text: `${author.name} · ${post.content.slice(0, 80)}${post.content.length > 80 ? '…' : ''}` });
    pulse.append(item);
  });

  const suggestions = $('#suggestions');
  suggestions.innerHTML = '';
  Object.values(state.usersById)
    .filter((user) => user.id !== state.user.id)
    .slice(0, 5)
    .forEach((user) => {
      const li = create('li', { text: `${user.name} (@${user.username})` });
      suggestions.append(li);
    });
}

async function refreshTasks() {
  const data = await apiGet('list-tasks');
  state.tasks = data.tasks;
  const list = $('#task-list');
  list.innerHTML = '';
  state.tasks.forEach((task) => {
    const item = create('li', { className: task.status === 'completed' ? 'completed' : '' });
    item.append(create('span', { text: task.title }));
    const toggle = create('button', { text: task.status === 'completed' ? 'Mark active' : 'Complete' });
    toggle.addEventListener('click', async () => {
      await apiPost('toggle-task', { taskId: task.id });
      await refreshTasks();
    });
    item.append(toggle);
    list.append(item);
  });
}

async function refreshEvents() {
  const data = await apiGet('list-events');
  state.events = data.events;
  const list = $('#event-list');
  list.innerHTML = '';
  state.events.forEach((event) => {
    const card = create('div', { className: 'card-item' });
    card.innerHTML = `
      <h3>${event.title}</h3>
      <p class="hint">${new Date(event.date).toDateString()} · ${event.location}</p>
      <p class="hint">Attending: ${event.attendees?.length || 0}</p>
    `;
    if (!event.attendees?.includes(state.user.id)) {
      const join = create('button', { text: 'RSVP' });
      join.addEventListener('click', async () => {
        await apiPost('rsvp-event', { eventId: event.id });
        await refreshEvents();
      });
      card.append(join);
    }
    list.append(card);
  });
}

async function refreshMarketplace() {
  const data = await apiGet('list-marketplace');
  state.marketplace = data.items;
  const list = $('#marketplace-list');
  list.innerHTML = '';
  state.marketplace.forEach((item) => {
    const card = create('div', { className: 'card-item' });
    card.innerHTML = `
      <h3>${item.title}</h3>
      <p class="hint">$${item.price?.toFixed ? item.price.toFixed(2) : Number(item.price || 0).toFixed(2)}</p>
      <p>${item.description || 'Community resource'}</p>
      <p class="hint">Status: ${item.status}</p>
    `;
    if (item.status === 'available' && item.seller_id !== state.user.id) {
      const btn = create('button', { text: 'Mark as acquired' });
      btn.addEventListener('click', async () => {
        await apiPost('purchase-listing', { itemId: item.id });
        await refreshMarketplace();
      });
      card.append(btn);
    }
    list.append(card);
  });
}

async function refreshMembers() {
  const { users } = await apiGet('list-users');
  state.usersById = {};
  users.forEach((user) => (state.usersById[user.id] = user));
  const list = $('#member-list');
  list.innerHTML = '';
  users
    .filter((user) => user.id !== state.user.id)
    .forEach((user) => {
      const button = create('button', { text: `${user.name} (@${user.username})` });
      button.addEventListener('click', () => openChat(user));
      const item = create('li');
      item.append(button);
      list.append(item);
    });
}

function appendChatMessage(author, message, isSelf = false) {
  const log = $('#chat-log');
  const entry = create('div', { className: `chat-message ${isSelf ? 'self' : 'other'}` });
  entry.innerHTML = `<strong>${author}</strong><br>${message}`;
  log.append(entry);
  log.scrollTop = log.scrollHeight;
}

async function openChat(partner) {
  if (state.chatSession) {
    await state.chatSession.stop();
    state.chatSession = null;
  }
  state.chatPartner = partner;
  $('#chat-status').textContent = `Connecting to ${partner.name}…`;
  $('#chat-form').classList.remove('hidden');
  $('#chat-log').innerHTML = '';

  const room = ['chat', state.user.id, partner.id].sort().join('-');
  const initiator = state.user.id < partner.id;
  try {
    state.chatSession = await WebRTC.connectChat({
      room,
      initiator,
      onMessage: (message) => appendChatMessage(partner.name, message, false),
      onStatus: (status) => ($('#chat-status').textContent = status),
    });
    appendChatMessage(state.user.name, 'WebRTC chat channel established.', true);
  } catch (error) {
    $('#chat-status').textContent = `Chat failed: ${error.message}`;
  }
}

async function ensureLocalStream() {
  if (state.localStream) {
    return state.localStream;
  }
  try {
    state.localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: true });
    $('#local-video').srcObject = state.localStream;
  } catch (error) {
    throw new Error('Camera or microphone access denied.');
  }
  return state.localStream;
}

async function connectVideoRoom(roomName) {
  if (state.videoSession) {
    await state.videoSession.stop();
    state.videoSession = null;
  }
  const room = `video-${roomName}`;
  $('#video-status').textContent = 'Preparing devices…';
  const stream = await ensureLocalStream();

  const existingOffer = await apiGet('signal-read-offer', { room });
  const initiator = !existingOffer.offer;
  $('#video-status').textContent = initiator ? 'Creating room…' : 'Joining room…';

  state.videoSession = await WebRTC.connectVideo({
    room,
    initiator,
    localStream: stream,
    onTrack: (remoteStream) => {
      $('#remote-video').srcObject = remoteStream;
    },
    onStatus: (status) => ($('#video-status').textContent = status),
  });
}

function updateProfilePreview() {
  const color = $('#profile-form [name="avatarColor"]').value || '#6c5ce7';
  const name = $('#profile-form [name="name"]').value || state.user?.name || '';
  const bio = $('#profile-form [name="bio"]').value || state.user?.bio || '';
  const avatar = $('#profile-avatar');
  avatar.style.background = color;
  avatar.textContent = name.slice(0, 2).toUpperCase();
  $('#profile-name').textContent = name;
  $('#profile-bio').textContent = bio || 'Introduce yourself to the community.';
}

function bindEvents() {
  $('#login-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    try {
      const { user } = await apiPost('login', Object.fromEntries(form.entries()));
      state.user = user;
      showApp();
    } catch (error) {
      showAuth(error.message);
    }
  });

  $('#register-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    try {
      const { user } = await apiPost('register', Object.fromEntries(form.entries()));
      state.user = user;
      showApp();
    } catch (error) {
      showAuth(error.message);
    }
  });

  $('#logout-button').addEventListener('click', async () => {
    await apiPost('logout');
    state.user = null;
    showAuth();
  });

  $('#post-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    await apiPost('create-post', { content: form.get('content') });
    event.currentTarget.reset();
    await refreshPosts();
    await refreshAnalytics();
  });

  $('#task-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    await apiPost('create-task', { title: form.get('title') });
    event.currentTarget.reset();
    await refreshTasks();
  });

  $('#event-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    await apiPost('create-event', Object.fromEntries(form.entries()));
    event.currentTarget.reset();
    await refreshEvents();
  });

  $('#listing-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const payload = Object.fromEntries(form.entries());
    payload.price = parseFloat(payload.price || '0');
    await apiPost('create-listing', payload);
    event.currentTarget.reset();
    await refreshMarketplace();
  });

  $('#profile-form').addEventListener('input', updateProfilePreview);
  $('#profile-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    await apiPost('update-profile', Object.fromEntries(form.entries()));
    await refreshMembers();
    state.user = (await apiGet('session')).user;
    updateProfilePreview();
  });

  $('#chat-form').addEventListener('submit', (event) => {
    event.preventDefault();
    const input = event.currentTarget.querySelector('input[name="message"]');
    if (!input.value || !state.chatSession) return;
    state.chatSession.send(input.value);
    appendChatMessage(state.user.name, input.value, true);
    input.value = '';
  });

  $('#video-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const room = form.get('room').trim();
    if (!room) return;
    try {
      await connectVideoRoom(room);
    } catch (error) {
      $('#video-status').textContent = error.message;
    }
  });

  $('#hangup').addEventListener('click', async () => {
    if (state.videoSession) {
      await state.videoSession.stop();
      state.videoSession = null;
      $('#video-status').textContent = 'Call ended.';
      $('#remote-video').srcObject = null;
    }
  });

  document.querySelectorAll('.side-nav button').forEach((button) => {
    button.addEventListener('click', () => {
      document.querySelectorAll('.side-nav button').forEach((btn) => btn.classList.remove('active'));
      button.classList.add('active');
      document.querySelectorAll('.view').forEach((section) => section.classList.remove('visible'));
      $(`#${button.dataset.target}`).classList.add('visible');
    });
  });
}

window.addEventListener('DOMContentLoaded', async () => {
  bindEvents();
  await refreshSession();
});
