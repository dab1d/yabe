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
    created_at Today NOT NULL CHECK (created_at <= CURRENT_DATE),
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
    bid_date Now NOT NULL CHECK (bid_date <= CURRENT_TIMESTAMP),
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
    created_at Today NOT NULL CHECK (created_at <= CURRENT_DATE),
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
    report_date Today NOT NULL CHECK (report_date <= CURRENT_DATE),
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
    review_date Today NOT NULL CHECK (review_date <= CURRENT_DATE),
    PRIMARY KEY (id_author, id_auction)
);

-- Notifications
CREATE TABLE notification (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    message TEXT NOT NULL,
    creation_date Now NOT NULL CHECK (creation_date <= CURRENT_TIMESTAMP),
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
    id_auction INTEGER REFERENCES auction (id) ON DELETE SET NULL
);

-- Transactions
CREATE TABLE transaction (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    amount MoneyValue NOT NULL CHECK (amount > 0),
    transaction_date Today NOT NULL CHECK (transaction_date <= CURRENT_DATE),
    id_user INTEGER NOT NULL REFERENCES authenticated_user (id_user)
);

CREATE TABLE payment (
    id_transaction INTEGER PRIMARY KEY REFERENCES transaction (id) ON DELETE CASCADE,
    id_auction INTEGER NOT NULL UNIQUE REFERENCES auction (id)
);

CREATE TABLE withdrawal (
    id_transaction INTEGER PRIMARY KEY REFERENCES transaction (id) ON DELETE CASCADE
);

CREATE TABLE deposit (
    id_transaction INTEGER PRIMARY KEY REFERENCES transaction (id) ON DELETE CASCADE
);

CREATE INDEX bid_auction_amount_idx ON bid USING btree (id_auction, amount DESC);

CREATE INDEX auction_status_end_idx ON auction USING btree (status, end_date);

CREATE INDEX notification_user_idx ON notification USING btree (id_user, creation_date DESC);

-- Column that stores the computed ts_vector of each auction.
ALTER TABLE auction ADD COLUMN tsvectors TSVECTOR;

-- Builds the weighted document of an auction:
-- title (A), description (B) and the name of its item (C).
CREATE OR REPLACE FUNCTION auction_tsvector(a_id INTEGER, a_title TEXT, a_description TEXT)
RETURNS TSVECTOR AS $$
BEGIN
    RETURN setweight(to_tsvector('english', coalesce(a_title, '')), 'A') ||
           setweight(to_tsvector('english', coalesce(a_description, '')), 'B') ||
           setweight(to_tsvector('english',
               coalesce((SELECT string_agg(name, ' ') FROM item WHERE id_auction = a_id), '')), 'C');
END $$
LANGUAGE plpgsql;

-- Refresh the vector when the title or description of an auction change.
CREATE OR REPLACE FUNCTION auction_search_update() RETURNS TRIGGER AS $$
BEGIN
    NEW.tsvectors = auction_tsvector(NEW.id, NEW.title, NEW.description);
    RETURN NEW;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER auction_search_update
    BEFORE INSERT OR UPDATE OF title, description ON auction
    FOR EACH ROW
    EXECUTE FUNCTION auction_search_update();

-- Refresh the vector of the auction when its item is created, renamed or deleted.
CREATE OR REPLACE FUNCTION item_search_update() RETURNS TRIGGER AS $$
DECLARE
    v_auction_id INTEGER;
BEGIN
    IF TG_OP = 'DELETE' THEN
        v_auction_id := OLD.id_auction;
    ELSE
        v_auction_id := NEW.id_auction;
    END IF;

    UPDATE auction
    SET tsvectors = auction_tsvector(id, title, description)
    WHERE id = v_auction_id;

    IF TG_OP = 'DELETE' THEN
        RETURN OLD;
    ELSE
        RETURN NEW;
    END IF;
END $$
LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS item_search_update ON item;
CREATE TRIGGER item_search_update
    AFTER INSERT OR UPDATE OF name OR DELETE ON item
    FOR EACH ROW
    EXECUTE FUNCTION item_search_update();

CREATE INDEX auction_search_idx ON auction USING GIN (tsvectors);

-- BR01: nobody can bid (or configure an auto bid) on their own auction.
-- The column holding the bidder is passed as trigger argument.
CREATE OR REPLACE FUNCTION a_forbid_owner_bidding() RETURNS TRIGGER AS $$
DECLARE
    bidder INTEGER;
