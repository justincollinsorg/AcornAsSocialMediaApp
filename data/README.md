# Runtime data directory

All JSON files produced by the Acorn Social Suite are stored here at runtime. The application will create:

- `users.json`
- `posts.json`
- `tasks.json`
- `events.json`
- `marketplace.json`
- `signals.json`

The folder sits outside of the `app/` directory so the PHP code can reference it via `__DIR__ . '/../data'` in accordance with the requirements.
