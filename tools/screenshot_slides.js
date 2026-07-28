const puppeteer = require('puppeteer');
const fs = require('fs');
const path = require('path');

async function run() {
  const htmlPath = process.argv[2];
  const viewportW = parseInt(process.argv[3] || '1280', 10);
  const viewportH = parseInt(process.argv[4] || '720', 10);
  const durationSeconds = parseFloat(process.argv[5] || '5');

  if (!htmlPath) {
    console.error('Usage: node screenshot_slides.js <path-to-html> [width] [height] [secsPerSlide]');
    process.exit(2);
  }

  const resolved = path.resolve(htmlPath);
  const url = 'file://' + resolved;
  const outDir = path.join(process.cwd(), 'slides');
  if (!fs.existsSync(outDir)) fs.mkdirSync(outDir, { recursive: true });

  const browser = await puppeteer.launch({ args: ['--no-sandbox', '--disable-setuid-sandbox'] });
  const page = await browser.newPage();
  await page.setViewport({ width: viewportW, height: viewportH });
  await page.goto(url, { waitUntil: 'networkidle2' });

  // detect slides count from DOM
  const slideCount = await page.evaluate(() => {
    const s = document.querySelectorAll('.slide');
    return s ? s.length : 0;
  });

  if (!slideCount) {
    console.error('No slides found (.slide elements)');
    await browser.close();
    process.exit(3);
  }

  console.log(`Found ${slideCount} slides — capturing at ${viewportW}x${viewportH}, ${durationSeconds}s per slide`);

  for (let i = 0; i < slideCount; i++) {
    // call page's show() if present, otherwise manually toggle
    const hasShow = await page.evaluate(() => typeof window.show === 'function');
    if (hasShow) {
      await page.evaluate(i => window.show(i), i);
    } else {
      await page.evaluate(i => {
        const slides = Array.from(document.querySelectorAll('.slide'));
        slides.forEach(s => s.classList.remove('active'));
        if (slides[i]) slides[i].classList.add('active');
      }, i);
    }

    // small wait for animations / fonts
    await page.waitForTimeout(800);

    const filename = path.join(outDir, `slide_${String(i+1).padStart(2,'0')}.png`);
    await page.screenshot({ path: filename, clip: { x: 0, y: 0, width: viewportW, height: viewportH } });
    console.log(`Saved ${filename}`);

    // wait full slide duration before next
    await page.waitForTimeout(durationSeconds * 1000);
  }

  await browser.close();
  console.log('Screenshots complete — images in ./slides');
}

run().catch(err => { console.error(err); process.exit(99); });
