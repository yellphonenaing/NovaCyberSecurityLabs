#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>

static int allowed_service(const char *service)
{
    return strcmp(service, "nginx") == 0 ||
           strcmp(service, "php8.1-fpm") == 0 ||
           strcmp(service, "mysql") == 0 ||
           strcmp(service, "ssh") == 0;
}

static int allowed_action(const char *action)
{
    return strcmp(action, "reload") == 0 ||
           strcmp(action, "restart") == 0;
}

int main(int argc, char *argv[])
{
    if (argc != 3) {
        fprintf(stderr,
                "Usage: %s <service> <reload|restart>\n",
                argv[0]);
        return 1;
    }

    if (!allowed_service(argv[1])) {
        fprintf(stderr, "Service not allowed\n");
        return 1;
    }

    if (!allowed_action(argv[2])) {
        fprintf(stderr, "Action not allowed\n");
        return 1;
    }

    /*
     * SUID should already give us euid=0.
     * Explicitly establish root credentials for the lab.
     */
    if (setgid(0) != 0) {
        perror("setgid");
        return 1;
    }

    if (setuid(0) != 0) {
        perror("setuid");
        return 1;
    }

    char command[128];

    snprintf(command, sizeof(command),
             "service %s %s",
             argv[1], argv[2]);

    return system(command);
}