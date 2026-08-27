#!/usr/bin/env python3
"""
NovaShop Vulnerability Lab - Playwright Real Login Browser Bot Simulation Service
Runs as www-data on http://127.0.0.1:5000 using Flask & Playwright (Headless Chromium).
Performs real web form authentication (/login.php & /admin/login.php) to acquire cookies before visiting target pages.
"""

import os
import sys
import time
import json
import urllib.parse
from flask import Flask, request, jsonify

# Load environment configuration
ADMIN_USERNAME = os.environ.get("ADMIN_USERNAME", "admin")
ADMIN_PASSWORD = os.environ.get("ADMIN_PASSWORD", "admin123")
USER_USERNAME = os.environ.get("USER_USERNAME", "john_doe")
USER_PASSWORD = os.environ.get("USER_PASSWORD", "password123")

app = Flask(__name__)

@app.route('/health', methods=['GET'])
@app.route('/api/bot/health', methods=['GET'])
def health_check():
    return jsonify({
        "status": "ok",
        "service": "NovaShop Playwright Real Login Bot Daemon",
        "user": os.environ.get("USER", "www-data"),
        "playwright_enabled": True
    })

@app.route('/visit', methods=['POST', 'OPTIONS'])
@app.route('/api/bot/visit', methods=['POST', 'OPTIONS'])
@app.route('/bot-api/visit', methods=['POST', 'OPTIONS'])
def simulate_bot_visit():
    if request.method == 'OPTIONS':
        return '', 200

    payload = request.get_json(silent=True) or {}
    role = str(payload.get('role', 'admin')).lower()
    target_url = str(payload.get('url', '')).strip()
    preset_action = str(payload.get('action', ''))

    # Handle preset actions vs custom_url action
    if preset_action == 'custom_url' or preset_action == 'custom' or target_url:
        if not target_url:
            target_url = 'http://127.0.0.1/index.php'
    else:
        if preset_action == 'admin_users':
            target_url = 'http://127.0.0.1/admin/users.php'
        elif preset_action == 'admin_deposits':
            target_url = 'http://127.0.0.1/admin/deposits.php'
        elif preset_action == 'user_profile':
            target_url = 'http://127.0.0.1/view_profile.php?id=1'
        else:
            target_url = 'http://127.0.0.1/index.php'

    # Relative path resolution
    if target_url.startswith('/'):
        target_url = f"http://127.0.0.1{target_url}"

    # Role Restriction: Customer bot (john_doe) cannot visit admin panel URLs (/admin/)
    if role == 'user' and '/admin' in target_url.lower():
        return jsonify({
            "status": "access_denied",
            "mode": "validation",
            "role": role,
            "target_url": target_url,
            "error_message": "Access Restricted: Standard customer bot (john_doe) is not authorized to visit admin panel URLs (/admin/).",
            "http_status": 403
        }), 403

    start_time = time.time()

    # Credentials for real form login flow
    if role == 'admin':
        login_url = "http://127.0.0.1/admin/login.php"
        login_user = ADMIN_USERNAME
        login_pass = os.environ.get("ADMIN_PASSWORD", ADMIN_PASSWORD)
    else:
        login_url = "http://127.0.0.1/login.php"
        login_user = USER_USERNAME
        login_pass = os.environ.get("USER_PASSWORD", USER_PASSWORD)

    # Execute Playwright Browser Session with Real Web Login Flow
    try:
        from playwright.sync_api import sync_playwright

        console_logs = []
        dialog_events = []

        with sync_playwright() as p:
            browser = p.chromium.launch(
                headless=True,
                args=['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage']
            )

            context = browser.new_context(
                user_agent=f"NovaShopPlaywrightRealBot/1.0 ({role.capitalize()} Chromium)"
            )
            page = context.new_page()

            # Record browser console messages & dialog alerts (XSS verification)
            page.on("console", lambda msg: console_logs.append(f"[{msg.type}] {msg.text}"))
            page.on("dialog", lambda dialog: (dialog_events.append(f"[alert] {dialog.message}"), dialog.dismiss()))

            try:
                # 1. Perform Real Web Login Form Flow
                page.goto(login_url, wait_until='load', timeout=15000)
                page.fill('input[name="login_input"]', login_user)
                page.fill('input[name="password"]', login_pass)
                page.click('button[type="submit"]')
                page.wait_for_timeout(1000)

                # Get cookies acquired from successful web login
                cookies_after_login = [c['name'] for c in context.cookies()]

                # 2. Navigate to Target URL with Authenticated Browser Session
                response = page.goto(target_url, wait_until='load', timeout=15000)
                # Wait 3 seconds for client-side JavaScript execution & XSS triggers
                page.wait_for_timeout(3000)

                status_code = response.status if response else 200
                res_body = page.content()
                page_title = page.title()
                final_url = page.url

                elapsed = round((time.time() - start_time) * 1000, 2)
                browser.close()

                return jsonify({
                    "status": "success",
                    "mode": "playwright_real_login",
                    "role": role,
                    "login_used": login_user,
                    "target_url": target_url,
                    "final_url": final_url,
                    "page_title": page_title,
                    "http_status": status_code,
                    "response_time_ms": elapsed,
                    "cookies_acquired": cookies_after_login,
                    "console_logs": console_logs,
                    "dialog_alerts": dialog_events,
                    "response_length": len(res_body),
                    "response_preview": res_body[:2000]
                })

            except Exception as e:
                browser.close()
                elapsed = round((time.time() - start_time) * 1000, 2)
                return jsonify({
                    "status": "browser_error",
                    "mode": "playwright_real_login",
                    "role": role,
                    "target_url": target_url,
                    "error_message": str(e),
                    "response_time_ms": elapsed
                }), 500

    except ImportError:
        # Fallback HTTP form POST login if Playwright is not installed locally
        import urllib.request
        import urllib.parse
        import http.cookiejar

        cj = http.cookiejar.CookieJar()
        opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

        login_data = urllib.parse.urlencode({
            'login_input': login_user,
            'password': login_pass
        }).encode('utf-8')

        try:
            # POST login form
            opener.open(login_url, data=login_data, timeout=10)

            # Visit target URL with acquired session cookies
            with opener.open(target_url, timeout=10) as response:
                elapsed = round((time.time() - start_time) * 1000, 2)
                res_body = response.read().decode('utf-8', errors='replace')
                acquired_cookies = [cookie.name for cookie in cj]

                return jsonify({
                    "status": "success",
                    "mode": "http_form_login_fallback",
                    "role": role,
                    "login_used": login_user,
                    "target_url": target_url,
                    "http_status": response.status,
                    "response_time_ms": elapsed,
                    "cookies_acquired": acquired_cookies,
                    "response_preview": res_body[:1500]
                })
        except Exception as e:
            elapsed = round((time.time() - start_time) * 1000, 2)
            return jsonify({
                "status": "http_error",
                "mode": "http_form_login_fallback",
                "role": role,
                "target_url": target_url,
                "error_message": str(e),
                "response_time_ms": elapsed
            }), 500

if __name__ == '__main__':
    port = int(os.environ.get("PORT", 5000))
    print(f"[*] NovaShop Real Login Bot Service starting on http://127.0.0.1:{port}")
    app.run(host='127.0.0.1', port=port)
