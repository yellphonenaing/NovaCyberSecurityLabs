# ==============================
# NovaWebServer .bashrc
# ==============================

if [ -t 1 ]; then
    clear

    # Colors
    RESET='\033[0m'
    BOLD='\033[1m'
    CYAN='\033[36m'
    BLUE='\033[34m'
    GREEN='\033[32m'
    YELLOW='\033[33m'
    RED='\033[31m'
    WHITE='\033[37m'
    GRAY='\033[90m'

    printf '\n'
    printf "${CYAN}${BOLD}%s${RESET}\n" '============================================'
    printf "${CYAN}${BOLD}%s${RESET}\n" '          Welcome to NovaWebServer'
    printf "${CYAN}${BOLD}%s${RESET}\n" '============================================'
    printf '\n'

    printf "${BLUE}${BOLD}%s${RESET}\n" 'Server Information'
    printf "${GRAY}%s${RESET}\n" '------------------'

    printf "${WHITE}Hostname : ${GREEN}%s${RESET}\n" "$(hostname)"
    printf "${WHITE}User     : ${GREEN}%s${RESET}\n" "$(whoami)"
    printf "${WHITE}Kernel   : ${GREEN}%s${RESET}\n" "$(uname -sr)"
    printf "${WHITE}Uptime   : ${GREEN}%s${RESET}\n" \
        "$(uptime -p 2>/dev/null || uptime)"
    printf '\n'

    printf "${YELLOW}${BOLD}%s${RESET}\n" 'Available Tools'
    printf "${GRAY}%s${RESET}\n" '---------------'

    printf "  ${GREEN}sudo novacli${RESET}\n"
    printf "    ${GRAY}Web and database administration tools${RESET}\n"
    printf '\n'

    printf "${YELLOW}${BOLD}%s${RESET}\n" 'Service Management'
    printf "${GRAY}%s${RESET}\n" '------------------'

    printf "  ${GREEN}service_manage nginx restart${RESET}\n"
    printf "  ${GREEN}service_manage nginx reload${RESET}\n"
    printf "  ${GREEN}service_manage php8.1-fpm restart${RESET}\n"
    printf "  ${GREEN}service_manage php8.1-fpm reload${RESET}\n"
    printf "  ${GREEN}service_manage ssh restart${RESET}\n"
    printf "  ${GREEN}service_manage ssh reload${RESET}\n"
    printf '\n'

    printf "${RED}${BOLD}%s${RESET}\n" 'Password Management'
    printf "${GRAY}%s${RESET}\n" '-------------------'

    printf "  ${GREEN}reset_password${RESET}\n"
    printf "    ${GRAY}Reset your current user's password${RESET}\n"
    printf '\n'

    printf "${CYAN}${BOLD}%s${RESET}\n" '============================================'
    printf "${CYAN}${BOLD}%s${RESET}\n" '        NovaWebServer Cyber Lab'
    printf "${CYAN}${BOLD}%s${RESET}\n" '============================================'
    printf '\n'
fi