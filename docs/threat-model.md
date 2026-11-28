# garlic-analytics Threat Model

This document describes which security properties garlic-analytics is designed to provide, which behaviours are
deliberate design decisions, and which risks are accepted. Please read it before filing a security report.

---

## 1. Deployment Model

garlic-analytics stores proof-of-play reports, player events, system reports and connection events of digital
signage players in ClickHouse and answers queries about them. It has no user interface. Its clients are:

- **CMS instances** (e.g. garlic-hub): send events and read reports.
- **The collector** (`bin/console collector:run`): reads report files of players from a directory and sends them
  to the API like any client.

The API is not meant to be public. It is reached from the internal network or from addresses restricted by a
firewall. In the Docker setup it listens on `127.0.0.1` by default (`API_BIND`), ClickHouse is not published at
all (see [docker.md](docker.md)). One instance belongs to one CMS installation; there is no tenant separation.

---

## 2. Assets

| Asset | Description |
| --- | --- |
| API keys | Bearer credentials of the clients, with the scopes `ingest` and `read` |
| Event data | Play logs, events, system reports and connects, keyed by player ID and content ID |
| Aggregates | Hourly sums of plays and connects |
| ClickHouse credentials | Environment of the containers, never in the image |

The data contains IDs and numbers, no names: the CMS resolves player and content IDs. The collector does not send
the network data (MAC and IP addresses), the configuration (it contains passwords) and the hardware information of
a system report, they never leave it.

---

## 3. Trust Boundaries

1. **API (`/v1/...`)**: every route except `GET /v1/health` needs an API key (`Authorization: Bearer <key>`).
2. **Health endpoint (`GET /v1/health`)**: no key, answers `{"status":"ok"}` and nothing else.
3. **ClickHouse**: reached only by the application over the internal network of the containers.
4. **Collector directory** (`var/collector/...`): files placed there are trusted to come from players of the
   installation. There is no upload server yet, the operator puts the files there.

---

## 4. What garlic-analytics Is Designed to Protect Against

- Reading or writing data without a valid API key.
- Writing with a key that has only the scope `read`, reading with a key that has only the scope `ingest`.
  The scope follows from the HTTP method; the read queries that are `POST` set the scope `read` on the route.
- SQL injection: inserts are JSON rows (`FORMAT JSONEachRow`), queries take typed parameters, no SQL is built from
  values.
- Oversized and compressed bodies (zip bomb): the body is limited to `MAX_BODY_BYTES` (default 8 MiB) packed and
  unpacked, gzip is inflated in steps and stopped at the limit.
- Invalid data: every event is validated (fields, time not too old and not in the future, limit of events per
  request); one invalid event rejects the whole request.
- Disclosure of internals: a `500` answers with a fixed text unless `APP_DEBUG=true`.

The controls in the application:

- **API keys** are made with `bin2hex(random_bytes(32))` and shown once. Only their SHA-256 hash is stored, in a
  file in `var/keys/` (mode 0600, written atomically), outside the document root. Keys are managed with
  `bin/console apikey:create|list|revoke`.
- **Retention**: raw events have a TTL (play logs 2 years, events and system reports 6 months, connects 4 years),
  the hourly aggregates have none.
- **Idempotency**: the same request sent again is dropped, a retry does not count twice.

---

## 5. Design Decisions

**No tenant separation.** Data is keyed by player ID. Every key with the scope `read` can read the data of every
player of the instance. CMS installations that must not see each other's data run separate instances.

**Keys of the CLI.** There is no API to manage keys; whoever runs `bin/console` in the container manages them.

**No rate limit.** The API is not public. Limits against request volume belong to the reverse proxy or firewall
in front of it.

**No logging of failed authentication.** Only `5xx` responses are logged. A wrong key is answered with `401`.

---

## 6. Accepted Risks

- A leaked API key gives its scopes for the whole instance until it is revoked.
- Without TLS the keys and the data are readable in the network. TLS is the reverse proxy of the operator; the
  application does not do TLS.
- Files in the collector directory are trusted. Whoever can write there can add events for any player.

**Operator requirements.** Keep the API off the public internet. Put a reverse proxy with TLS in front of it when
the CMS is on another host. Give the collector a key with the scope `ingest` only. Back up the volume `var/`
(key hashes) like a secret.

---

## 7. Out of Scope

- Attacks that require a valid API key of the target instance, except escalation from one scope to the other.
- Attacks on an API that the operator exposed to the internet without firewall or proxy.
- Denial of service through raw request volume.
- Missing TLS on a deployment.
- Content of files in the collector directory written by someone with access to the host.

## 8. In Scope

- Reading or writing data without a valid key, or with a key of the wrong scope.
- Injection into ClickHouse queries or inserts.
- Bypassing the body size limit or the gzip limit.
- Disclosure of key hashes, credentials or internal errors through the API.
- Network data, configuration or hardware information of a system report leaving the collector.

---

## 9. Reporting

See [SECURITY.md](../SECURITY.md).