BEGIN
    bidder := (to_jsonb(NEW) ->> TG_ARGV[0])::INTEGER;
    IF EXISTS (SELECT 1 FROM auction WHERE id = NEW.id_auction AND id_owner = bidder) THEN
        RAISE EXCEPTION 'The owner of an auction cannot bid on it.';
    END IF;
    RETURN NEW;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER a_forbid_owner_bid
    BEFORE INSERT OR UPDATE ON bid
    FOR EACH ROW
    EXECUTE FUNCTION a_forbid_owner_bidding('id_bidder');

CREATE TRIGGER a_forbid_owner_auto_bid
    BEFORE INSERT OR UPDATE ON auto_bid
    FOR EACH ROW
    EXECUTE FUNCTION a_forbid_owner_bidding('id_user');

-- BR02 and BR03: no self-reviews; only bidders of ended auctions can review.
CREATE OR REPLACE FUNCTION check_review() RETURNS TRIGGER AS $$
DECLARE
    v_status AuctionStatus;
    v_owner INTEGER;
BEGIN
    SELECT status, id_owner INTO v_status, v_owner FROM auction WHERE id = NEW.id_auction;
    IF v_owner = NEW.id_author THEN
        RAISE EXCEPTION 'The owner of an auction cannot review it.';
    END IF;
    IF v_status <> 'ended' THEN
        RAISE EXCEPTION 'Only ended auctions can be reviewed.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM bid WHERE id_auction = NEW.id_auction AND id_bidder = NEW.id_author) THEN
        RAISE EXCEPTION 'Only users who bid on an auction can review it.';
    END IF;
    RETURN NEW;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER check_review
    BEFORE INSERT OR UPDATE ON review
    FOR EACH ROW
    EXECUTE FUNCTION check_review();

-- BR04 and BR07: a bid must target an open auction, respect the minimum
-- increment and be covered by the bidder's credit balance.
CREATE OR REPLACE FUNCTION b_check_bid() RETURNS TRIGGER AS $$
DECLARE
    v_auction auction%ROWTYPE;
    v_highest NUMERIC(12,2);
    v_balance NUMERIC(12,2);
BEGIN
    SELECT * INTO v_auction FROM auction WHERE id = NEW.id_auction FOR UPDATE;

    IF v_auction.status <> 'active' OR CURRENT_TIMESTAMP >= v_auction.end_date THEN
        RAISE EXCEPTION 'Bids can only be placed on active auctions that have not ended.';
    END IF;

    SELECT MAX(amount) INTO v_highest FROM bid WHERE id_auction = NEW.id_auction;
    IF v_highest IS NULL THEN
        IF NEW.amount < v_auction.start_price THEN
            RAISE EXCEPTION 'The first bid must be at least the start price.';
        END IF;
    ELSIF NEW.amount < v_highest + v_auction.min_increment THEN
        RAISE EXCEPTION 'A bid must exceed the highest bid by at least the minimum increment.';
    END IF;

    IF NEW.id_bidder IS NOT NULL THEN
        SELECT credit_balance INTO v_balance FROM authenticated_user WHERE id_user = NEW.id_bidder;
        IF v_balance < NEW.amount THEN
            RAISE EXCEPTION 'Insufficient credit balance to place this bid.';
        END IF;
    END IF;
    RETURN NEW;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER b_check_bid
    BEFORE INSERT ON bid
    FOR EACH ROW
    EXECUTE FUNCTION b_check_bid();

-- BR05: the winning bid belongs to the auction, the auction has ended and
-- the reserve price (if any) was reached.
CREATE OR REPLACE FUNCTION a_check_winning_bid() RETURNS TRIGGER AS $$
DECLARE
    v_amount NUMERIC(12,2);
BEGIN
    IF NEW.id_winning_bid IS NOT NULL THEN
        IF NEW.status <> 'ended' THEN
            RAISE EXCEPTION 'A winning bid can only be set when the auction has ended.';
        END IF;
        SELECT amount INTO v_amount FROM bid WHERE id = NEW.id_winning_bid AND id_auction = NEW.id;
        IF NOT FOUND THEN
            RAISE EXCEPTION 'The winning bid must belong to the same auction.';
        END IF;
        IF NEW.reserve_price IS NOT NULL AND v_amount < NEW.reserve_price THEN
            RAISE EXCEPTION 'The winning bid does not reach the reserve price.';
        END IF;
    END IF;
    RETURN NEW;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER a_check_winning_bid
    BEFORE INSERT OR UPDATE ON auction
    FOR EACH ROW
    EXECUTE FUNCTION a_check_winning_bid();

