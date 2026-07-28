# PowerShell helper to generate a video from the HTML slides
# Usage: .\generate_presentation_video.ps1 -htmlPath 'C:\path\to\DISPUTE_RESOLUTION_PRESENTATION.html' -width 1280 -height 720 -secs 5 -out output.mp4
param(
  [Parameter(Mandatory=$true)] [string] $htmlPath,
  [int] $width = 1280,
  [int] $height = 720,
  [int] $secs = 5,
  [string] $out = "presentation_video.mp4"
)

# Ensure node and ffmpeg are available
function Check-Command($name) {
  $cmd = Get-Command $name -ErrorAction SilentlyContinue
  if (-not $cmd) { Write-Error "$name is not found in PATH. Please install it before running this script."; exit 2 }
}

Check-Command node
Check-Command ffmpeg

# Ensure npm packages installed
if (-not (Test-Path package.json)) {
  npm init -y | Out-Null
}
if (-not (Test-Path node_modules\puppeteer)) {
  Write-Output "Installing puppeteer (this may download Chromium)..."
  npm install puppeteer --no-audit --no-fund | Out-Null
}

# Run screenshots
Write-Output "Capturing slides as images..."
$nodeScript = Join-Path $PSScriptRoot 'screenshot_slides.js'
node $nodeScript $htmlPath $width $height $secs
if ($LASTEXITCODE -ne 0) { Write-Error 'Screenshot script failed'; exit 3 }

# Create video via ffmpeg
$slidesDir = Join-Path (Get-Location) 'slides'
if (-not (Test-Path $slidesDir)) { Write-Error 'Slides folder not found'; exit 4 }

# ffmpeg expects sequential numbering starting at 1
$outPath = Join-Path (Get-Location) $out
$framerate = 1/$secs
# Use start_number 1 to match our naming slide_01.png
$ffmpegArgs = "-y -start_number 1 -framerate $framerate -i $slidesDir\\slide_%02d.png -c:v libx264 -r 30 -pix_fmt yuv420p -vf scale=$width:$height $outPath"
Write-Output "Running ffmpeg to create $out..."
ffmpeg $ffmpegArgs
if ($LASTEXITCODE -ne 0) { Write-Error 'ffmpeg failed'; exit 5 }

Write-Output "Video created: $outPath"
Write-Output "You can now upload $outPath to Facebook (MP4 H.264/AAC)." 
