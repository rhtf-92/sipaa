# syntax=docker/dockerfile:1
FROM node:26.15.1-trixie-slim@sha256:a74d637856659a6f5bb7e8e815a0c9c0be1901711ae0d0279c1e8a53e8d0c27e AS frontend
WORKDIR /app
COPY frontend/package*.json ./
RUN --mount=type=secret,id=proxy_ca \
    if [ -f /run/secrets/proxy_ca ]; then export NODE_EXTRA_CA_CERTS=/run/secrets/proxy_ca; fi; \
    npm install --global npm@12.2.3 && npm ci
COPY frontend/ .
RUN npm run build

FROM caddy:2.11.9-builder-alpine@sha256:86e132d1d6db8850352b2dbc15f82a4cb25363ac305ee41e11405873e5931f37 AS caddy-build
RUN --mount=type=secret,id=proxy_ca \
    if [ -f /run/secrets/proxy_ca ]; then export SSL_CERT_FILE=/run/secrets/proxy_ca; fi; \
    xcaddy build v2.11.9 --output /usr/bin/caddy \
        --replace golang.org/x/net=golang.org/x/net@v0.63.0

FROM caddy:2.11.9-alpine@sha256:003a97808e781aa9f7e75cc2f43d34d461099031faf5e20faefb9f61126836f0
COPY --from=caddy-build /usr/bin/caddy /usr/bin/caddy
COPY --from=frontend /app/dist /srv/sipaa
COPY backend/public/index.php /app/public/index.php
COPY deploy/Caddyfile /etc/caddy/Caddyfile
