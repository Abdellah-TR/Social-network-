const CSRF = document.querySelector('meta[name=csrf]').content;
const BASE = document.querySelector('meta[name=base]').content;

document.addEventListener('click', async (e) => {
  // like / dislike (posts and comments)
  const b = e.target.closest('.react-btn');
  if (b) {
    const box = b.closest('.reactions');
    const fd = new FormData();
    fd.append('csrf', CSRF); fd.append('target', box.dataset.target);
    fd.append('id', box.dataset.id); fd.append('reaction', b.dataset.r);
    try {
      const d = await (await fetch(BASE + '/api/react.php', { method: 'POST', body: fd })).json();
      if (!d.ok) return;
      box.querySelector('[data-r=like] .n').textContent = d.likes;
      box.querySelector('[data-r=dislike] .n').textContent = d.dislikes;
      box.querySelector('[data-r=like]').classList.toggle('active', d.my === 'like');
      box.querySelector('[data-r=dislike]').classList.toggle('active', d.my === 'dislike');
    } catch (err) { console.error(err); }
    return;
  }
  // show/hide the comment edit form
  const t = e.target.closest('[data-toggle]');
  if (t) { const f = document.querySelector(t.dataset.toggle); f.hidden = !f.hidden; if (!f.hidden) f.querySelector('input[name=content]').focus(); }
});

// live counters (notifications / messages / friend requests)
function setBadge(id, n) { const el = document.getElementById(id); if (el) { el.textContent = n; el.hidden = !n; } }
async function refreshCounts() {
  if (!document.getElementById('b-not')) return;
  try {
    const d = await (await fetch(BASE + '/notifications/count.php')).json();
    if (d.ok) { setBadge('b-not', d.notifs); setBadge('b-msg', d.messages); setBadge('b-req', d.requests); }
  } catch (err) {}
}
setInterval(refreshCounts, 15000);
