# Laboratório isolado, não a imagem runtime da Cianita.
FROM dunglas/frankenphp:1-php8.4-bookworm@sha256:bd101be4e0f384dba7da85bfc8d13911998b4fee4ed42ec7959dc0e67619c161
RUN install-php-extensions intl zip mbstring xml
COPY . /opt/xlsx/
USER 1000:1000
ENTRYPOINT ["php", "-d", "memory_limit=128M", "/opt/xlsx/read.php"]
