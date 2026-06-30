import asyncio
from playwright.async_api import async_playwright

async def run():
    async with async_playwright() as p:
        browser = await p.chromium.launch(headless=True)
        context = await browser.new_context()
        page = await context.new_page()

        # Listen to console messages
        page.on("console", lambda msg: print(f"CONSOLE {msg.type}: {msg.text}"))
        page.on("pageerror", lambda err: print(f"PAGE ERROR: {err}"))
        
        print("Navigating to login...")
        await page.goto("http://127.0.0.1:8088/login")
        
        # We don't have the login credentials but we can check if it loaded at all
        print("Page title:", await page.title())
        
        # Try to find the email input
        try:
            await page.wait_for_selector('input[type="email"]', timeout=3000)
            print("Login form found. We need credentials to proceed.")
        except Exception as e:
            print("Login form not found or error:", e)

        await browser.close()

asyncio.run(run())
