## Tasks chat (production)

This app is on **PHP 8.1**, so **Laravel Reverb** cannot be installed (it requires PHP 8.2+).
For a free, production-ready realtime setup, run **Soketi** (self-hosted) and keep Laravel broadcasting on the **pusher** driver.

### 1) Environment variables

In `.env`:

- **`BROADCAST_DRIVER=pusher`**
- `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET` (any values, but must match Soketi)
- `PUSHER_HOST`, `PUSHER_PORT`, `PUSHER_SCHEME`

Example (local):

```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=app
PUSHER_APP_KEY=app-key
PUSHER_APP_SECRET=app-secret
PUSHER_HOST=127.0.0.1
PUSHER_PORT=6001
PUSHER_SCHEME=http
```

### 2) Run Soketi (free)

Option A: Docker (recommended)

```bash
docker run --rm -p 6001:6001 \
  -e SOKETI_DEFAULT_APP_ID=app \
  -e SOKETI_DEFAULT_APP_KEY=app-key \
  -e SOKETI_DEFAULT_APP_SECRET=app-secret \
  quay.io/soketi/soketi:latest
```

Option B: Node (no docker)

```bash
npm i -g @soketi/soketi
soketi start --port 6001 --appId app --appKey app-key --appSecret app-secret
```

### 3) Verify broadcast auth route

Laravel registers the auth endpoint automatically via `App\Providers\BroadcastServiceProvider`
(`Broadcast::routes()`), so Echo can authorize private channels at:

- `POST /broadcasting/auth`

### 4) Chat UI transport

Tasks chat uses:

- WebSockets (Echo) by default: `TASKS_CHAT_TRANSPORT=ws`
- Legacy SSE endpoint still exists for rollback: `TASKS_CHAT_TRANSPORT=sse`

