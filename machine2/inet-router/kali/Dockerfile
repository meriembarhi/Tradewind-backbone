# Minimal Kali image with only the tools the tests need (T6 nmap, T7 hydra, T8 sqlmap).
FROM kalilinux/kali-rolling

RUN apt-get update \
 && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
      nmap hydra sqlmap \
      iproute2 iputils-ping curl ca-certificates \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /root
