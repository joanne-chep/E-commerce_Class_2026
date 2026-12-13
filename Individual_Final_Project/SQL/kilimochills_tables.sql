-- KilimoChills Solution - database tables
-- ---------------------------------------------------------------------
-- Lives in the SAME database as lab assignments. Every table name
-- starts with "kc_", so the lab tables (customer,
-- products, categories, brands, cart, orders, orderdetails) are never
-- touched.
-- Some tables may no longer be in use as I made changes through out the project

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS kc_payments;
DROP TABLE IF EXISTS kc_orders;            
DROP TABLE IF EXISTS kc_bookings;
DROP TABLE IF EXISTS kc_units;
DROP TABLE IF EXISTS kc_applications;
DROP TABLE IF EXISTS kc_packages;
DROP TABLE IF EXISTS kc_contact_messages;  -- replaced by kc_enquiries
DROP TABLE IF EXISTS kc_enquiries;
DROP TABLE IF EXISTS kc_email_log;
DROP TABLE IF EXISTS kc_site_content;
DROP TABLE IF EXISTS kc_settings;
DROP TABLE IF EXISTS kc_login_attempts;
DROP TABLE IF EXISTS kc_application_documents;
DROP TABLE IF EXISTS kc_customer;
DROP TABLE IF EXISTS kc_markets;
DROP TABLE IF EXISTS kc_cities;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- kc_cities and kc_markets - where KilimoChills operates (Kenya only)
-- Other tables point to these by ID instead of repeating names as text
-- ---------------------------------------------------------------------
CREATE TABLE kc_cities (
    city_id    INT(11)     NOT NULL AUTO_INCREMENT,
    city_name  VARCHAR(50) NOT NULL,
    sort_order INT(11)     NOT NULL DEFAULT 0,
    is_active  TINYINT(1)  NOT NULL DEFAULT 1,
    PRIMARY KEY (city_id),
    UNIQUE KEY uq_kc_city_name (city_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kc_markets (
    market_id   INT(11)      NOT NULL AUTO_INCREMENT,
    city_id     INT(11)      NOT NULL,
    market_name VARCHAR(100) NOT NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (market_id),
    UNIQUE KEY uq_kc_market_city_name (city_id, market_name),
    CONSTRAINT fk_kc_market_city FOREIGN KEY (city_id) REFERENCES kc_cities (city_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_customer - everyone with an account
-- user_role:    1 = administrator, 2 = customer, 3 = site manager
-- account_type: franchisee, vendor or both (what the customer signed up for)
-- customer_contact is stored as 2547XXXXXXXX (the format M-Pesa uses)
-- ---------------------------------------------------------------------
CREATE TABLE kc_customer (
    customer_id      INT(11)      NOT NULL AUTO_INCREMENT,
    customer_name    VARCHAR(100) NOT NULL,
    customer_email   VARCHAR(100) NOT NULL,
    customer_pass    VARCHAR(255) NOT NULL,
    customer_contact VARCHAR(20)  NOT NULL,
    city_id          INT(11)      NULL,
    market_id        INT(11)      NULL,
    account_type     VARCHAR(20)  NOT NULL DEFAULT 'franchisee',
    user_role        INT(11)      NOT NULL DEFAULT 2,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (customer_id),
    UNIQUE KEY uq_kc_customer_email (customer_email),
    KEY idx_kc_customer_city (city_id),
    KEY idx_kc_customer_market (market_id),
    CONSTRAINT fk_kc_customer_city FOREIGN KEY (city_id) REFERENCES kc_cities (city_id) ON DELETE SET NULL,
    CONSTRAINT fk_kc_customer_market FOREIGN KEY (market_id) REFERENCES kc_markets (market_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_packages - franchise packages
-- package_price   = onboarding fee, paid online after approval
-- unit_cost       = cost of the cold storage unit (shown, settled separately)
-- royalty_percent = royalty on franchise revenue
-- ---------------------------------------------------------------------
CREATE TABLE kc_packages (
    package_id           INT(11)       NOT NULL AUTO_INCREMENT,
    package_title        VARCHAR(100)  NOT NULL,
    package_tier         VARCHAR(30)   NOT NULL,
    package_price        DECIMAL(12,2) NOT NULL,
    unit_cost            DECIMAL(12,2) NOT NULL DEFAULT 0,
    royalty_percent      DECIMAL(5,2)  NOT NULL DEFAULT 0,
    package_capacity     VARCHAR(150)  NOT NULL,
    package_desc         TEXT          NOT NULL,
    package_benefits     TEXT          DEFAULT NULL,
    package_requirements TEXT          DEFAULT NULL,
    package_training     VARCHAR(255)  DEFAULT NULL,
    package_support      VARCHAR(255)  DEFAULT NULL,
    package_image        VARCHAR(255)  DEFAULT NULL,
    package_keywords     VARCHAR(255)  DEFAULT NULL,
    is_active            TINYINT(1)    NOT NULL DEFAULT 1,
    created_at           TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (package_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_applications - franchise applications (application first,
-- payment only after approval)
-- ---------------------------------------------------------------------
CREATE TABLE kc_applications (
    application_id     INT(11)      NOT NULL AUTO_INCREMENT,
    customer_id        INT(11)      NOT NULL,
    package_id         INT(11)      NOT NULL,
    city_id            INT(11)      NULL,
    market_id          INT(11)      NULL,
    business_name      VARCHAR(150) NOT NULL,
    business_type      VARCHAR(100) NOT NULL,
    site_details       VARCHAR(255) NULL,
    years_experience   INT(11)      NOT NULL DEFAULT 0,
    funding_plan       VARCHAR(100) NOT NULL DEFAULT '',
    applicant_message  TEXT         DEFAULT NULL,
    app_status         ENUM('pending','info_requested','approved','rejected','paid') NOT NULL DEFAULT 'pending',
    admin_note         TEXT         DEFAULT NULL,
    submitted_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at        DATETIME     DEFAULT NULL,
    PRIMARY KEY (application_id),
    KEY idx_kc_app_customer (customer_id),
    KEY idx_kc_app_city (city_id),
    KEY idx_kc_app_market (market_id),
    CONSTRAINT fk_kc_app_city FOREIGN KEY (city_id) REFERENCES kc_cities (city_id) ON DELETE SET NULL,
    CONSTRAINT fk_kc_app_market FOREIGN KEY (market_id) REFERENCES kc_markets (market_id) ON DELETE SET NULL,
    CONSTRAINT fk_kc_app_customer FOREIGN KEY (customer_id) REFERENCES kc_customer (customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_kc_app_package FOREIGN KEY (package_id) REFERENCES kc_packages (package_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_units - solar-powered cold storage units deployed in markets
-- ---------------------------------------------------------------------
CREATE TABLE kc_units (
    unit_id             INT(11)       NOT NULL AUTO_INCREMENT,
    unit_name           VARCHAR(100)  NOT NULL,
    market_id           INT(11)       NOT NULL,
    location_note       VARCHAR(150)  NULL,
    capacity_crates     INT(11)       NOT NULL,
    price_per_crate_day DECIMAL(10,2) NOT NULL,
    unit_status         ENUM('active','maintenance','planned','retired') NOT NULL DEFAULT 'active',
    launched_on         DATE          DEFAULT NULL,
    created_at          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (unit_id),
    KEY idx_kc_unit_market (market_id),
    UNIQUE KEY uq_kc_unit_market_name (market_id, unit_name),
    CONSTRAINT fk_kc_unit_market FOREIGN KEY (market_id) REFERENCES kc_markets (market_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_bookings - vendor storage requests / bookings
-- ---------------------------------------------------------------------
CREATE TABLE kc_bookings (
    booking_id       INT(11)       NOT NULL AUTO_INCREMENT,
    customer_id      INT(11)       NOT NULL,
    unit_id          INT(11)       DEFAULT NULL,
    market_id        INT(11)       DEFAULT NULL,
    produce_type     VARCHAR(100)  NOT NULL,
    crates           INT(11)       NOT NULL,
    start_date       DATE          NOT NULL,
    days             INT(11)       NOT NULL,
    total_amount     DECIMAL(12,2) NOT NULL DEFAULT 0,
    booking_status   ENUM('requested','confirmed','paid','completed','declined','cancelled') NOT NULL DEFAULT 'requested',
    vendor_note      TEXT          DEFAULT NULL,
    staff_note       TEXT          DEFAULT NULL,
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME      DEFAULT NULL,
    PRIMARY KEY (booking_id),
    KEY idx_kc_booking_customer (customer_id),
    KEY idx_kc_booking_unit (unit_id),
    KEY idx_kc_booking_market (market_id),
    CONSTRAINT fk_kc_booking_market FOREIGN KEY (market_id) REFERENCES kc_markets (market_id) ON DELETE SET NULL,
    CONSTRAINT fk_kc_booking_customer FOREIGN KEY (customer_id) REFERENCES kc_customer (customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_kc_booking_unit FOREIGN KEY (unit_id) REFERENCES kc_units (unit_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_payments - every Paystack payment (M-Pesa or card)
-- A "pending" row is created before the customer goes to Paystack, it
-- becomes "completed" once Paystack confirms the payment.
-- ---------------------------------------------------------------------
CREATE TABLE kc_payments (
    pay_id             INT(11)       NOT NULL AUTO_INCREMENT,
    customer_id        INT(11)       NOT NULL,
    payment_for        ENUM('franchise','storage') NOT NULL,
    application_id     INT(11)       DEFAULT NULL,
    booking_id         INT(11)       DEFAULT NULL,
    amount             DECIMAL(12,2) NOT NULL,
    currency           VARCHAR(5)    NOT NULL,
    merchant_reference VARCHAR(50)   NOT NULL,
    order_tracking_id  VARCHAR(100)  DEFAULT NULL,
    payment_method     VARCHAR(30)   DEFAULT NULL,
    payment_account    VARCHAR(50)   DEFAULT NULL,
    confirmation_code  VARCHAR(100)  DEFAULT NULL,
    pay_status         ENUM('pending','completed','failed','invalid','reversed') NOT NULL DEFAULT 'pending',
    created_at         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at            DATETIME      DEFAULT NULL,
    PRIMARY KEY (pay_id),
    UNIQUE KEY uq_kc_payment_reference (merchant_reference),
    KEY idx_kc_payment_tracking (order_tracking_id),
    KEY idx_kc_payment_customer (customer_id),
    CONSTRAINT fk_kc_payment_customer FOREIGN KEY (customer_id) REFERENCES kc_customer (customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_kc_payment_application FOREIGN KEY (application_id) REFERENCES kc_applications (application_id) ON DELETE SET NULL,
    CONSTRAINT fk_kc_payment_booking FOREIGN KEY (booking_id) REFERENCES kc_bookings (booking_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_enquiries - Contact Us messages and investor / partner enquiries
-- enquiry_type - general, investor, ngo, county, development_partner, other
-- ---------------------------------------------------------------------
CREATE TABLE kc_enquiries (
    enquiry_id    INT(11)      NOT NULL AUTO_INCREMENT,
    enquiry_type  VARCHAR(30)  NOT NULL DEFAULT 'general',
    organisation  VARCHAR(150) DEFAULT NULL,
    sender_name   VARCHAR(100) NOT NULL,
    sender_email  VARCHAR(100) NOT NULL,
    sender_phone  VARCHAR(20)  DEFAULT NULL,
    subject       VARCHAR(150) NOT NULL,
    message_body  TEXT         NOT NULL,
    is_read       TINYINT(1)   NOT NULL DEFAULT 0,
    sent_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (enquiry_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_email_log - copy of every automatic email (sent or not)
-- ---------------------------------------------------------------------
CREATE TABLE kc_email_log (
    email_id    INT(11)      NOT NULL AUTO_INCREMENT,
    recipient   VARCHAR(255) NOT NULL,
    subject     VARCHAR(200) NOT NULL,
    body        TEXT         NOT NULL,
    send_status VARCHAR(20)  NOT NULL,
    error_text  VARCHAR(255) DEFAULT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (email_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_site_content - editable website text and numbers
-- ---------------------------------------------------------------------
CREATE TABLE kc_site_content (
    content_key   VARCHAR(50)  NOT NULL,
    content_group VARCHAR(30)  NOT NULL DEFAULT 'General',
    content_label VARCHAR(150) NOT NULL,
    content_value TEXT         NOT NULL,
    sort_order    INT(11)      NOT NULL DEFAULT 0,
    updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (content_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kc_settings - technical values the site saves for itself
-- ---------------------------------------------------------------------
CREATE TABLE kc_settings (
    setting_key   VARCHAR(50)  NOT NULL,
    setting_value VARCHAR(255) NOT NULL,
    updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- security, due diligence, M-Pesa and indexes

-- wrong passwords, used to lock an email after 5 tries in 15 minutes
CREATE TABLE IF NOT EXISTS kc_login_attempts (
    attempt_id   INT(11)      NOT NULL AUTO_INCREMENT,
    email        VARCHAR(100) NOT NULL,
    ip_address   VARCHAR(45)  NOT NULL DEFAULT '',
    attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (attempt_id),
    KEY idx_kc_login_email_time (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- when the customer ticked "I agree" to the Terms and Privacy Policy
ALTER TABLE kc_customer ADD COLUMN terms_accepted_at DATETIME NULL AFTER user_role;

-- franchise application due diligence
ALTER TABLE kc_applications
    ADD COLUMN national_id     VARCHAR(8)   NULL AFTER applicant_message,
    ADD COLUMN kra_pin         VARCHAR(11)  NULL AFTER national_id,
    ADD COLUMN business_reg_no VARCHAR(30)  NULL AFTER kra_pin,
    ADD COLUMN site_ownership  VARCHAR(20)  NULL AFTER business_reg_no,
    ADD COLUMN referee_1_name  VARCHAR(100) NULL AFTER site_ownership,
    ADD COLUMN referee_1_phone VARCHAR(20)  NULL AFTER referee_1_name,
    ADD COLUMN referee_2_name  VARCHAR(100) NULL AFTER referee_1_phone,
    ADD COLUMN referee_2_phone VARCHAR(20)  NULL AFTER referee_2_name,
    ADD COLUMN declaration_at  DATETIME     NULL AFTER referee_2_phone,
    ADD COLUMN dd_id_checked         TINYINT(1) NOT NULL DEFAULT 0 AFTER admin_note,
    ADD COLUMN dd_kra_checked        TINYINT(1) NOT NULL DEFAULT 0 AFTER dd_id_checked,
    ADD COLUMN dd_funds_checked      TINYINT(1) NOT NULL DEFAULT 0 AFTER dd_kra_checked,
    ADD COLUMN dd_site_checked       TINYINT(1) NOT NULL DEFAULT 0 AFTER dd_funds_checked,
    ADD COLUMN dd_references_checked TINYINT(1) NOT NULL DEFAULT 0 AFTER dd_site_checked,
    ADD COLUMN dd_checked_by INT(11)  NULL AFTER dd_references_checked,
    ADD COLUMN dd_updated_at DATETIME NULL AFTER dd_checked_by,
    ADD KEY idx_kc_app_national_id (national_id),
    ADD KEY idx_kc_app_kra_pin (kra_pin),
    ADD KEY idx_kc_app_status (app_status, submitted_at);

-- Uploaded documents, one row per document (the files are in uploads/applications/)
CREATE TABLE IF NOT EXISTS kc_application_documents (
    doc_id         INT(11)      NOT NULL AUTO_INCREMENT,
    application_id INT(11)      NOT NULL,
    doc_type       VARCHAR(30)  NOT NULL,
    stored_name    VARCHAR(64)  NOT NULL,
    original_name  VARCHAR(150) NOT NULL,
    mime_type      VARCHAR(50)  NOT NULL,
    file_size      INT(11)      NOT NULL,
    uploaded_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (doc_id),
    UNIQUE KEY uq_kc_doc_app_type (application_id, doc_type),
    CONSTRAINT fk_kc_doc_application FOREIGN KEY (application_id) REFERENCES kc_applications (application_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- M-Pesa payments the admin confirms against the M-Pesa statement
-- (each M-Pesa code can only be used once)
ALTER TABLE kc_payments
    MODIFY pay_status ENUM('pending','awaiting_verification','completed','failed','invalid','reversed') NOT NULL DEFAULT 'pending',
    ADD COLUMN verified_by INT(11)      NULL AFTER paid_at,
    ADD COLUMN verified_at DATETIME     NULL AFTER verified_by,
    ADD COLUMN review_note VARCHAR(255) NULL AFTER verified_at,
    ADD UNIQUE KEY uq_kc_payment_code (confirmation_code),
    ADD KEY idx_kc_payment_status (pay_status);

-- indexes for the filters the admin pages use most
ALTER TABLE kc_bookings  ADD KEY idx_kc_booking_status (booking_status);
ALTER TABLE kc_customer  ADD KEY idx_kc_customer_role_type (user_role, account_type);
ALTER TABLE kc_enquiries ADD KEY idx_kc_enquiry_read (is_read);

-- Starting content (all editable from the admin dashboard)
-- Amounts in KES, converted at about KES 129 = US$1.

INSERT INTO kc_packages
    (package_title, package_tier, package_price, unit_cost, royalty_percent, package_capacity, package_desc,
     package_benefits, package_requirements, package_training, package_support, package_image, package_keywords)
VALUES
('KilimoChills Franchise Unit', 'Standard', 193500.00, 1677000.00, 15.00,
 'One solar-powered shared cold storage unit',
 'Own and run a solar-powered shared cold storage unit in an informal urban market. Vendors rent space by the crate and pay as they go with M-Pesa; you run the unit under the KilimoChills brand with our systems and support.',
 'Solar-powered cold storage unit\nKilimoChills brand, signage and uniforms\nOperator training before launch\nPay-as-you-go M-Pesa billing system\nVendor onboarding playbook\nOngoing operations and maintenance support',
 'A secured site in or next to a busy fresh-produce market\nCommitment to KilimoChills service and food-safety standards\nAbility to fund the unit cost (savings, investors, SACCO or asset finance)\nTime to manage the unit day to day, or a trusted manager',
 'Operator and vendor-onboarding training', 'Systems, brand and ongoing operational support', 'franchise_unit.svg', 'franchise unit solar cold storage market');

INSERT INTO kc_cities (city_name, sort_order) VALUES
('Nairobi', 1), ('Mombasa', 2), ('Kisumu', 3), ('Nakuru', 4), ('Kajiado', 5);

INSERT INTO kc_markets (city_id, market_name) VALUES
(1, 'Toi Market'), (1, 'Marikiti Market'), (1, 'Gikomba Market'), (1, 'Kangemi Market'),
(2, 'Kongowea Market'), (2, 'Marikiti Market'),
(3, 'Kibuye Market'), (3, 'Jubilee Market'),
(4, 'Wakulima Market'), (4, 'Top Market'),
(5, 'Kitengela Market'), (5, 'Ongata Rongai Market');

-- The pilot unit (edit its market, capacity and price in Admin > Units)
INSERT INTO kc_units (unit_name, market_id, capacity_crates, price_per_crate_day, unit_status, launched_on) VALUES
('Unit 1', 1, 150, 50.00, 'active', NULL);

INSERT INTO kc_site_content (content_key, content_group, content_label, content_value, sort_order) VALUES
-- Homepage
('hero_title', 'Homepage', 'Banner headline', 'Fresh produce shouldn''t spoil before it sells.', 1),
('hero_text', 'Homepage', 'Banner text (the problem and the solution)', 'KilimoChills runs solar-powered shared cold rooms inside informal urban markets. Vendors store their fruit and vegetables by the crate and pay as they go with M-Pesa, no electricity bill, no big upfront cost, far less spoilage.', 2),
('traction_units', 'Traction numbers', 'Units deployed (traction band)', '1', 10),
('traction_vendors', 'Traction numbers', 'Vendors served (traction band)', '100+', 11),
('traction_arr', 'Traction numbers', 'Annual recurring revenue (traction band)', 'KES 9.3M', 12),
('traction_margin', 'Traction numbers', 'Gross margin (traction band)', '76%', 13),
('impact_vendors_base', 'Impact counter', 'Vendors served (before online bookings)', '100', 20),
('impact_kg_saved', 'Impact counter', 'Estimated kg of food saved', '0', 21),
-- About
('about_intro', 'About', 'What KilimoChills is', 'KilimoChills Solution provides solar-powered shared cold storage for informal urban market vendors across Kenya. Vendors rent space by the crate and pay as they go through M-Pesa, so even the smallest trader can keep produce fresh without buying a fridge or paying for grid power. In 2027 we launch our franchise model so local entrepreneurs can bring KilimoChills units to more markets.', 30),
('founding_story', 'About', 'Founding story', 'KilimoChills started in the market aisles. Talking to vendors, we kept hearing the same thing: good tomatoes, greens and fruit were being thrown away every evening because there was nowhere affordable to keep them cool. Grid power is unreliable and expensive, and a fridge is out of reach for a trader earning day to day. We set out to build shared cold storage that runs on the sun, sits where vendors already work, and is paid for in small amounts through M-Pesa. Our first unit now serves over 100 vendors.', 31),
('team_1_name', 'About', 'Team member 1 name', 'Tracy', 40),
('team_1_role', 'About', 'Team member 1 role', 'Co-founder', 41),
('team_1_bio', 'About', 'Team member 1 bio', 'Tracy co-founded KilimoChills to tackle postharvest losses among the market vendors she grew up around. She leads the company''s strategy, partnerships and franchise roll-out.', 42),
('team_2_name', 'About', 'Team member 2 name', 'Ines', 43),
('team_2_role', 'About', 'Team member 2 role', 'Co-founder', 44),
('team_2_bio', 'About', 'Team member 2 bio', 'Ines co-founded KilimoChills and leads operations and technology, from the solar cold rooms themselves to the M-Pesa pay-as-you-go system vendors use every day.', 45),
('awards', 'About', 'Awards and recognition (one per line: Name | short note)', 'CIMA Engage Lions'' Lair | Winner\nASME ISHOW | Hardware innovation showcase\nTechnovation | Technology entrepreneurship programme\nFEC', 46),
-- Franchise economics
('proj_revenue', 'Franchise economics', 'Projected yearly revenue per unit (KES)', '9288000', 50),
('proj_gross_margin', 'Franchise economics', 'Gross margin per unit (%)', '76', 51),
('proj_fee_per_vendor', 'Franchise economics', 'Average monthly spend per vendor, KES (for the calculator)', '7740', 52),
('ideal_franchisee', 'Franchise economics', 'Who the ideal franchisee is (one per line)', 'Lives in or near the market community they want to serve\nHas access to a secure site in or beside a busy fresh-produce market\nCan fund the unit cost through savings, investors, a SACCO or asset finance\nComfortable managing people, cash flow and simple daily records\nShares our mission of cutting food waste and raising vendor incomes', 53),
('franchise_provides', 'Franchise economics', 'What KilimoChills provides (one per line: Title | description)', 'Training | Hands-on operator training before launch, plus vendor-onboarding and food-safety guides.\nSystems | Pay-as-you-go M-Pesa billing, vendor records and unit monitoring, ready on day one.\nBrand | The KilimoChills name, signage and marketing materials that vendors already trust.\nSupport | Ongoing operations and maintenance support from the KilimoChills team.', 54),
-- Contact
('contact_phone', 'Contact', 'Contact phone', '+254 700 000 000', 60),
('contact_email', 'Contact', 'Contact email', 'kilimochillssolution@gmail.com', 61),
('contact_address', 'Contact', 'Contact address', 'Nairobi, Kenya', 62),
('instagram_url', 'Contact', 'Instagram link', 'https://www.instagram.com/kilimochills.solution/', 63);

-- Making an administrator (Tracy and Ines):
-- 1. Register on the website.  2. Run this with the email used:
--    UPDATE kc_customer SET user_role = 1 WHERE customer_email = 'name@example.com';
-- A site manager (limited access) uses user_role = 3 - admins can also set
-- roles from Admin > Customers.
-- =====================================================================