-- BR06: an auction with bids cannot be deleted, edited or switched to draft.
-- end_date, status 'ended'/'stopped' and id_winning_bid stay writable because
-- they are changed by the system (anti-sniping, closing, moderation).
CREATE OR REPLACE FUNCTION restrict_auction_change() RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        IF EXISTS (SELECT 1 FROM bid WHERE id_auction = OLD.id) THEN
            RAISE EXCEPTION 'An auction with bids cannot be deleted.';
        END IF;
        RETURN OLD;
    END IF;

    IF EXISTS (SELECT 1 FROM bid WHERE id_auction = OLD.id) AND (
           NEW.title IS DISTINCT FROM OLD.title
        OR NEW.description IS DISTINCT FROM OLD.description
        OR NEW.start_date IS DISTINCT FROM OLD.start_date
        OR NEW.start_price IS DISTINCT FROM OLD.start_price
        OR NEW.min_increment IS DISTINCT FROM OLD.min_increment
        OR NEW.reserve_price IS DISTINCT FROM OLD.reserve_price
        OR NEW.buy_now_price IS DISTINCT FROM OLD.buy_now_price
        OR (NEW.status = 'draft' AND OLD.status <> 'draft')
    ) THEN
        RAISE EXCEPTION 'An auction with bids cannot be edited.';
    END IF;
    RETURN NEW;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER restrict_auction_change
    BEFORE UPDATE OR DELETE ON auction
    FOR EACH ROW
    EXECUTE FUNCTION restrict_auction_change();

-- BR08: a bid placed within the final 5% of the auction's current duration
-- (end_date - start_date), while the auction is active and has not ended,
-- extends end_date by 5, 4, 3, then 2 minutes for every later extension.
-- The 5% window includes previous extensions; extension_count is incremented.
CREATE OR REPLACE FUNCTION extend_auction()
RETURNS TRIGGER AS $$
BEGIN
    UPDATE auction 
    SET end_date = end_date + GREATEST(5 - extension_count, 2) * INTERVAL '1 minute', extension_count = extension_count + 1
    WHERE id = NEW.id_auction
        AND status = 'active'
        AND CURRENT_TIMESTAMP < end_date
        AND CURRENT_TIMESTAMP >= end_date - (end_date - start_date) * 0.05;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER extend_auction
    AFTER INSERT ON bid
    FOR EACH ROW
    EXECUTE FUNCTION extend_auction();

-- BR10: nobody can report their own auction.
CREATE OR REPLACE FUNCTION forbid_self_report() RETURNS TRIGGER AS $$
BEGIN
    IF EXISTS (SELECT 1 FROM auction WHERE id = NEW.id_auction AND id_owner = NEW.id_author) THEN
        RAISE EXCEPTION 'A user cannot report their own auction.';
    END IF;
    RETURN NEW;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER forbid_self_report
    BEFORE INSERT OR UPDATE ON report
    FOR EACH ROW
    EXECUTE FUNCTION forbid_self_report();

-- BR07: an active auto bid must be covered by the user's credit balance.
CREATE OR REPLACE FUNCTION check_auto_bid_balance() RETURNS TRIGGER AS $$
DECLARE
    v_balance NUMERIC(12,2);
BEGIN
    IF NEW.is_active THEN
        SELECT credit_balance INTO v_balance FROM authenticated_user WHERE id_user = NEW.id_user;
        IF v_balance < NEW.max_amount THEN
            RAISE EXCEPTION 'Insufficient credit balance to activate this auto bid.';
        END IF;
    END IF;
    RETURN NEW;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER check_auto_bid_balance
    BEFORE INSERT OR UPDATE ON auto_bid
    FOR EACH ROW
    EXECUTE FUNCTION check_auto_bid_balance();

-- Generalizations {disjoint, complete} (see A5): every supertype row must have
-- exactly one subtype row. The trigger arguments are the key column of the
-- table where the trigger is defined, followed by the 'subtype.key_column'
-- pairs. Constraint triggers are DEFERRED, so supertype and subtype rows can be
-- inserted in any order inside the same transaction.
CREATE OR REPLACE FUNCTION check_generalization() RETURNS TRIGGER AS $$
DECLARE
    v_key INTEGER;
    v_count INTEGER := 0;
    v_found BOOLEAN;
    v_parts TEXT[];
