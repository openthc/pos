# syntax=docker/dockerfile:1.19
#
# OpenTHC POS Docker Image
#

FROM openthc/web:debian-13

#
# Environment
ENV OPENTHC_SERVICE="pos"

#
# Install
# RUN git clone https://github.com/openthc/pos.git /opt/openthc/pos \
COPY --exclude=docker/ ./ /opt/openthc/pos
RUN /opt/openthc/pos/make.sh

#
# Configure
COPY ./docker/Caddyfile     /etc/caddy/Caddyfile
COPY ./docker/xdebug.ini    /etc/php/8.4/mods-available/xdebug.ini
COPY ./docker/init.sh       /init.sh
COPY ./docker/init.php      /opt/openthc/pos/docker/init.php

#
# Volumes
VOLUME [ "/opt/openthc/gfs" ]

#
# Ports
EXPOSE 80

#
# Go!
CMD [ "/init.sh" ]
