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
CREATE TYPE AdminPermission AS ENUM ('manageUsers', 'manageAuctions', 'manageAdmins');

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
    credit_balance MoneyValue NOT NULL DEFAULT 0 CHECK (credit_balance >= 0),
    reserved_balance MoneyValue NOT NULL DEFAULT 0,
    CHECK (reserved_balance >= 0 AND reserved_balance <= credit_balance)
);

CREATE TABLE admin (
    id_user INTEGER PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE
);

-- US25 / FR.041: permissions granted to each administrator account.
CREATE TABLE admin_permission (
    id_admin INTEGER NOT NULL REFERENCES admin (id_user) ON DELETE CASCADE,
    permission AdminPermission NOT NULL,
    PRIMARY KEY (id_admin, permission)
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
    CHECK (buy_now_price IS NULL OR buy_now_price > start_price),
    CHECK (buy_now_price IS NULL OR reserve_price IS NULL OR buy_now_price >= reserve_price)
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
    id_bidder INTEGER REFERENCES authenticated_user (id_user),
    is_buy_now BOOLEAN NOT NULL DEFAULT FALSE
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
    -- TRAN08: deleting a reported auction keeps its reports for the admins (NULL = auction deleted)
    id_auction INTEGER REFERENCES auction (id) ON DELETE SET NULL,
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
-- increment and be covered by available credit. The current leader cannot bid again.
CREATE OR REPLACE FUNCTION b_check_bid() RETURNS TRIGGER AS $$
DECLARE
    v_auction auction%ROWTYPE;
    v_highest NUMERIC(12,2);
    v_leader INTEGER;
    v_is_buy_now BOOLEAN;
    v_reservation NUMERIC(12,2);
BEGIN
    SELECT * INTO v_auction FROM auction WHERE id = NEW.id_auction FOR UPDATE;

    IF v_auction.status <> 'active' OR CURRENT_TIMESTAMP >= v_auction.end_date THEN
        RAISE EXCEPTION 'Bids can only be placed on active auctions that have not ended.';
    END IF;

    v_is_buy_now := NEW.is_buy_now;

    IF v_is_buy_now THEN
        IF v_auction.buy_now_price IS NULL OR NEW.amount <> v_auction.buy_now_price THEN
            RAISE EXCEPTION 'The bid must match the Buy Now price.';
        END IF;
        IF v_auction.reserve_price IS NOT NULL AND NEW.amount < v_auction.reserve_price THEN
            RAISE EXCEPTION 'The Buy Now price must meet the reserve price.';
        END IF;
    ELSIF v_auction.buy_now_price IS NOT NULL AND NEW.amount >= v_auction.buy_now_price THEN
        RAISE EXCEPTION 'Use Buy Now to purchase at the listed price.';
    END IF;

    SELECT b.amount, b.id_bidder INTO v_highest, v_leader
    FROM bid AS b
    WHERE b.id_auction = NEW.id_auction
    ORDER BY b.amount DESC
    LIMIT 1;

    IF v_leader = NEW.id_bidder AND NOT v_is_buy_now THEN
        RAISE EXCEPTION 'You are already the highest bidder.';
    END IF;

    IF v_is_buy_now THEN
        IF v_highest IS NOT NULL AND NEW.amount <= v_highest THEN
            RAISE EXCEPTION 'Bidding has already reached the Buy Now price.';
        END IF;
    ELSE
        IF v_highest IS NULL THEN
            IF NEW.amount < v_auction.start_price THEN
                RAISE EXCEPTION 'The first bid must be at least the start price.';
            END IF;
        ELSIF NEW.amount < v_highest + v_auction.min_increment THEN
            RAISE EXCEPTION 'A bid must exceed the highest bid by at least the minimum increment.';
        END IF;
    END IF;

    -- Lock both accounts in ID order when the reservation moves between bidders.
    PERFORM au.id_user FROM authenticated_user AS au
    WHERE au.id_user IN (NEW.id_bidder, v_leader)
    ORDER BY au.id_user
    FOR NO KEY UPDATE;

    IF NEW.id_bidder IS NULL THEN
        RAISE EXCEPTION 'A new bid must have a bidder.';
    END IF;

    v_reservation := NEW.amount;
    IF v_is_buy_now AND v_leader = NEW.id_bidder THEN
        v_reservation := NEW.amount - v_highest;
    END IF;

    UPDATE authenticated_user
    SET reserved_balance = reserved_balance + v_reservation
    WHERE id_user = NEW.id_bidder AND credit_balance - reserved_balance >= v_reservation;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Insufficient available credit balance to place this bid.';
    END IF;

    IF v_leader IS NOT NULL AND v_leader <> NEW.id_bidder THEN
        UPDATE authenticated_user
        SET reserved_balance = reserved_balance - v_highest
        WHERE id_user = v_leader;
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
    IF TG_OP = 'UPDATE' THEN
        IF OLD.status = 'active' AND NEW.status = 'ended' THEN
            -- The auction row is locked; choose the winner from the latest bids.
            SELECT b.id INTO NEW.id_winning_bid
            FROM bid AS b
            WHERE b.id_auction = NEW.id
              AND (NEW.reserve_price IS NULL OR b.amount >= NEW.reserve_price)
            ORDER BY b.amount DESC
            LIMIT 1;
        ELSIF OLD.status IN ('ended', 'stopped')
            AND (NEW.status <> OLD.status OR NEW.id_winning_bid IS DISTINCT FROM OLD.id_winning_bid)
            AND EXISTS (SELECT 1 FROM bid WHERE id_auction = OLD.id) THEN
            RAISE EXCEPTION 'A closed auction with bids cannot be reopened or have its winner changed.';
        END IF;
    END IF;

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

CREATE OR REPLACE FUNCTION release_closed_auction_credit() RETURNS TRIGGER AS $$
DECLARE
    v_leader INTEGER;
    v_amount NUMERIC(12,2);
BEGIN
    SELECT b.id_bidder, b.amount INTO v_leader, v_amount
    FROM bid AS b
    WHERE b.id_auction = NEW.id
    ORDER BY b.amount DESC
    LIMIT 1;

    UPDATE authenticated_user
    SET reserved_balance = reserved_balance - v_amount
    WHERE id_user = v_leader;
    RETURN NULL;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER release_closed_auction_credit
    AFTER UPDATE ON auction
    FOR EACH ROW
    WHEN (OLD.status = 'active' AND NEW.status IN ('ended', 'stopped') AND NEW.id_winning_bid IS NULL)
    EXECUTE FUNCTION release_closed_auction_credit();

CREATE OR REPLACE FUNCTION settle_closed_auction_payment() RETURNS TRIGGER AS $$
DECLARE
    v_user INTEGER;
    v_amount NUMERIC(12,2);
    v_transaction INTEGER;
BEGIN
    SELECT id_bidder, amount INTO v_user, v_amount
    FROM bid
    WHERE id = NEW.id_winning_bid;

    INSERT INTO transaction (amount, id_user)
    VALUES (v_amount, v_user)
    RETURNING id INTO v_transaction;

    INSERT INTO payment (id_transaction, id_auction)
    VALUES (v_transaction, NEW.id);

    RETURN NULL;
END $$
LANGUAGE plpgsql;

CREATE TRIGGER settle_closed_auction_payment
    AFTER UPDATE ON auction
    FOR EACH ROW
    WHEN (OLD.status = 'active' AND NEW.status = 'ended' AND NEW.id_winning_bid IS NOT NULL)
    EXECUTE FUNCTION settle_closed_auction_payment();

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

-- BR08 (BR.104): a bid placed in the last 15 minutes of an active auction
-- that has not ended extends end_date by 30 minutes; extension_count is incremented.
CREATE OR REPLACE FUNCTION extend_auction()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.is_buy_now THEN
        RETURN NULL;
    END IF;

    UPDATE auction
    SET end_date = end_date + INTERVAL '30 minutes', extension_count = extension_count + 1
    WHERE id = NEW.id_auction
        AND status = 'active'
        AND CURRENT_TIMESTAMP < end_date
        AND CURRENT_TIMESTAMP >= end_date - INTERVAL '15 minutes';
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
        SELECT credit_balance - reserved_balance INTO v_balance FROM authenticated_user WHERE id_user = NEW.id_user;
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
BEGIN
    SELECT amount, id_user INTO v_amount, v_user 
    FROM transaction WHERE id = NEW.id_transaction;
    
    IF TG_TABLE_NAME = 'withdrawal' THEN
        UPDATE authenticated_user
        SET credit_balance = credit_balance - v_amount
        WHERE id_user = v_user AND credit_balance - reserved_balance >= v_amount;
        IF NOT FOUND THEN
            RAISE EXCEPTION 'Insufficient available funds to complete the withdrawal (BR07).';
        END IF;
    ELSIF TG_TABLE_NAME = 'payment' THEN
        IF NOT EXISTS (
            SELECT 1 FROM auction AS a
            JOIN bid AS b ON b.id = a.id_winning_bid
            WHERE a.id = NEW.id_auction AND a.status = 'ended'
              AND b.id_bidder = v_user AND b.amount = v_amount
        ) THEN
            RAISE EXCEPTION 'Payment must match the winning bidder and amount.';
        END IF;
        UPDATE authenticated_user
        SET credit_balance = credit_balance - v_amount,
            reserved_balance = reserved_balance - v_amount
        WHERE id_user = v_user AND reserved_balance >= v_amount;
        IF NOT FOUND THEN
            RAISE EXCEPTION 'The winning bid has no funds reserved for payment.';
        END IF;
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

-- US45: record a deposit; the existing trigger updates the balance.
CREATE OR REPLACE FUNCTION make_deposit(p_amount NUMERIC, p_user_id INTEGER)
RETURNS VOID AS $$
    WITH new_transaction AS (
        INSERT INTO "transaction" (amount, id_user)
        VALUES (p_amount, p_user_id)
        RETURNING id
    )
    INSERT INTO deposit (id_transaction)
    SELECT id FROM new_transaction;
$$ LANGUAGE sql;

-- US64: the bid flag identifies Buy Now to the bid trigger; closing the auction
-- creates its payment and debits the reserved credit.
CREATE OR REPLACE FUNCTION buy_now(p_auction INTEGER, p_user INTEGER)
RETURNS INTEGER AS $$
DECLARE
    v_auction auction%ROWTYPE;
    v_highest NUMERIC(12,2);
    v_bid INTEGER;
BEGIN
    SELECT * INTO v_auction
    FROM auction
    WHERE id = p_auction
    FOR UPDATE;

    IF NOT FOUND OR v_auction.status <> 'active' OR CURRENT_TIMESTAMP >= v_auction.end_date THEN
        RAISE EXCEPTION 'This auction is no longer available for Buy Now.';
    END IF;
    IF v_auction.buy_now_price IS NULL THEN
        RAISE EXCEPTION 'Buy Now is not available for this auction.';
    END IF;
    IF v_auction.reserve_price IS NOT NULL AND v_auction.buy_now_price < v_auction.reserve_price THEN
        RAISE EXCEPTION 'The Buy Now price must meet the reserve price.';
    END IF;

    SELECT amount INTO v_highest
    FROM bid
    WHERE id_auction = p_auction
    ORDER BY amount DESC
    LIMIT 1;
    IF v_highest IS NOT NULL AND v_highest >= v_auction.buy_now_price THEN
        RAISE EXCEPTION 'Bidding has already reached the Buy Now price.';
    END IF;
    IF p_user = v_auction.id_owner THEN
        RAISE EXCEPTION 'The auction owner cannot buy their own auction.';
    END IF;

    INSERT INTO bid (amount, id_auction, id_bidder, is_buy_now)
    VALUES (v_auction.buy_now_price, p_auction, p_user, TRUE)
    RETURNING id INTO v_bid;

    UPDATE auction
    SET status = 'ended'
    WHERE id = p_auction;

    RETURN v_bid;
END;
$$ LANGUAGE plpgsql;

-- NOTIFICATION TRIGGERS
-- BR13 (US63): a new notification inherits the snooze its user set on that notification type,
-- so a snoozed type stays hidden until snoozed_until passes, including the notifications that arrive meanwhile.
CREATE OR REPLACE FUNCTION inherit_notification_snooze()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.snoozed_until IS NULL THEN
        SELECT max(snoozed_until) INTO NEW.snoozed_until
        FROM notification
        WHERE id_user = NEW.id_user
            AND type = NEW.type
            AND snoozed_until > CURRENT_TIMESTAMP;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER inherit_notification_snooze
    BEFORE INSERT ON notification
    FOR EACH ROW
    EXECUTE FUNCTION inherit_notification_snooze();

-- Notify the auction owner and the other bidders when a new bid is placed.
CREATE OR REPLACE FUNCTION notification_recipients(p_auction INTEGER, p_exclude_user INTEGER DEFAULT NULL)
RETURNS TABLE (id_user INTEGER) AS $$
    SELECT r.id_user
    FROM (
        SELECT auction.id_owner AS id_user
        FROM auction
        WHERE auction.id = p_auction
        UNION
        SELECT bid.id_bidder AS id_user
        FROM bid
        WHERE bid.id_auction = p_auction
          AND bid.id_bidder IS NOT NULL
    ) AS r
    JOIN users ON users.id = r.id_user
    WHERE users.is_blocked = FALSE
      AND (p_exclude_user IS NULL OR r.id_user <> p_exclude_user);
$$ LANGUAGE sql;

CREATE OR REPLACE FUNCTION notify_new_bid() RETURNS TRIGGER AS $$
DECLARE
    v_owner INTEGER;
    v_title TEXT;
BEGIN
    SELECT id_owner, title INTO v_owner, v_title FROM auction WHERE id = NEW.id_auction;

    IF v_owner = NEW.id_bidder THEN
        RETURN NEW;
    END IF;

    WITH created_notifications AS (
        INSERT INTO notification (message, creation_date, is_read, type, id_user)
        SELECT format('A new bid has been placed on the auction "%s".', v_title), CURRENT_TIMESTAMP, FALSE, 'newBid'::NotificationType, id_user
        FROM notification_recipients(NEW.id_auction, NEW.id_bidder)
        RETURNING id
    )
    INSERT INTO bid_notification (id_notification, id_bid)
    SELECT id, NEW.id
    FROM created_notifications;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_notify_new_bid
    AFTER INSERT ON bid
    FOR EACH ROW EXECUTE FUNCTION notify_new_bid();

-- Notify the owner and bidders whenever an active auction ends or is stopped.
CREATE OR REPLACE FUNCTION notify_auction_status_change() RETURNS TRIGGER AS $$
BEGIN
    WITH active_recipients AS (
        SELECT
            recipients.id_user,
            CASE
                WHEN NEW.status = 'stopped'
                    THEN 'An auction you own or participate in was stopped by an administrator.'
                WHEN recipients.id_user = winner.id_bidder
                    THEN format('You won the auction %s.', NEW.title)
                WHEN recipients.id_user = NEW.id_owner
                    THEN format('Your auction %s has ended.', NEW.title)
                ELSE format('The auction %s has ended.', NEW.title)
            END AS message,
            CASE
                WHEN NEW.status = 'stopped' THEN 'auctionStopped'::NotificationType
                WHEN recipients.id_user = winner.id_bidder
                    THEN 'auctionWon'::NotificationType
                ELSE 'auctionEnded'::NotificationType
            END AS type
        FROM notification_recipients(NEW.id, NULL) AS recipients
        LEFT JOIN bid AS winner ON winner.id = NEW.id_winning_bid
    ),
    created_notifications AS (
        INSERT INTO notification (message, creation_date, is_read, type, id_user)
        SELECT message, CURRENT_TIMESTAMP, FALSE, type, id_user
        FROM active_recipients
        RETURNING id
    )
    INSERT INTO auction_notification (id_notification, id_auction)
    SELECT id, NEW.id
    FROM created_notifications;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_notify_auction_status_change
    AFTER UPDATE OF status ON auction
    FOR EACH ROW
    WHEN (OLD.status = 'active' AND NEW.status IN ('ended', 'stopped'))
    EXECUTE FUNCTION notify_auction_status_change();

-- US51 / TRAN08: tell the followers of an auction that its owner deleted it.
-- Runs before the delete so it can read follow_auction; the FK then sets auction_notification.id_auction to NULL.
CREATE OR REPLACE FUNCTION notify_followed_deleted() RETURNS TRIGGER AS $$
BEGIN
    WITH created_notifications AS (
        INSERT INTO notification (message, creation_date, is_read, type, id_user)
        SELECT format('The auction %s you follow was deleted.', OLD.title), CURRENT_TIMESTAMP, FALSE,
               'followedDeleted'::NotificationType, follow_auction.id_user
        FROM follow_auction
        JOIN users ON users.id = follow_auction.id_user
        WHERE follow_auction.id_auction = OLD.id
          AND users.is_blocked = FALSE
        RETURNING id
    )
    INSERT INTO auction_notification (id_notification, id_auction)
    SELECT id, OLD.id
    FROM created_notifications;

    RETURN OLD;
END;
$$ LANGUAGE plpgsql;

-- Named after restrict_auction_change so that one refuses auctions with bids first (BR06).
CREATE TRIGGER trigger_notify_followed_deleted
    BEFORE DELETE ON auction
    FOR EACH ROW EXECUTE FUNCTION notify_followed_deleted();

-- US49: notify the owner and bidders of an auction that ends soon, once each.
-- Nothing changes in the database as the end gets close, so the scheduler calls this instead of a trigger.
CREATE OR REPLACE FUNCTION notify_auction_ending(p_auction INTEGER)
RETURNS TABLE (id_user INTEGER) AS $$
    WITH created_notifications AS (
        INSERT INTO notification (message, creation_date, is_read, type, id_user)
        SELECT format(CASE WHEN recipients.id_user = auction.id_owner
                           THEN 'Your auction %s is ending soon.'
                           ELSE 'The auction %s is ending soon.' END, auction.title),
               CURRENT_TIMESTAMP, FALSE, 'auctionEnding'::NotificationType, recipients.id_user
        FROM notification_recipients(p_auction) AS recipients
        JOIN auction ON auction.id = p_auction
        WHERE NOT EXISTS (
            SELECT 1
            FROM notification
            JOIN auction_notification ON auction_notification.id_notification = notification.id
            WHERE notification.id_user = recipients.id_user
              AND notification.type = 'auctionEnding'
              AND auction_notification.id_auction = p_auction
        )
        RETURNING notification.id, notification.id_user
    ),
    linked_notifications AS (
        INSERT INTO auction_notification (id_notification, id_auction)
        SELECT id, p_auction
        FROM created_notifications
    )
    SELECT created_notifications.id_user
    FROM created_notifications;
$$ LANGUAGE sql;
