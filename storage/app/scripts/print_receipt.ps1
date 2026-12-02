param(
    [Parameter(Mandatory=$true)]
    [string]$JsonPath
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing
Add-Type -AssemblyName System.Windows.Forms

$data = Get-Content -Path $JsonPath -Raw -Encoding UTF8 | ConvertFrom-Json
$assetsDir = Join-Path $PSScriptRoot "..\..\..\public\assets"
$logoPath = Join-Path $assetsDir "saladay-logo.png"
$igIconPath = Join-Path $assetsDir "instagram-icon.png"
$phoneIconPath = Join-Path $assetsDir "phone-icon.png"

$printerName = "printer WD8260"
$pageWidth = 280
$leftMargin = 6
$rightMargin = 6

$itemCount = ($data.items | Measure-Object).Count
$estimatedHeight = 320 + ($itemCount * 22) + 110

$doc = New-Object System.Drawing.Printing.PrintDocument
$doc.PrinterSettings.PrinterName = $printerName
$doc.PrintController = New-Object System.Drawing.Printing.StandardPrintController
$doc.OriginAtMargins = $true
$paperSize = New-Object System.Drawing.Printing.PaperSize("Receipt", $pageWidth, $estimatedHeight)
$doc.DefaultPageSettings.PaperSize = $paperSize
$doc.DefaultPageSettings.Margins = New-Object System.Drawing.Printing.Margins(0, 0, 0, 0)

$doc.Add_PrintPage({
    param($sender, $e)
    $g = $e.Graphics
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit

    $black = [System.Drawing.Brushes]::Black
    $penSolid = New-Object System.Drawing.Pen([System.Drawing.Color]::Black, 1)
    $penDash = New-Object System.Drawing.Pen([System.Drawing.Color]::Black, 1)
    $penDash.DashStyle = [System.Drawing.Drawing2D.DashStyle]::Dash

    $fontRegular = New-Object System.Drawing.Font("Arial", 8.5, [System.Drawing.FontStyle]::Regular)
    $fontBold = New-Object System.Drawing.Font("Arial", 8.5, [System.Drawing.FontStyle]::Bold)
    $fontTotal = New-Object System.Drawing.Font("Arial", 10, [System.Drawing.FontStyle]::Bold)
    $fontContact = New-Object System.Drawing.Font("Arial", 9.5, [System.Drawing.FontStyle]::Regular)

    $sfCenter = New-Object System.Drawing.StringFormat
    $sfCenter.Alignment = [System.Drawing.StringAlignment]::Center
    $sfRight = New-Object System.Drawing.StringFormat
    $sfRight.Alignment = [System.Drawing.StringAlignment]::Far
    $sfLeft = New-Object System.Drawing.StringFormat
    $sfLeft.Alignment = [System.Drawing.StringAlignment]::Near

    $y = 1

    $drawDouble = {
        param([ref]$yy)
        $g.DrawLine($penSolid, $leftMargin, $yy.Value, $pageWidth - $rightMargin, $yy.Value)
        $g.DrawLine($penSolid, $leftMargin, $yy.Value + 3, $pageWidth - $rightMargin, $yy.Value + 3)
        $yy.Value += 7
    }
    $drawDash = {
        param([ref]$yy)
        $g.DrawLine($penDash, $leftMargin, $yy.Value, $pageWidth - $rightMargin, $yy.Value)
        $yy.Value += 6
    }

    & $drawDouble ([ref]$y)

    # Logo (solid black including leaf)
    if (Test-Path $logoPath) {
        $logo = [System.Drawing.Image]::FromFile($logoPath)
        try {
            $logoW = 135
            $logoH = [int][Math]::Round($logo.Height * ($logoW / $logo.Width))
            $logoX = [int](($pageWidth - $logoW) / 2)
            $g.DrawImage($logo, $logoX, $y, $logoW, $logoH)
            $y += $logoH + 2
        } finally {
            $logo.Dispose()
        }
    } else {
        $g.DrawString("SALADAY", $fontTotal, $black, ($pageWidth / 2), $y, $sfCenter)
        $y += 20
    }

    # Instagram official icon + saladay.meeka (larger)
    $igText = "saladay.meeka"
    $igSize = $g.MeasureString($igText, $fontContact)
    $iconSize = 13
    $igTotalW = $iconSize + 4 + $igSize.Width
    $igX = ($pageWidth - $igTotalW) / 2
    if (Test-Path $igIconPath) {
        $igImg = [System.Drawing.Image]::FromFile($igIconPath)
        try {
            $g.DrawImage($igImg, [int]$igX, [int]($y + 1), $iconSize, $iconSize)
        } finally {
            $igImg.Dispose()
        }
    }
    $g.DrawString($igText, $fontContact, $black, ($igX + $iconSize + 4), $y, $sfLeft)
    $y += 18

    # Phone official icon + 06 03 82 29 54 (larger)
    $phText = "06 03 82 29 54"
    $phSize = $g.MeasureString($phText, $fontContact)
    $phTotalW = $iconSize + 4 + $phSize.Width
    $phX = ($pageWidth - $phTotalW) / 2
    if (Test-Path $phoneIconPath) {
        $phImg = [System.Drawing.Image]::FromFile($phoneIconPath)
        try {
            $g.DrawImage($phImg, [int]$phX, [int]($y + 1), $iconSize, $iconSize)
        } finally {
            $phImg.Dispose()
        }
    }
    $g.DrawString($phText, $fontContact, $black, ($phX + $iconSize + 4), $y, $sfLeft)
    $y += 20

    & $drawDash ([ref]$y)

    $orderNumber = ([string]$data.order_id -split ' ', 2)[0]
    $parsedNumber = 0
    if ([int]::TryParse($orderNumber, [ref]$parsedNumber)) {
        $orderNumber = $parsedNumber.ToString('0000', [System.Globalization.CultureInfo]::InvariantCulture)
    }
    if ($data.is_duplicate -or [string]$data.order_id -match 'DUPLICATA') {
        $g.DrawString('DUPLICATA', $fontBold, $black, ($pageWidth / 2), $y, $sfCenter)
        $y += 16
    }
    if ($orderNumber) {
        $g.DrawString("N° $orderNumber", $fontBold, $black, $leftMargin, $y, $sfLeft)
        $y += 16
    }

    # Date
    $g.DrawString("Date: $($data.date)", $fontRegular, $black, $leftMargin, $y, $sfLeft)
    $y += 17

    if ($data.client_phone) {
        $g.DrawString("CLIENT: $($data.client_phone)", $fontBold, $black, $leftMargin, $y, $sfLeft)
        $y += 17
    }

    & $drawDash ([ref]$y)

    # Table Header
    $colQtyX = $leftMargin + 155
    $colPriceX = $pageWidth - $rightMargin
    $g.DrawString("Produit", $fontBold, $black, $leftMargin, $y, $sfLeft)
    $g.DrawString("Qnt", $fontBold, $black, $colQtyX, $y, $sfCenter)
    $priceHeading = if ($data.payment_method -eq 'platform') { 'Prix unit.' } else { 'Prix' }
    $g.DrawString($priceHeading, $fontBold, $black, $colPriceX, $y, $sfRight)
    $y += 16

    & $drawDash ([ref]$y)

    # Items
    foreach ($item in $data.items) {
        $nameRect = New-Object System.Drawing.RectangleF($leftMargin, $y, 138, 40)
        $measured = $g.MeasureString($item.name, $fontRegular, 138)
        $rowH = [Math]::Max(16, [int][Math]::Ceiling($measured.Height) + 2)
        $g.DrawString($item.name, $fontRegular, $black, $nameRect, $sfLeft)
        $g.DrawString("$($item.quantity)", $fontRegular, $black, $colQtyX, $y, $sfCenter)
        $priceStr = "MAD " + ([double]$item.price).ToString("0.00", [System.Globalization.CultureInfo]::InvariantCulture)
        $g.DrawString($priceStr, $fontRegular, $black, $colPriceX, $y, $sfRight)
        $y += $rowH
    }

    $y += 2
    & $drawDash ([ref]$y)

    # Summary
    $fmt = {
        param($val)
        return "MAD " + ([double]$val).ToString("0.00", [System.Globalization.CultureInfo]::InvariantCulture)
    }

    $g.DrawString("Sous-total:", $fontRegular, $black, $leftMargin, $y, $sfLeft)
    $g.DrawString((& $fmt $data.subtotal), $fontRegular, $black, $colPriceX, $y, $sfRight)
    $y += 16

    if ([double]$data.discount -gt 0) {
        $g.DrawString("Remise:", $fontRegular, $black, $leftMargin, $y, $sfLeft)
        $g.DrawString("-" + (& $fmt $data.discount), $fontRegular, $black, $colPriceX, $y, $sfRight)
        $y += 16
    }

    if ($data.payment_method -ne 'platform') {
        $g.DrawString("Montant reçu :", $fontRegular, $black, $leftMargin, $y, $sfLeft)
        $g.DrawString((& $fmt $data.amount_received), $fontRegular, $black, $colPriceX, $y, $sfRight)
        $y += 16
        $g.DrawString("Monnaie rendue :", $fontRegular, $black, $leftMargin, $y, $sfLeft)
        $g.DrawString((& $fmt $data.change), $fontRegular, $black, $colPriceX, $y, $sfRight)
        $y += 18
    }

    $totalLabel = "TOTAL :"
    $totalAmount = & $fmt $data.total
    $g.DrawString($totalLabel, $fontTotal, $black, $leftMargin, $y, $sfLeft)
    $g.DrawString($totalAmount, $fontTotal, $black, $colPriceX, $y, $sfRight)
    if ($data.payment_label) {
        $paymentLeft = $leftMargin + $g.MeasureString($totalLabel, $fontTotal).Width
        $paymentRight = $colPriceX - $g.MeasureString($totalAmount, $fontTotal).Width
        $g.DrawString($data.payment_label, $fontBold, $black, (($paymentLeft + $paymentRight) / 2), ($y + 2), $sfCenter)
    }
    $y += 22

    & $drawDouble ([ref]$y)
    $g.DrawString("Merci de votre visite!", $fontRegular, $black, ($pageWidth / 2), $y, $sfCenter)
    $y += 18
    if ($data.discount_platform) {
        $g.DrawString("Cumulez vos points !", $fontRegular, $black, ($pageWidth / 2), $y, $sfCenter)
        $y += 14
    }
    & $drawDouble ([ref]$y)

    $e.HasMorePages = $false
})

$doc.Print()
$doc.Dispose()