BEGIN
    v_key := (to_jsonb(NEW) ->> TG_ARGV[0])::INTEGER;
    FOR i IN 1 .. TG_NARGS - 1 LOOP
        v_parts := string_to_array(TG_ARGV[i], '.');
        EXECUTE format('SELECT EXISTS (SELECT 1 FROM %I WHERE %I = $1)', v_parts[1], v_parts[2])
            INTO v_found USING v_key;
        IF v_found THEN
            v_count := v_count + 1;
        END IF;
    END LOOP;
    IF v_count <> 1 THEN
        RAISE EXCEPTION 'Row % of % must belong to exactly one subtype.', v_key, TG_TABLE_NAME;
    END IF;
    RETURN NULL;
END $$
LANGUAGE plpgsql;

-- User -> AuthenticatedUser, Admin
CREATE CONSTRAINT TRIGGER user_generalization AFTER INSERT ON users
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id', 'authenticated_user.id_user', 'admin.id_user');
CREATE CONSTRAINT TRIGGER authenticated_user_generalization AFTER INSERT ON authenticated_user
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id_user', 'authenticated_user.id_user', 'admin.id_user');
CREATE CONSTRAINT TRIGGER admin_generalization AFTER INSERT ON admin
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id_user', 'authenticated_user.id_user', 'admin.id_user');

-- Notification -> BidNotification, AuctionNotification
CREATE CONSTRAINT TRIGGER notification_generalization AFTER INSERT ON notification
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id', 'bid_notification.id_notification', 'auction_notification.id_notification');
CREATE CONSTRAINT TRIGGER bid_notification_generalization AFTER INSERT ON bid_notification
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id_notification', 'bid_notification.id_notification', 'auction_notification.id_notification');
CREATE CONSTRAINT TRIGGER auction_notification_generalization AFTER INSERT ON auction_notification
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id_notification', 'bid_notification.id_notification', 'auction_notification.id_notification');

-- Transaction -> Payment, Withdrawal, Deposit
CREATE CONSTRAINT TRIGGER transaction_generalization AFTER INSERT ON transaction
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id', 'payment.id_transaction', 'withdrawal.id_transaction', 'deposit.id_transaction');
CREATE CONSTRAINT TRIGGER payment_generalization AFTER INSERT ON payment
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id_transaction', 'payment.id_transaction', 'withdrawal.id_transaction', 'deposit.id_transaction');
CREATE CONSTRAINT TRIGGER withdrawal_generalization AFTER INSERT ON withdrawal
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id_transaction', 'payment.id_transaction', 'withdrawal.id_transaction', 'deposit.id_transaction');
CREATE CONSTRAINT TRIGGER deposit_generalization AFTER INSERT ON deposit
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
    EXECUTE FUNCTION check_generalization('id_transaction', 'payment.id_transaction', 'withdrawal.id_transaction', 'deposit.id_transaction');

-- FINANCIAL TRIGGERS (BR07)
-- Process deposits, withdrawals, and payments to update the user's credit balance.
CREATE OR REPLACE FUNCTION process_financial_transaction() RETURNS TRIGGER AS $$
DECLARE
    v_amount NUMERIC(12,2);
    v_user INTEGER;
    v_balance NUMERIC(12,2);
BEGIN
    SELECT amount, id_user INTO v_amount, v_user 
    FROM transaction WHERE id = NEW.id_transaction;
    
    SELECT credit_balance INTO v_balance 
    FROM authenticated_user WHERE id_user = v_user;

    IF TG_TABLE_NAME = 'withdrawal' OR TG_TABLE_NAME = 'payment' THEN
        IF v_balance < v_amount THEN
            RAISE EXCEPTION 'Insufficient funds to complete the transaction (BR07).';
        END IF;
        UPDATE authenticated_user 
        SET credit_balance = credit_balance - v_amount 
        WHERE id_user = v_user;
    ELSIF TG_TABLE_NAME = 'deposit' THEN
        UPDATE authenticated_user 
        SET credit_balance = credit_balance + v_amount 
        WHERE id_user = v_user;
    END IF;
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER process_withdrawal_trigger
    AFTER INSERT ON withdrawal
    FOR EACH ROW EXECUTE FUNCTION process_financial_transaction();

