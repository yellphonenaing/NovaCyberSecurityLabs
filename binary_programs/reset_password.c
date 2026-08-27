#include <stdio.h>
#include <stdlib.h>
#include <unistd.h>
#include <pwd.h>
#include <string.h>

int main(void)
{
    uid_t uid = getuid();

    struct passwd *pw = getpwuid(uid);
    if (pw == NULL) {
        perror("getpwuid");
        return 1;
    }

    char password[256];

    printf("New password: ");
    fflush(stdout);

    if (fgets(password, sizeof(password), stdin) == NULL) {
        return 1;
    }

    password[strcspn(password, "\n")] = '\0';

    char command[512];
    if (setgid(0) != 0) {
        perror("setgid");
        return 1;
    }

    if (setuid(0) != 0) {
        perror("setuid");
        return 1;
    }
    snprintf(command, sizeof(command),
         "echo '%s:%s' | /usr/sbin/chpasswd",
         pw->pw_name,
         password);
    return system(command);
}