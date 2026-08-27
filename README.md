# Nova Cyber Security Labs

Nova Cyber Security Labs is a **realistic penetration-testing and CTF training environment** designed to simulate a vulnerable **shared hosting server** rather than a collection of isolated vulnerability examples.

The lab is built to make learners feel like they are attacking a **real-world hosting infrastructure**, where multiple applications, users, permissions, services, and configurations interact with each other.

The lab simulates both normal users and administrator users, each performing realistic activities within the applications.

It includes both **horizontal and vertical privilege escalation scenarios**, allowing attackers to move between users and ultimately work toward higher-privileged access.

---

## 🎯 What Makes Nova Cyber Security Labs Different?

Nova Cyber Security Labs is designed around a **realistic hosting-server attack experience**.

Instead of simply exploiting individual vulnerabilities, learners may need to:

- Recon the hosting environment
- Discover exposed applications and services
- Identify vulnerable web applications
- Exploit web vulnerabilities
- Obtain an initial foothold
- Move between hosting users
- Exploit permission and ownership mistakes
- Abuse server-side services and configurations
- Perform **horizontal privilege escalation**
- Perform **vertical privilege escalation**
- Eventually escalate toward **root-level access**

The vulnerabilities are designed to interact with each other, creating an attack path that resembles a real penetration test.

---

## 🏢 Shared Hosting Simulation

The environment simulates a **multi-user Linux hosting server**.

Different users, websites, applications, files, processes, services, and permissions exist within the same server environment.

This allows scenarios such as:

```text
Attacker
   │
   ▼
Public Web Application
   │
   ▼
Initial Foothold
   │
   ├──► User A
   │       │
   │       ▼
   │   User B
   │       │
   │       ▼
   │   User C
   │
   ▼
Higher Privileged User
   │
   ▼
Root
```

The exact attack path may vary depending on how the vulnerabilities are chained together.

---

# 🔀 Horizontal Privilege Escalation

The lab includes **horizontal privilege escalation** scenarios where an attacker can move from one account or hosting user to another account with a similar privilege level.

For example:

```text
www-data
   │
   ├──► hosting-user-01
   │
   ├──► hosting-user-02
   │
   └──► hosting-user-03
```

These scenarios can involve weaknesses such as:

- Broken access control
- Insecure file permissions
- Shared resources
- Application misconfigurations
- Credential leakage
- Local command injection
- Symlink-related vulnerabilities
- Vulnerable hosting configurations

---

# ⬆️ Vertical Privilege Escalation

The lab also contains **vertical privilege escalation** paths where an attacker progresses from a lower-privileged account toward administrative or root access.

Typical progression:

```text
Web Application
      │
      ▼
www-data
      │
      ▼
Hosting User
      │
      ▼
Privileged User
      │
      ▼
root
```

Privilege escalation scenarios include:

1. **Sudo + Shell Escape**
2. **SUID + Environment Variable Injection**
3. **Command Injection**
4. **Symlink Injection**
5. **Writable / Vulnerable Cronjob Scripts**
6. **Sensitive Data Leaked in Process List**
7. **Wrong Logic / Misconfiguration**
8. **Vulnerable FastCGI**
9. **Nginx Log Poisoning**
10. **Vulnerable File Ownership**

---

# 🌐 Web Security Vulnerabilities

The web-security portion contains:

1. **Command Injection**
2. **CSRF (Cross-Site Request Forgery)**
3. **XSS (Cross-Site Scripting)**
4. **SQL Injection (SQLi)**
5. **Broken Access Control**
6. **SSRF (Server-Side Request Forgery)**
7. **Directory Traversal & File Inclusions**
8. **SSTI (Server-Side Template Injection)**
9. **Arbitrary File Upload**
10. **Business Logic Vulnerabilities**

These vulnerabilities can be exploited individually or chained together to obtain deeper access to the simulated hosting environment.

---

# 🐧 Linux Privilege Escalation

After obtaining a foothold, the Linux portion allows learners to perform realistic local enumeration and privilege escalation.

Scenarios include:

- Sudo misconfigurations
- SUID binaries
- Environment-variable injection
- Command injection
- Symlink attacks
- Writable cronjobs
- Process-list information disclosure
- Vulnerable services
- FastCGI misconfiguration
- Nginx log poisoning
- Incorrect file ownership
- Logic and configuration weaknesses

The objective is not simply to find a single exploit, but to understand **how a compromised hosting account can become a path toward other users and eventually root**.

---

# 🧩 Attack-Chain Based Learning

Nova Cyber Security Labs encourages learners to think like a penetration tester rather than simply solve individual challenges.

A possible attack chain might look like:

```text
Recon
  │
  ▼
Web Enumeration
  │
  ▼
Web Vulnerability
  │
  ▼
Initial Access
  │
  ▼
Local Enumeration
  │
  ▼
Horizontal Escalation
  │
  ▼
Credential / Configuration Discovery
  │
  ▼
Vertical Escalation
  │
  ▼
Root
```

Not every vulnerability is necessarily required to complete the lab.

The goal is to encourage learners to discover **multiple possible attack paths** and understand how seemingly small configuration mistakes can become serious security issues when chained together.

---

## 📚 Author / Credits

**Author:** Yell Phone Naing

**Project:** Nova Cyber Security Labs

Created for **penetration-testing education, security research, and CTF practice**.

---

## 📦 Requirements

Make sure the following are installed:

- **Git**
- **Docker** (Docker Engine 20+ recommended)

Verify:

```bash
git --version
docker --version
```

---

## 📥 Step 1: Clone the Lab

```bash
git clone https://github.com/yellphonenaing/NovaCyberSecurityLabs
cd NovaCyberSecurityLabs
```

---

## 🧱 Step 2: Build the Docker Image

```bash
docker build -t nova-cyber-security-labs .
```

---

## 🚀 Step 3: Run the Docker Container

```bash
docker run -d \
  -p 8085:80 \
  --name nova-cyber-security-labs \
  nova-cyber-security-labs
```

Check the container:

```bash
docker ps
```

---

## 🌐 Step 4: Access the Lab

Open:

```text
http://localhost:8085
```

---

## 🛑 Stop the Lab

```bash
docker stop nova-cyber-security-labs
```

Remove the container:

```bash
docker rm nova-cyber-security-labs
```

---

## 🧠 Recommended Mindset

Treat Nova Cyber Security Labs like a **real penetration test**.

Don't immediately search for the intended exploit.

Instead:

1. Enumerate
2. Identify the attack surface
3. Find weaknesses
4. Establish a foothold
5. Enumerate the compromised environment
6. Look for lateral/horizontal movement
7. Search for privilege-escalation opportunities
8. Chain vulnerabilities
9. Reach the highest level of access possible

The objective is to understand **why the vulnerability exists, how it can be chained, and what impact it has on a real hosting environment**.

---

## ⚠️ Disclaimer

Nova Cyber Security Labs is intended **only for authorized security testing, education, penetration-testing practice, and CTF activities**.

Do not use techniques learned from this lab against systems, applications, servers, or networks without explicit authorization.

Happy hacking! 🚩