import { spawn } from 'node:child_process';
import { createHash } from 'node:crypto';
import fs from 'node:fs';
import net from 'node:net';

const jarPath = process.argv[2];
const listPath = process.argv[3];
const outDir = process.argv[4];
const port = 9333;

if (!jarPath || !listPath || !outDir) {
  console.error('usage: capture-permission-pages.mjs <cookie-jar> <paths-file> <output-dir>');
  process.exit(1);
}

const cookies = fs.readFileSync(jarPath, 'utf8').split('\n').flatMap((line) => {
  if (!line || line.startsWith('#') && !line.startsWith('#HttpOnly_')) {
    return [];
  }
  const parts = line.replace(/^#HttpOnly_/, '').split('\t');
  if (parts.length < 7) {
    return [];
  }
  return [{ name: parts[5], value: parts[6], domain: parts[0], path: parts[2] || '/' }];
});

const paths = [...new Set(fs.readFileSync(listPath, 'utf8').split('\n').map((line) => line.trim()).filter(Boolean))];
fs.mkdirSync(outDir, { recursive: true });

function waitForPort(host, portNumber) {
  return new Promise((resolve, reject) => {
    const started = Date.now();
    const attempt = () => {
      const socket = net.connect(portNumber, host, () => {
        socket.end();
        resolve();
      });
      socket.on('error', () => {
        socket.destroy();
        if (Date.now() - started > 15000) {
          reject(new Error('Chrome did not open a debugging port'));
          return;
        }
        setTimeout(attempt, 200);
      });
    };
    attempt();
  });
}

function openSocket(url) {
  return new Promise((resolve, reject) => {
    const ws = new WebSocket(url);
    ws.addEventListener('open', () => resolve(ws));
    ws.addEventListener('error', () => reject(new Error('Could not connect to Chrome')));
  });
}

function cdp(ws) {
  let id = 0;
  const pending = new Map();
  const waits = [];
  ws.addEventListener('message', (event) => {
    const message = JSON.parse(event.data);
    if (message.id && pending.has(message.id)) {
      const { resolve, reject } = pending.get(message.id);
      pending.delete(message.id);
      if (message.error) {
        reject(new Error(message.error.message || 'cdp error'));
      } else {
        resolve(message.result);
      }
      return;
    }
    if (message.method) {
      waits.filter((wait) => wait.method === message.method).forEach((wait) => wait.resolve(message.params));
    }
  });
  return {
    send(method, params = {}) {
      const messageId = ++id;
      return new Promise((resolve, reject) => {
        pending.set(messageId, { resolve, reject });
        ws.send(JSON.stringify({ id: messageId, method, params }));
      });
    },
    once(method, timeoutMs) {
      return new Promise((resolve) => {
        const wait = { method, resolve };
        waits.push(wait);
        setTimeout(() => {
          const index = waits.indexOf(wait);
          if (index >= 0) {
            waits.splice(index, 1);
          }
          resolve(null);
        }, timeoutMs);
      });
    },
  };
}

const chrome = spawn('google-chrome', [
  '--headless=new',
  '--disable-gpu',
  '--no-first-run',
  '--disable-dev-shm-usage',
  `--remote-debugging-port=${port}`,
  `--user-data-dir=/tmp/aipt-permission-chrome`,
  '--window-size=1280,800',
  'about:blank',
], { stdio: 'ignore' });

try {
  await waitForPort('127.0.0.1', port);
  const version = await fetch(`http://127.0.0.1:${port}/json/version`).then((response) => response.json());
  const browser = cdp(await openSocket(version.webSocketDebuggerUrl));
  const { targetId } = await browser.send('Target.createTarget', { url: 'about:blank' });
  const targets = await fetch(`http://127.0.0.1:${port}/json/list`).then((response) => response.json());
  const target = targets.find((item) => item.id === targetId);
  const page = cdp(await openSocket(target.webSocketDebuggerUrl));
  await page.send('Page.enable');
  await page.send('Network.enable');
  await page.send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 800, deviceScaleFactor: 1, mobile: false });
  for (const cookie of cookies) {
    await page.send('Network.setCookie', {
      name: cookie.name,
      value: cookie.value,
      domain: '127.0.0.1',
      path: cookie.path,
    });
  }

  let saved = 0;
  let failed = 0;
  for (const path of paths) {
    const file = `${outDir}/${createHash('sha1').update(path).digest('hex')}.jpg`;
    if (fs.existsSync(file) && fs.statSync(file).size > 1000) {
      saved += 1;
      continue;
    }
    try {
      const loaded = page.once('Page.loadEventFired', 8000);
      await page.send('Page.navigate', { url: `http://127.0.0.1:8000${path}` });
      await loaded;
      await new Promise((resolve) => setTimeout(resolve, 400));
      const shot = await page.send('Page.captureScreenshot', {
        format: 'jpeg',
        quality: 55,
        clip: { x: 0, y: 0, width: 1280, height: 800, scale: 1 },
      });
      fs.writeFileSync(file, Buffer.from(shot.data, 'base64'));
      saved += 1;
    } catch (error) {
      failed += 1;
      console.error(`fail ${path}: ${error.message}`);
    }
    if ((saved + failed) % 25 === 0) {
      console.log(`progress saved=${saved} failed=${failed} total=${paths.length}`);
    }
  }
  console.log(`done saved=${saved} failed=${failed} total=${paths.length}`);
} finally {
  chrome.kill('SIGKILL');
}