CREATE TRIGGER process_payment_trigger
    AFTER INSERT ON payment
    FOR EACH ROW EXECUTE FUNCTION process_financial_transaction();

CREATE TRIGGER process_deposit_trigger
    AFTER INSERT ON deposit
    FOR EACH ROW EXECUTE FUNCTION process_financial_transaction();

-- NOTIFICATION TRIGGERS
-- Automatically notify the auction owner when a new bid is placed.
CREATE OR REPLACE FUNCTION notify_new_bid() RETURNS TRIGGER AS $$
DECLARE
    v_owner INTEGER;
    v_notif_id INTEGER;
BEGIN
    SELECT id_owner INTO v_owner FROM auction WHERE id = NEW.id_auction;
    
    IF v_owner = NEW.id_bidder THEN
        RETURN NEW;
    END IF;

    INSERT INTO notification (message, creation_date, is_read, type, id_user)
    VALUES ('A new bid has been placed on your auction.', CURRENT_TIMESTAMP, FALSE, 'newBid', v_owner)
    RETURNING id INTO v_notif_id;
    
    INSERT INTO bid_notification (id_notification, id_bid)
    VALUES (v_notif_id, NEW.id);
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_notify_new_bid
    AFTER INSERT ON bid
    FOR EACH ROW EXECUTE FUNCTION notify_new_bid();

-- Notify the owner and bidders whenever an active auction is closed.
CREATE OR REPLACE FUNCTION notify_auction_ended() RETURNS TRIGGER AS $$
BEGIN
    WITH recipients AS (
        SELECT
            NEW.id_owner AS id_user,
            format('Your auction %s has ended.', NEW.title) AS message,
            'auctionEnded'::NotificationType AS type
        UNION ALL
        SELECT
            participants.id_user,
            CASE
                WHEN participants.id_user = winner.id_bidder
                    THEN format('You won the auction %s.', NEW.title)
                ELSE format('The auction %s has ended.', NEW.title)
            END,
            CASE
                WHEN participants.id_user = winner.id_bidder
                    THEN 'auctionWon'::NotificationType
                ELSE 'auctionEnded'::NotificationType
            END
        FROM (
            SELECT DISTINCT id_bidder AS id_user
            FROM bid
            WHERE id_auction = NEW.id AND id_bidder IS NOT NULL
        ) AS participants
        LEFT JOIN bid AS winner ON winner.id = NEW.id_winning_bid
    ),
    created_notifications AS (
        INSERT INTO notification (message, creation_date, is_read, type, id_user)
        SELECT message, CURRENT_TIMESTAMP, FALSE, type, id_user
        FROM recipients
        RETURNING id
    )
    INSERT INTO auction_notification (id_notification, id_auction)
    SELECT id, NEW.id
    FROM created_notifications;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_notify_auction_ended
    AFTER UPDATE OF status ON auction
    FOR EACH ROW
    WHEN (OLD.status = 'active' AND NEW.status = 'ended')
    EXECUTE FUNCTION notify_auction_ended();

-- Notify the owner and every bidder when an administrator stops an active auction.
CREATE OR REPLACE FUNCTION notify_auction_stopped() RETURNS TRIGGER AS $$
BEGIN
    WITH recipients AS (
        SELECT
            NEW.id_owner AS id_user,
            format('Your auction %s has been stopped.', NEW.title) AS message
        UNION ALL
        SELECT
            participants.id_user,
            format('The auction %s has been stopped.', NEW.title)
        FROM (
            SELECT DISTINCT id_bidder AS id_user
            FROM bid
            WHERE id_auction = NEW.id
                AND id_bidder IS NOT NULL
                AND id_bidder <> NEW.id_owner
        ) AS participants
    ),
    created_notifications AS (
        INSERT INTO notification (message, creation_date, is_read, type, id_user)
        SELECT message, CURRENT_TIMESTAMP, FALSE, 'auctionStopped'::NotificationType, id_user
        FROM recipients
        RETURNING id
    )
    INSERT INTO auction_notification (id_notification, id_auction)
    SELECT id, NEW.id
    FROM created_notifications;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_notify_auction_stopped
    AFTER UPDATE OF status ON auction
    FOR EACH ROW
    WHEN (OLD.status = 'active' AND NEW.status = 'stopped')
    EXECUTE FUNCTION notify_auction_stopped();
