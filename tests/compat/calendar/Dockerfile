# Fresh profile, no account, fixed locale and an isolated X display. Only test helpers mount at runtime.
FROM debian:trixie-slim@sha256:faa19aad47c2bab02ff384beff2e98af8a452d6a089015a639b502e123d48979
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
    thunderbird xvfb xauth xdotool fonts-dejavu-core dbus-x11 \
    python3 python3-pyatspi python3-gi at-spi2-core libgtk-3-0t64 \
    && rm -rf /var/lib/apt/lists/*
RUN useradd -m -s /bin/sh tester
USER tester
ENV HOME=/home/tester LANG=C.UTF-8 TZ=UTC
WORKDIR /home/tester
