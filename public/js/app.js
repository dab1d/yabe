/**
 * Attach all event listeners to existing DOM elements.
 * Called once when the page loads.
 */
function addEventListeners() {
  // Avoid double submits: disable the submit button once the form is sent
  document.querySelectorAll('form[data-disable-on-submit]')
    .forEach(form => form.addEventListener('submit', () => {
      const submitButton = form.querySelector('button[type=submit]');
      if (submitButton) submitButton.disabled = true;
    }));

  if (document.querySelector('#bid-history[data-poll]')) {
    setInterval(refreshBidHistory, BID_HISTORY_REFRESH_MS);
  }

  setupReverb();
}

/**
 * US48: subscribe to the authenticated user's private Reverb channel and
 * update the notification indicator (and open list) without reloading.
 */
function setupReverb() {
  const key = document.querySelector('meta[name="reverb-key"]');
  const user = document.querySelector('meta[name="reverb-user"]');
  if (!key || !user || !key.content || !window.Pusher) return;

  const csrf = document.querySelector('meta[name="csrf-token"]');
  const portMeta = document.querySelector('meta[name="reverb-port"]');
  const port = Number(portMeta?.content) || Number(window.location.port) || 8080;

  const pusher = new Pusher(key.content, {
    wsHost: window.location.hostname,
    wsPort: port,
    wssPort: port,
    forceTLS: window.location.protocol === 'https:',
    enabledTransports: ['ws', 'wss'],
    // Reverb speaks the Pusher protocol; the cluster value is unused.
    cluster: 'mt1',
    authEndpoint: '/broadcasting/auth',
    auth: {
      headers: {
        'X-CSRF-TOKEN': csrf ? csrf.content : '',
        'X-Requested-With': 'XMLHttpRequest',
      },
    },
  });

  pusher
    .subscribe(`private-App.Models.User.${user.content}`)
    .bind('notification.newBid', handleNewBidNotification);
}

function handleNewBidNotification() {
  incrementNotificationBadge();
  refreshNotificationList();
}

function incrementNotificationBadge() {
  const badge = document.getElementById('notification-badge');
  if (!badge) return;

  const count = (Number(badge.dataset.count) || 0) + 1;
  badge.dataset.count = count;
  badge.textContent = count;
  badge.hidden = false;
}

// R401 keeps serving the list; fetch it and swap the section in place.
async function refreshNotificationList() {
  const section = document.getElementById('notifications');
  if (!section) return;

  try {
    const response = await fetch(window.location.href, { headers: { 'Accept': 'text/html' } });
    if (!response.ok) return;

    const html = await response.text();
    const fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('notifications');
    if (fresh) section.replaceWith(fresh);
  } catch (err) {
    console.error('Failed to refresh notifications:', err);
  }
}

const BID_HISTORY_REFRESH_MS = 10000;

function refreshBidHistory() {
  const history = document.getElementById('bid-history');
  if (!history) return;
 
  sendAjaxRequest('GET', history.dataset.url, null, ({ bids }) => {
    const list = document.getElementById('bid-list');
    const empty = document.getElementById('bid-empty');
 
    list.replaceChildren(...bids.map(createBidItem));
    list.hidden = bids.length === 0;
    empty.hidden = bids.length > 0;
  });
}

function createBidItem(bid) {
  const date = new Date(bid.bid_date);
 
  const time = document.createElement('time');
  time.dateTime = date.toISOString();
  time.textContent = date.toLocaleString('en-US', {
    weekday: 'short', month: 'short', day: 'numeric', year: 'numeric',
    hour: 'numeric', minute: '2-digit', timeZone: 'UTC',
  });
 
  const amount = document.createElement('span');
  amount.className = 'font-semibold';
  amount.textContent = `${Number(bid.amount).toFixed(2)}€`;
 
  const item = document.createElement('li');
  item.className = 'flex justify-between border-b py-3';
  item.append(time, amount);
  return item;
}

/**
 * Encode a data object into URL-encoded form data.
 * Example: {a: 1, b: 2} → "a=1&b=2"
 */
function encodeForAjax(data) {
  return data ? new URLSearchParams(data).toString() : null;
}

/**
 * Send an AJAX request using the Fetch API.
 * Handles CSRF tokens and common headers.
 */
async function sendAjaxRequest(method, url, data, handler) {
  try {
    const response = await fetch(url, {
      method,
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        'Content-Type': 'application/x-www-form-urlencoded',
        'Accept': 'application/json', // get JSON errors (e.g., 422) instead of redirects
      },
      body: data ? encodeForAjax(data) : null,
    });

    // Log only: polling must not leave the page
    if (!response.ok) {
      console.error(`Request failed: ${method} ${url} returned ${response.status}`);
      return;
    }

    // Parse JSON response and pass it to the handler
    const json = await response.json();
    handler(json);
  } catch (err) {
    console.error('Request failed:', err);
  }
}

document.addEventListener('DOMContentLoaded', addEventListeners);
