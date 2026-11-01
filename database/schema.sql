DROP SCHEMA IF EXISTS lbaw26162 CASCADE;
CREATE SCHEMA lbaw26162;
SET search_path TO lbaw26162;

-- Domains
CREATE DOMAIN Today AS DATE DEFAULT CURRENT_DATE;
CREATE DOMAIN Now AS TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
CREATE DOMAIN Instant AS TIMESTAMP;
CREATE DOMAIN MoneyValue AS NUMERIC(12,2);
CREATE DOMAIN FilePath AS TEXT;

CREATE TYPE ReportStatus AS ENUM ('pending', 'resolved', 'dismissed');
CREATE TYPE AuctionStatus AS ENUM ('active', 'ended', 'draft', 'stopped');
CREATE TYPE ItemCondition AS ENUM ('new', 'used', 'refurbished');
CREATE TYPE NotificationType AS ENUM ('newBid', 'auctionEnding', 'auctionEnded', 'auctionStopped', 'auctionWon', 'followedDeleted');

-- Users
CREATE TABLE users (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT,
    google_id TEXT UNIQUE,
    profile_picture FilePath,
    is_blocked BOOLEAN NOT NULL DEFAULT FALSE,
    created_at Today NOT NULL,
    CHECK (password_hash IS NOT NULL OR google_id IS NOT NULL)
);

CREATE TABLE authenticated_user (
    id_user INTEGER PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE,
    credit_balance MoneyValue NOT NULL DEFAULT 0 CHECK (credit_balance >= 0)
);

CREATE TABLE admin (
    id_user INTEGER PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE
);

CREATE TABLE password_reset_token (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at Instant NOT NULL,
    used_at Instant,
    id_user INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE
);

-- Catalog
CREATE TABLE category (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE auction (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    start_date Now NOT NULL,
    end_date Instant NOT NULL,
    start_price MoneyValue NOT NULL CHECK (start_price > 0),
    min_increment MoneyValue NOT NULL CHECK (min_increment > 0),
    reserve_price MoneyValue,
    buy_now_price MoneyValue,
    status AuctionStatus NOT NULL DEFAULT 'active',
    extension_count INTEGER NOT NULL DEFAULT 0 CHECK (extension_count >= 0),
    id_owner INTEGER NOT NULL REFERENCES authenticated_user (id_user),
    id_winning_bid INTEGER UNIQUE,
    CHECK (end_date > start_date),
    CHECK (reserve_price IS NULL OR reserve_price >= start_price),
    CHECK (buy_now_price IS NULL OR buy_now_price > start_price)
);

CREATE TABLE item (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    condition ItemCondition NOT NULL,
    id_auction INTEGER NOT NULL UNIQUE REFERENCES auction (id) ON DELETE CASCADE,
    id_category INTEGER NOT NULL REFERENCES category (id)
);

CREATE TABLE image (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    path FilePath NOT NULL,
    id_item INTEGER NOT NULL REFERENCES item (id) ON DELETE CASCADE
);

-- Bidding
CREATE TABLE bid (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    amount MoneyValue NOT NULL CHECK (amount > 0),
    bid_date Now NOT NULL,
    id_auction INTEGER NOT NULL REFERENCES auction (id),
    id_bidder INTEGER REFERENCES authenticated_user (id_user)
);

ALTER TABLE auction
    ADD CONSTRAINT auction_id_winning_bid_fkey
    FOREIGN KEY (id_winning_bid) REFERENCES bid (id);

CREATE TABLE auto_bid (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    max_amount MoneyValue NOT NULL CHECK (max_amount > 0),
    is_active BOOLEAN NOT NULL DEFAULT FALSE,
    created_at Today NOT NULL,
    id_user INTEGER NOT NULL REFERENCES authenticated_user (id_user) ON DELETE CASCADE,
    id_auction INTEGER NOT NULL REFERENCES auction (id) ON DELETE CASCADE
);

CREATE TABLE follow_auction (
    id_user INTEGER REFERENCES authenticated_user (id_user) ON DELETE CASCADE,
    id_auction INTEGER REFERENCES auction (id) ON DELETE CASCADE,
    PRIMARY KEY (id_user, id_auction)
);

-- Reports and reviews
CREATE TABLE report (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    reason TEXT NOT NULL,
    report_date Today NOT NULL,
    status ReportStatus NOT NULL DEFAULT 'pending',
    id_author INTEGER REFERENCES authenticated_user (id_user),
    id_auction INTEGER NOT NULL REFERENCES auction (id),
    id_admin INTEGER REFERENCES admin (id_user)
);

CREATE TABLE review (
    id_author INTEGER REFERENCES authenticated_user (id_user),
    id_auction INTEGER REFERENCES auction (id),
    rating INTEGER NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    review_date Today NOT NULL,
    PRIMARY KEY (id_author, id_auction)
);

-- Notifications
CREATE TABLE notification (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    message TEXT NOT NULL,
    creation_date Now NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    snoozed_until Instant,
    type NotificationType NOT NULL,
    id_user INTEGER NOT NULL REFERENCES authenticated_user (id_user) ON DELETE CASCADE,
    CHECK (snoozed_until IS NULL OR snoozed_until > creation_date)
);

CREATE TABLE bid_notification (
    id_notification INTEGER PRIMARY KEY REFERENCES notification (id) ON DELETE CASCADE,
    id_bid INTEGER NOT NULL REFERENCES bid (id)
);

CREATE TABLE auction_notification (
    id_notification INTEGER PRIMARY KEY REFERENCES notification (id) ON DELETE CASCADE,
    id_auction INTEGER NOT NULL REFERENCES auction (id)
);

-- Transactions
CREATE TABLE transactions (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    amount MoneyValue NOT NULL CHECK (amount > 0),
    transaction_date Today NOT NULL,
    id_user INTEGER NOT NULL REFERENCES authenticated_user (id_user)
);

CREATE TABLE payment (
    id_transaction INTEGER PRIMARY KEY REFERENCES transactions (id) ON DELETE CASCADE,
    id_auction INTEGER NOT NULL UNIQUE REFERENCES auction (id)
);

CREATE TABLE withdrawal (
    id_transaction INTEGER PRIMARY KEY REFERENCES transactions (id) ON DELETE CASCADE
);

CREATE TABLE deposit (
    id_transaction INTEGER PRIMARY KEY REFERENCES transactions (id) ON DELETE CASCADE
);