# Savage Solo: Laravel Rust + SQLite (um único binário nativo)
FROM rust:1-bookworm AS builder

WORKDIR /build
COPY Cargo.toml Cargo.lock* build.rs ./
COPY database ./database
COPY src ./src
COPY resources ./resources

RUN cargo build --release

FROM debian:bookworm-slim

RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates curl \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY --from=builder /build/target/release/savage-solo /app/savage-solo
COPY public ./public
COPY resources ./resources
RUN mkdir -p /app/storage/logs /app/storage/app

ENV APP_ENV=production \
    APP_DEBUG=false \
    SERVER_HOST=0.0.0.0 \
    SERVER_PORT=80 \
    DB_CONNECTION=sqlite \
    DATABASE_URL=sqlite:///app/storage/savage.sqlite?mode=rwc \
    SESSION_DRIVER=cookie \
    CACHE_STORE=memory

EXPOSE 80
HEALTHCHECK --interval=15s --timeout=5s --start-period=10s --retries=3 CMD curl -fsS http://127.0.0.1:80/up || exit 1
CMD ["sh", "-c", "mkdir -p /app/storage/logs /app/storage/app && ./savage-solo migrate --force && exec ./savage-solo"]
