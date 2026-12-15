CREATE TABLE checkpoints (
    device text PRIMARY KEY,
    sequence integer NOT NULL,
    temperature integer NOT NULL,
    hot integer NOT NULL CHECK (hot IN (0,1))
);
CREATE TABLE alerts (
    device text REFERENCES checkpoints,
    sequence integer NOT NULL,
    PRIMARY KEY (device, sequence)
);
CREATE TABLE editors (tenant text, actor text, PRIMARY KEY (tenant, actor));
CREATE TABLE projects (
    tenant text, id integer, slug text NOT NULL, version bigint NOT NULL,
    PRIMARY KEY (tenant, id)
);
INSERT INTO editors VALUES ('north','ana'), ('south','leo');
INSERT INTO projects VALUES ('north',7,'first',1), ('south',7,'second',1);
CREATE TABLE wallets (buyer text PRIMARY KEY, cents integer NOT NULL CHECK (cents >= 0));
CREATE TABLE inventory (sku text PRIMARY KEY, units integer NOT NULL CHECK (units >= 0));
CREATE TABLE receipts (
    buyer text REFERENCES wallets, request text, sku text REFERENCES inventory,
    units integer NOT NULL, cents integer NOT NULL, PRIMARY KEY (buyer, request)
);
INSERT INTO wallets VALUES ('ana',5000), ('leo',100);
INSERT INTO inventory VALUES ('BOOK',5);
