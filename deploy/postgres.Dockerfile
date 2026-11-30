# syntax=docker/dockerfile:1
FROM golang:1.27.4-alpine3.24@sha256:70bd7ddea8b6cbe5d6943cde279d6b67feb10cc924fb9100d1d8757c1575b280 AS go-build
# The pseudo-version resolves the upstream gosu 1.20 tag.
RUN --mount=type=secret,id=proxy_ca \
    if [ -f /run/secrets/proxy_ca ]; then export SSL_CERT_FILE=/run/secrets/proxy_ca; fi; \
    CGO_ENABLED=0 GOBIN=/out go install -trimpath github.com/tianon/gosu@v0.0.0-20261025094355-29b939aa5bd4

FROM postgres:19.0-trixie@sha256:4ea94de574c17f0372722806c949757050fbb1cd7648410fe45d6bba275cc00e
RUN --mount=type=secret,id=proxy_ca,mode=0444 \
    set -eux; \
    if [ -f /run/secrets/proxy_ca ]; then \
        printf 'Acquire::https::CaInfo "/run/secrets/proxy_ca";\n' > /etc/apt/apt.conf.d/99build-ca; \
    fi; \
    sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources; \
    apt-get update -o Dir::Etc::sourceparts=- \
        -o Dir::Etc::sourcelist=/etc/apt/sources.list.d/debian.sources; \
    apt-get upgrade -y; \
    rm -rf /var/lib/apt/lists/* /etc/apt/apt.conf.d/99build-ca
COPY --from=go-build /out/gosu /usr/local/bin/gosu
RUN gosu --version && gosu postgres true
