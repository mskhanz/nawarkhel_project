Video generation from HTML slides

This document explains how to create an MP4 video from the `DISPUTE_RESOLUTION_PRESENTATION.html` slides for Facebook.

Requirements (local machine):
- Node.js (14+)
- npm
- ffmpeg (in PATH)
- PowerShell (Windows)

Files added:
- `tools/screenshot_slides.js` — Puppeteer script to open the HTML file and save each slide as a PNG in `./slides`.
- `tools/generate_presentation_video.ps1` — PowerShell wrapper that installs `puppeteer` if needed, runs the screenshot script, then combines images into an MP4 using `ffmpeg`.

Basic usage (PowerShell):

1. Open PowerShell in the project root (where `tools/` is).
2. Run the helper (example):

```powershell
# Adjust the path if you keep the file in the readme folder
.
tools\generate_presentation_video.ps1 -htmlPath 'c:\xampp\htdocs\nawarkhel_project\readme\DISPUTE_RESOLUTION_PRESENTATION.html' -width 1280 -height 720 -secs 5 -out dispute_presentation.mp4
```

What this does:
- Installs `puppeteer` (if missing).
- Opens the HTML presentation in headless Chromium, toggles each `.slide`, and screenshots at the requested resolution.
- Produces numbered PNGs in `./slides/slide_01.png`, `slide_02.png`, ...
- Calls `ffmpeg` to stitch those images into `dispute_presentation.mp4` (H.264, 30fps, pixel format yuv420p).

Facebook tips:
- Recommended formats: MP4 (H.264), AAC audio. For feed posts, square (1080x1080) or 1280x720 works well.
- If you want background music, add a soundtrack with ffmpeg:
  ffmpeg -y -start_number 1 -framerate 1/5 -i slides/slide_%02d.png -i music.mp3 -shortest -c:v libx264 -c:a aac -b:a 192k -r 30 -pix_fmt yuv420p output_with_audio.mp4

Troubleshooting:
- If Chromium download fails during `puppeteer` install, run `npm i puppeteer --ignore-scripts` then follow Puppeteer's docs.
- If slides appear clipped, increase the `-width` and `-height` parameters passed to the PowerShell script.

If you want, I can:
- Generate a square (1080x1080) version.
- Add optional fade transitions between slides (requires a more advanced ffmpeg script).
- Produce a version with an audio track embedded.

