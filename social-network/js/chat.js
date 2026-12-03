const box = document.getElementById('chat-box');
const form = document.getElementById('chat-form');
const input = document.getElementById('chat-input');
const WITH = box.dataset.with;
let last = parseInt(box.dataset.last, 10) || 0;

function addMsg(m) {
  if (box.querySelector('[data-id="' + m.id + '"]')) return;
  const d = document.createElement('div');
  d.className = 'msg ' + (m.mine ? 'mine' : 'theirs'); d.dataset.id = m.id;
  const p = document.createElement('p'); p.textContent = m.content;      // textContent => safe from XSS
  const s = document.createElement('small'); s.textContent = m.time + (m.mine ? ' · ✓ Sent' : '');
  d.append(p, s); box.appendChild(d);
  last = Math.max(last, m.id);
  box.scrollTop = box.scrollHeight;
}
async function poll() {
  try {
    const d = await (await fetch(`${BASE}/messages/fetch.php?with=${WITH}&after=${last}`)).json();
    if (!d.ok) return;
    d.messages.forEach(addMsg);
    d.read.forEach(id => { const s = box.querySelector(`.mine[data-id="${id}"] small`); if (s) s.textContent = s.textContent.replace('✓ Sent', '✓✓ Read'); });
  } catch (e) {}
}
form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const text = input.value.trim(); if (!text) return;
  const fd = new FormData(); fd.append('csrf', CSRF); fd.append('with', WITH); fd.append('content', text);
  input.value = '';
  const d = await (await fetch(BASE + '/messages/send.php', { method: 'POST', body: fd })).json();
  if (d.ok) poll();
});
box.scrollTop = box.scrollHeight;
setInterval(poll, 3000);
