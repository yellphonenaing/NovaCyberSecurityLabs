# NovaShop Web Security Testing Lab Dockerfile
# Stack: Ubuntu 22.04 + Nginx + PHP 8.1 FPM (www-data) + MariaDB + Playwright Chromium + Supervisor

FROM ubuntu:22.04

# Prevent interactive prompts during package installation
ENV DEBIAN_FRONTEND=noninteractive
ENV TZ=UTC

# Install system dependencies: Nginx, PHP-FPM, MariaDB, Sudo, Nano, Python3, Cron, OpenSSL, etc.
RUN apt-get update && apt-get install -y --no-install-recommends \
    openssh-server \
    nginx \
    php8.1-fpm \
    php8.1-mysql \
    php8.1-cli \
    php8.1-curl \
    php8.1-gd \
    php8.1-mbstring \
    php8.1-xml \
    php8.1-zip \
    mariadb-server \
    mariadb-client \
    sudo \
    nano \
    python3 \
    python3-pip \
    python3-venv \
    cron \
    curl \
    openssl \
    xxd \
    supervisor \
    ca-certificates \
    unzip \
    zip \
    gcc \
    libc6-dev \
    init-system-helpers \
    && rm -rf /var/lib/apt/lists/* && \
    mkdir -p /run/sshd /root/.ssh && \
    chmod 700 /root/.ssh

#Build vulnerable binaries
WORKDIR /build
COPY binary_programs/service_manage.c .

RUN gcc service_manage.c -o /usr/bin/service_manage && \
    chown root:root /usr/bin/service_manage && \
    chmod 4755 /usr/bin/service_manage

#Setup SSH
RUN touch /root/.ssh/authorized_keys && chmod 600 /root/.ssh/authorized_keys && \
    chown -R root:root /root/.ssh && \
    sed -i \
        -e 's/^#\?PermitRootLogin.*/PermitRootLogin prohibit-password/' \
        -e 's/^#\?PasswordAuthentication.*/PasswordAuthentication yes/' \
        -e 's/^#\?PubkeyAuthentication.*/PubkeyAuthentication yes/' \
        /etc/ssh/sshd_config

# Configure www-data user
RUN chsh www-data -s /usr/bin/bash && chown -R www-data:www-data /var/www

# Create virtual environment and install Playwright + Flask
RUN python3 -m venv /opt/venv
ENV PATH="/opt/venv/bin:$PATH"
ENV PLAYWRIGHT_BROWSERS_PATH=/opt/ms-playwright

RUN pip3 install --no-cache-dir flask playwright

RUN playwright install-deps chromium && playwright install chromium && \
    chmod -R 777 /opt/ms-playwright /opt/venv

# Create web root directory
WORKDIR /var/www/html

# Copy application source files from src/ to /var/www/html/
COPY src/ /var/www/html/

# Copy Nginx server configuration & Supervisor config
COPY nginx.conf /etc/nginx/sites-available/default
COPY supervisord.conf /var/www/html/supervisord.conf

#Copy Scripts
COPY novacli.sh /usr/bin/novacli

# Copy Entrypoint Script
COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

COPY .bashrc /var/www/
# Set directory permissions and ownership for www-data
RUN mkdir -p /var/www/logs/nginx/ && \
    chown -R www-data:www-data /var/www/html && \
    chmod -R 777 /var/www/html/public/uploads && \
    chmod 755 /usr/bin/novacli && \
    chmod -R 777 /var/www/html/templates_c && \
    chmod +x /var/www/html/cron_jobs/checkweb.sh && \
    chown root:root /var/www/html/cron_jobs/checkweb.sh

RUN sed -i 's/^\s*allow_url_include\s*=.*/allow_url_include = On/' /etc/php/8.1/fpm/php.ini

RUN echo '* * * * * root /var/www/html/cron_jobs/checkweb.sh' > /etc/cron.d/check-localhost
RUN echo '*/3 * * * * root /usr/bin/change_rootpassword' > /etc/cron.d/root-password

COPY binary_programs/reset_password.c .
RUN gcc reset_password.c -o /usr/bin/reset_password && \
    chown root:root /usr/bin/reset_password && \
    chmod 4755 /usr/bin/reset_password && rm reset_password.c


COPY binary_programs/change_root_password.c .
RUN gcc change_root_password.c -o /usr/bin/change_rootpassword && \
    chown root:root /usr/bin/change_rootpassword && \
    chmod 700 /usr/bin/change_rootpassword && rm change_root_password.c

RUN useradd -m -s /bin/bash hostingadmin && \
    usermod -aG sudo hostingadmin && \
    printf '%s\n' \
      'hostingadmin ALL=(ALL) NOPASSWD: ALL' \
      > /etc/sudoers.d/hostingadmin && \
    chmod 0440 /etc/sudoers.d/hostingadmin && \
    printf '%s\n' \
      '[hostingadmin]' \
      '' \
      'user = hostingadmin' \
      'group = hostingadmin' \
      '' \
      'listen = 127.0.0.1:9834' \
      'listen.allowed_clients = 127.0.0.1' \
      '' \
      'pm = dynamic' \
      'pm.max_children = 5' \
      'pm.start_servers = 2' \
      'pm.min_spare_servers = 1' \
      'pm.max_spare_servers = 3' \
      '' \
      'clear_env = no' \
      'catch_workers_output = yes' \
      > /etc/php/8.1/fpm/pool.d/hostingadmin.conf && \
    php-fpm8.1 -t

RUN useradd -m -s /bin/bash webuser1 && \
    mkdir -p /home/webuser1/public && \
    chown -R webuser1:webuser1 /home/webuser1 && \
    cat > /etc/php/8.1/fpm/pool.d/webuser1.conf <<'EOF'
[webuser1]

user = webuser1
group = webuser1

listen = /run/php/php8.1-fpm-webuser1.sock
listen.owner = webuser1
listen.group = webuser1
listen.mode = 0660

pm = dynamic
pm.max_children = 5
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3

clear_env = no
catch_workers_output = yes
EOF
COPY web/ /home/webuser1/public
RUN php-fpm8.1 -t
RUN mkdir -p /home/hostingadmin/public
COPY hostingadmin/ /home/hostingadmin/public/
RUN chown -R hostingadmin:hostingadmin /home/hostingadmin/public/

RUN sed -i 's/^user .*/user root;/' /etc/nginx/nginx.conf


RUN service ssh start
# Expose ports: 80 (HTTP)
EXPOSE 80 3306

# Start container via entrypoint
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
