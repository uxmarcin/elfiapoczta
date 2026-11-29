import asyncio, sys
from playwright.async_api import async_playwright
URL = sys.argv[1]
async def main():
    async with async_playwright() as p:
        b = await p.webkit.launch()
        for nazwa, opt in [("mac", dict(viewport={"width":1225,"height":800}, device_scale_factor=1)),
                           ("iphone", p.devices["iPhone 14"])]:
            ctx = await b.new_context(**opt)
            pg = await ctx.new_page()
            logi = []
            pg.on("console", lambda m: logi.append(m.type + ": " + m.text))
            pg.on("pageerror", lambda e: logi.append("PAGEERROR: " + str(e)))
            await pg.goto(URL, wait_until="networkidle")
            await pg.wait_for_timeout(1500)
            h = await pg.evaluate("document.documentElement.scrollHeight")
            y = 0; n = 0
            while y < h and n < 14:
                await pg.evaluate(f"window.scrollTo(0,{y})")
                await pg.wait_for_timeout(900)
                await pg.screenshot(path=f"testy/{nazwa}-{n:02d}.png")
                y += 760 if nazwa == "mac" else 700; n += 1
            info = await pg.evaluate("""() => ({sw:document.documentElement.scrollWidth, cw:document.documentElement.clientWidth, sh:document.documentElement.scrollHeight,
               ukryte:[...document.querySelectorAll('.odslon')].filter(e=>getComputedStyle(e).opacity==='0').length,
               wszystkie:document.querySelectorAll('.odslon').length})""")
            open(f"testy/{nazwa}-log.txt","w").write(str(info)+"\n"+"\n".join(logi))
            await ctx.close()
        await b.close()
asyncio.run(main())
