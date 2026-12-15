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
 
  const bidder = document.createElement('span');
  bidder.className = 'font-medium';
  bidder.textContent = bid.bidder?.name ?? 'Deleted user';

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
