#include <stdio.h>
#include <stdlib.h>
#include <string.h>

int main(void)
{
    char password[17];
    char command[256];

    FILE *fp = popen("/usr/bin/openssl rand -hex 8", "r");
    if (fp == NULL) {
        perror("popen");
        return 1;
    }

    if (fgets(password, sizeof(password), fp) == NULL) {
        pclose(fp);
        return 1;
    }

    pclose(fp);

    password[strcspn(password, "\n")] = '\0';


    snprintf(command, sizeof(command),
             "echo 'root:%s' | /usr/sbin/chpasswd; sleep 10",
             password);


    return system(command);
}