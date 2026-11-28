# Somente laboratório; não é a imagem runtime da Cianita.
FROM node:22-bookworm-slim@sha256:e9f565d32859f0cbfb52125eafe8be39390f24dac302dc3cdf566e8ba3ab21ee
RUN apt-get update \
    && apt-get install -y --no-install-recommends libreoffice-writer fonts-liberation poppler-utils \
    && rm -rf /var/lib/apt/lists/*
COPY convert.sh /opt/cianita/convert.sh
ENV HOME=/tmp/home SAL_USE_VCLPLUGIN=svp
USER 1000:1000
ENTRYPOINT ["/bin/sh", "/opt/cianita/convert.sh"]
