<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Acorn Social Suite</title>
    <link rel="stylesheet" href="styles.css" />
</head>
<body>
    <div id="auth-container" class="card centered">
        <h1>Join Acorn Social</h1>
        <div class="auth-grid">
            <form id="login-form" class="panel">
                <h2>Sign in</h2>
                <label>
                    Username
                    <input type="text" name="username" required />
                </label>
                <label>
                    Password
                    <input type="password" name="password" required />
                </label>
                <button type="submit">Sign in</button>
                <p class="hint">Need an account? Register on the right.</p>
            </form>
            <form id="register-form" class="panel">
                <h2>Create account</h2>
                <label>
                    Display name
                    <input type="text" name="name" required />
                </label>
                <label>
                    Username
                    <input type="text" name="username" required />
                </label>
                <label>
                    Password
                    <input type="password" name="password" required />
                </label>
                <button type="submit" class="accent">Register</button>
                <p class="hint">We'll sign you in immediately.</p>
            </form>
        </div>
        <div id="auth-error" class="error hidden"></div>
    </div>

    <div id="app-shell" class="hidden">
        <header class="top-bar">
            <h1>Acorn Social Suite</h1>
            <div class="session-info">
                <span id="current-user"></span>
                <button id="logout-button">Logout</button>
            </div>
        </header>
        <div class="layout">
            <nav class="side-nav">
                <button data-target="feed" class="active">Community Feed</button>
                <button data-target="analytics">Insights</button>
                <button data-target="tasks">Productivity</button>
                <button data-target="events">Events</button>
                <button data-target="marketplace">Marketplace</button>
                <button data-target="messages">Messages</button>
                <button data-target="video">Video Rooms</button>
                <button data-target="profile">Profile & Settings</button>
            </nav>
            <main class="content">
                <section id="feed" class="view visible">
                    <div class="section-header">
                        <h2>Community Feed</h2>
                        <p>Share updates, celebrate wins, and stay in touch with your network.</p>
                    </div>
                    <form id="post-form" class="composer">
                        <textarea name="content" placeholder="What's happening?" required></textarea>
                        <button type="submit">Post update</button>
                    </form>
                    <div id="feed-list" class="feed-list"></div>
                </section>

                <section id="analytics" class="view">
                    <div class="section-header">
                        <h2>Insights Dashboard</h2>
                        <p>Live stats across every app in the suite.</p>
                    </div>
                    <div id="analytics-cards" class="grid"></div>
                    <div class="insights-panels">
                        <div class="panel">
                            <h3>Community Pulse</h3>
                            <ul id="pulse-list"></ul>
                        </div>
                        <div class="panel">
                            <h3>Suggested Connections</h3>
                            <ul id="suggestions"></ul>
                        </div>
                    </div>
                </section>

                <section id="tasks" class="view">
                    <div class="section-header">
                        <h2>Productivity Planner</h2>
                        <p>Organize tasks associated with your collaborations.</p>
                    </div>
                    <form id="task-form" class="inline-form">
                        <input type="text" name="title" placeholder="New task" required />
                        <button type="submit">Add</button>
                    </form>
                    <ul id="task-list" class="task-list"></ul>
                </section>

                <section id="events" class="view">
                    <div class="section-header">
                        <h2>Events & Live Sessions</h2>
                        <p>Plan meetups, webinars, and live collaborations.</p>
                    </div>
                    <form id="event-form" class="grid">
                        <input type="text" name="title" placeholder="Event title" required />
                        <input type="date" name="date" required />
                        <input type="text" name="location" placeholder="Location or link" />
                        <button type="submit">Create event</button>
                    </form>
                    <div id="event-list" class="cards"></div>
                </section>

                <section id="marketplace" class="view">
                    <div class="section-header">
                        <h2>Marketplace</h2>
                        <p>Share services, gear, and community resources.</p>
                    </div>
                    <form id="listing-form" class="grid">
                        <input type="text" name="title" placeholder="Listing title" required />
                        <input type="number" name="price" placeholder="Price" step="0.01" min="0" />
                        <input type="text" name="description" placeholder="Description" />
                        <button type="submit">Publish</button>
                    </form>
                    <div id="marketplace-list" class="cards"></div>
                </section>

                <section id="messages" class="view">
                    <div class="section-header">
                        <h2>Direct Messages</h2>
                        <p>Peer-to-peer chat delivered with WebRTC data channels.</p>
                    </div>
                    <div class="messages-grid">
                        <aside class="panel">
                            <h3>Online members</h3>
                            <ul id="member-list"></ul>
                        </aside>
                        <div class="panel chat-panel">
                            <div id="chat-status" class="status">Select a member to start</div>
                            <div id="chat-log" class="chat-log"></div>
                            <form id="chat-form" class="inline-form hidden">
                                <input type="text" name="message" placeholder="Type message" autocomplete="off" />
                                <button type="submit">Send</button>
                            </form>
                        </div>
                    </div>
                </section>

                <section id="video" class="view">
                    <div class="section-header">
                        <h2>Video Rooms</h2>
                        <p>Spin up collaborative rooms backed by WebRTC media streams.</p>
                    </div>
                    <form id="video-form" class="inline-form">
                        <input type="text" name="room" placeholder="Room name" required />
                        <button type="submit">Start / Join</button>
                    </form>
                    <div class="video-grid">
                        <video id="local-video" autoplay muted playsinline></video>
                        <video id="remote-video" autoplay playsinline></video>
                    </div>
                    <div class="inline-actions">
                        <button id="hangup" class="danger">Hang up</button>
                        <span id="video-status" class="status">Awaiting room connection…</span>
                    </div>
                </section>

                <section id="profile" class="view">
                    <div class="section-header">
                        <h2>Profile & Settings</h2>
                        <p>Update personal details and fine-tune your experience.</p>
                    </div>
                    <form id="profile-form" class="grid">
                        <label>
                            Display name
                            <input type="text" name="name" required />
                        </label>
                        <label>
                            Bio
                            <textarea name="bio" rows="3"></textarea>
                        </label>
                        <label>
                            Accent color
                            <input type="color" name="avatarColor" />
                        </label>
                        <button type="submit">Save profile</button>
                    </form>
                    <div class="profile-preview">
                        <div id="profile-avatar" class="avatar"></div>
                        <div>
                            <h3 id="profile-name"></h3>
                            <p id="profile-bio"></p>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script src="webrtc.js"></script>
    <script src="app.js"></script>
</body>
</html>
