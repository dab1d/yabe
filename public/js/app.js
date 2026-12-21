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

  setupReverb();
}

function setupReverb() {
  const key = document.querySelector('meta[name="reverb-key"]');
  const user = document.querySelector('meta[name="reverb-user"]');
  const notificationsUrl = document.querySelector('meta[name="notifications-url"]');
  const auctionId = document.querySelector('#bid-history[data-auction-id]')?.dataset.auctionId;
  const realtimeNotifications = Boolean(user && notificationsUrl);
  if (!auctionId && !realtimeNotifications) return;
  if (!key || !key.content) {
    console.error('Reverb is not configured for real-time updates.');
    return;
  }
  if (!window.Pusher) {
    console.error('The Pusher client failed to load; real-time updates are unavailable.');
    return;
  }

  const csrf = document.querySelector('meta[name="csrf-token"]');
  const portMeta = document.querySelector('meta[name="reverb-port"]');
  const port = Number(portMeta?.content)
    || Number(window.location.port)
    || (window.location.protocol === 'https:' ? 443 : 80);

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

  if (auctionId) {
    subscribeToAuction(pusher, auctionId);
  }

  if (realtimeNotifications) {
    subscribeToNotifications(pusher, user.content);
  }
}

// A failed background update is shown to the user (not only logged), and cleared by the next successful one
function showAjaxError(message) {
  const box = document.getElementById('ajax-error');
  if (!box) return;
  box.textContent = message;
  box.hidden = false;
}

function clearAjaxError() {
  const box = document.getElementById('ajax-error');
  if (box) box.hidden = true;
}

const LIVE_UPDATES_OFF = 'Live updates are unavailable. Reload the page to see the latest changes.';

function subscribeToAuction(pusher, auctionId) {
  const channel = pusher.subscribe(`auction.${auctionId}`);
  channel.bind('auction.bidPlaced', refreshBidHistory);
  channel.bind('pusher:subscription_succeeded', refreshBidHistory);
  channel.bind('pusher:subscription_error', (error) => {
    console.error('Could not subscribe to real-time auction updates:', error);
    showAjaxError(LIVE_UPDATES_OFF);
  });
  pusher.connection.bind('connected', refreshBidHistory);
}

function subscribeToNotifications(pusher, userId) {
  const channel = pusher.subscribe(`private-App.Models.User.${userId}`);
  channel.bind('notification.newBid', handleNewNotification);
  channel.bind('notification.auctionStopped', handleNewNotification);
  channel.bind('notification.auctionEnded', handleNewNotification);
  channel.bind('notification.followedDeleted', handleNewNotification);
  channel.bind('notification.auctionEnding', handleNewNotification);
  channel.bind('pusher:subscription_error', (error) => {
    console.error('Could not subscribe to real-time notifications:', error);
    showAjaxError(LIVE_UPDATES_OFF);
  });
}

function handleNewNotification() {
  refreshNotifications();
}

function setNotificationBadge(count) {
  const badge = document.getElementById('notification-badge');
  if (!badge) return;

  badge.dataset.count = count;
  badge.textContent = count;
  badge.hidden = count === 0;
}

const NOTIFICATIONS_FAILED = 'Your notifications could not be updated. Reload the page to see the latest ones.';

async function refreshNotifications() {
  const content = document.getElementById('notifications-content');
  const url = content?.dataset.notificationsUrl
    ?? document.querySelector('meta[name="notifications-url"]')?.content;
  if (!url) return;

  try {
    const response = await fetch(url, {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    if (!response.ok) {
      console.error(`Notification refresh failed with status ${response.status}`);
      showAjaxError(NOTIFICATIONS_FAILED);
      return;
    }

    const { unread, html } = await response.json();
    setNotificationBadge(unread);

    if (content) content.innerHTML = html;
    clearAjaxError();
  } catch (err) {
    console.error('Failed to refresh notifications:', err);
    showAjaxError(NOTIFICATIONS_FAILED);
  }
}

function refreshBidHistory() {
  const history = document.getElementById('bid-history');
  if (!history) return;
 
  sendAjaxRequest('GET', history.dataset.url, null, ({ bids }) => {
    const list = document.getElementById('bid-list');
    const empty = document.getElementById('bid-empty');
 
    list.replaceChildren(...bids.map(createBidItem));
    list.hidden = bids.length === 0;
    empty.hidden = bids.length > 0;
    clearAjaxError();
  }, () => showAjaxError('The bid history could not be updated. Reload the page to see the latest bids.'));
}

function createBidItem(bid) {
  const date = new Date(bid.bid_date);
 
  const time = document.createElement('time');
  time.dateTime = date.toISOString();
  time.textContent = date.toLocaleString('en-US', {
    weekday: 'short', month: 'short', day: 'numeric', year: 'numeric',
    hour: 'numeric', minute: '2-digit', timeZone: 'UTC',
  });
 
  const bidder = document.createElement('span');
  bidder.className = 'font-medium';
  bidder.textContent = bid.bidder_name ?? 'Deleted user';

  const amount = document.createElement('span');
  amount.className = 'font-semibold';
  amount.textContent = `${Number(bid.amount).toFixed(2)}€`;
 
  const item = document.createElement('li');
  item.className = 'flex justify-between gap-2 border-b py-3 text-sm';
  item.append(bidder, amount, time);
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
async function sendAjaxRequest(method, url, data, handler, onError = () => {}) {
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

    // A failed refresh must not leave the page: log it and let the caller tell the user
    if (!response.ok) {
      console.error(`Request failed: ${method} ${url} returned ${response.status}`);
      onError();
      return;
    }

    // Parse JSON response and pass it to the handler
    const json = await response.json();
    handler(json);
  } catch (err) {
    console.error('Request failed:', err);
    onError();
  }
}

document.addEventListener('DOMContentLoaded', addEventListeners);
