CREATE TABLE access_grant (tenant text, actor text, PRIMARY KEY (tenant, actor));
INSERT INTO access_grant VALUES ('a','buyer'), ('b','buyer'), ('a','other');
CREATE TABLE catalog (sku text PRIMARY KEY, cents integer NOT NULL CHECK (cents BETWEEN 1 AND 1000000));
INSERT INTO catalog VALUES ('LIVRO-1',1250);
CREATE TABLE receipt (
    tenant text, actor text, operation text, key_hash text, fingerprint text NOT NULL,
    id bigint GENERATED ALWAYS AS IDENTITY UNIQUE,
    PRIMARY KEY (tenant, actor, operation, key_hash)
);
CREATE TABLE orders (id bigint PRIMARY KEY REFERENCES receipt(id), total integer NOT NULL);
CREATE TABLE audit (id bigint PRIMARY KEY REFERENCES orders(id));
CREATE TABLE outbox (event bigint PRIMARY KEY REFERENCES orders(id), acknowledged boolean DEFAULT false);
CREATE TABLE fulfillment (event bigint PRIMARY KEY REFERENCES outbox(event));
