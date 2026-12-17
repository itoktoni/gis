# Generate PNG icons for the iOS web check-in PWA (one-off helper).
Add-Type -AssemblyName System.Drawing

$green = [System.Drawing.Color]::FromArgb(11, 107, 74)
$white = [System.Drawing.Color]::White

foreach ($size in @(180, 192, 512)) {
    $bmp = New-Object System.Drawing.Bitmap($size, $size)
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.Clear($green)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias

    $s = $size / 180.0
    $pen = New-Object System.Drawing.Pen($white, (16 * $s))
    $pen.SetLineCap(
        [System.Drawing.Drawing2D.LineCap]::Round,
        [System.Drawing.Drawing2D.LineCap]::Round,
        [System.Drawing.Drawing2D.LineJoin]::Round
    )

    $pts = @(
        (New-Object System.Drawing.Point([int](52 * $s), [int](92 * $s))),
        (New-Object System.Drawing.Point([int](78 * $s), [int](118 * $s))),
        (New-Object System.Drawing.Point([int](130 * $s), [int](62 * $s)))
    )
    $g.DrawLines($pen, $pts)

    $out = Join-Path $PSScriptRoot "icon-$size.png"
    $bmp.Save($out, [System.Drawing.Imaging.ImageFormat]::Png)
    Write-Host "Created $out"

    $pen.Dispose()
    $g.Dispose()
    $bmp.Dispose()
}
